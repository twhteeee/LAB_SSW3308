<?php

namespace Tests\Feature;

use App\Exceptions\RegistrationRejected;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        // The organizer pages need a logged-in organizer who owns the event
        $this->owner = User::factory()->create(['role' => 'organizer']);
        $this->actingAs($this->owner);
    }

    private function validEvent(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Robotics Workshop',
            'description' => 'Hands-on robotics for beginners.',
            'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            'venue' => 'Main Hall',
            'capacity' => 30,
            'status' => 'published',
            'category' => 'Technology',
        ], $overrides);
    }

    private function attendee(string $email = 'aisyah@example.com'): array
    {
        return ['name' => 'Aisyah', 'email' => $email, 'attendance_mode' => 'online'];
    }

    // ---------- Read ----------
    public function test_index_paginates_and_keeps_filters_in_page_links(): void
    {
        Event::factory()->for($this->owner, 'owner')->count(12)->create();
        Event::factory()->for($this->owner, 'owner')->draft()->create(['title' => 'Hidden Draft Event']);

        $this->get(route('organizer.events.index', ['status' => 'published']))
            ->assertOk()
            ->assertSee('status=published')
            ->assertDontSee('Hidden Draft Event');
    }

    public function test_index_rejects_an_unknown_status_filter(): void
    {
        $this->from(route('organizer.events.index'))
            ->get(route('organizer.events.index', ['status' => 'bogus']))
            ->assertSessionHasErrors('status');
    }

    public function test_show_displays_an_event(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->create(['title' => 'Chess Night']);

        $this->get(route('organizer.events.show', $event))
            ->assertOk()
            ->assertSee('Chess Night');
    }

    public function test_show_unknown_event_returns_404(): void
    {
        $this->get(route('organizer.events.show', 9999))->assertNotFound();
    }

    // ---------- Create ----------
    public function test_store_creates_an_event(): void
    {
        $this->post(route('organizer.events.store'), $this->validEvent())
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('events', ['title' => 'Robotics Workshop', 'seats_taken' => 0]);
    }

    public function test_store_with_invalid_data_returns_errors_and_old_input(): void
    {
        $this->from(route('organizer.events.create'))
            ->post(route('organizer.events.store'), $this->validEvent(['title' => '', 'capacity' => 0]))
            ->assertRedirect(route('organizer.events.create'))
            ->assertSessionHasErrors(['title', 'capacity'])
            ->assertSessionHasInput('venue', 'Main Hall');

        $this->assertDatabaseCount('events', 0);
    }

    // ---------- Update ----------
    public function test_update_changes_an_event(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->create();

        $this->put(route('organizer.events.update', $event), $this->validEvent(['title' => 'Renamed']))
            ->assertRedirect(route('organizer.events.show', $event));

        $this->assertDatabaseHas('events', ['id' => $event->id, 'title' => 'Renamed']);
    }

    public function test_capacity_cannot_drop_below_seats_taken(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->create(['capacity' => 10, 'seats_taken' => 6]);

        $this->from(route('organizer.events.edit', $event))
            ->put(route('organizer.events.update', $event), $this->validEvent(['capacity' => 5]))
            ->assertRedirect(route('organizer.events.edit', $event))
            ->assertSessionHasErrors('capacity');
    }

    // ---------- Delete ----------
    public function test_destroy_deletes_the_event_and_its_registrations(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->has(Registration::factory()->count(2))->create();

        $this->delete(route('organizer.events.destroy', $event))
            ->assertRedirect(route('organizer.events.index'));

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseCount('registrations', 0);   // cascade left no orphans
    }

    // ---------- Integrity ----------
    public function test_registration_takes_a_seat(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->create(['capacity' => 2]);

        $this->post(route('organizer.events.registrations.store', $event), $this->attendee())
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'email' => 'aisyah@example.com',
            'attendance_mode' => 'online',
        ]);
        $this->assertSame(1, $event->fresh()->seats_taken);
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->create();
        $service = app(RegistrationService::class);
        $service->register($event->id, $this->attendee());

        $this->expectException(RegistrationRejected::class);
        $this->expectExceptionMessage('already registered');
        $service->register($event->id, $this->attendee());
    }

    public function test_duplicate_registration_through_the_form_shows_an_error(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->create();
        app(RegistrationService::class)->register($event->id, $this->attendee());

        $this->from(route('organizer.events.show', $event))
            ->post(route('organizer.events.registrations.store', $event), $this->attendee())
            ->assertSessionHasErrors('email');

        $this->assertSame(1, $event->fresh()->seats_taken);
    }

    public function test_full_event_rejects_new_registrations(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->create(['capacity' => 1]);
        $service = app(RegistrationService::class);
        $service->register($event->id, $this->attendee('a@example.com'));

        $this->expectException(RegistrationRejected::class);
        $this->expectExceptionMessage('full');
        $service->register($event->id, $this->attendee('b@example.com'));
    }

    public function test_registration_is_rolled_back_when_the_second_operation_fails(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->create(['capacity' => 5]);

        // Force operation 2 (creating the registration) to fail
        Registration::creating(function () {
            throw new \RuntimeException('forced failure');
        });

        try {
            app(RegistrationService::class)->register($event->id, $this->attendee());
            $this->fail('The forced failure should have been thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('forced failure', $e->getMessage());
        }

        $this->assertSame(0, $event->fresh()->seats_taken);   // operation 1 was rolled back
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_database_unique_index_blocks_duplicate_event_email_pairs(): void
    {
        $event = Event::factory()->for($this->owner, 'owner')->create();
        Registration::factory()->for($event)->create(['email' => 'same@example.com']);

        $this->expectException(QueryException::class);
        Registration::factory()->for($event)->create(['email' => 'same@example.com']);
    }

    public function test_database_foreign_key_blocks_orphan_registrations(): void
    {
        $this->expectException(QueryException::class);
        Registration::factory()->create(['event_id' => 99999]);
    }
}
