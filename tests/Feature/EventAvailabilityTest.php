<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();    // no need to run npm run build for tests
    }

    public function test_returns_remaining_capacity_as_json(): void
    {
        $event = Event::factory()->create([
            'status' => 'published', 'capacity' => 10, 'seats_taken' => 4,
        ]);

        $this->getJson(route('events.availability', $event))
            ->assertOk()
            ->assertJson(['id' => $event->id, 'seats_left' => 6, 'is_full' => false]);
    }

    public function test_full_event_reports_zero_seats(): void
    {
        $event = Event::factory()->create([
            'status' => 'published', 'capacity' => 5, 'seats_taken' => 5,
        ]);

        $this->getJson(route('events.availability', $event))
            ->assertOk()
            ->assertJson(['seats_left' => 0, 'is_full' => true]);
    }

    public function test_unknown_event_returns_404_json(): void
    {
        $this->getJson('/events/999999/availability')->assertNotFound();
    }

    public function test_draft_event_is_not_exposed(): void
    {
        $event = Event::factory()->create(['status' => 'draft']);

        $this->getJson(route('events.availability', $event))->assertNotFound();
    }

    public function test_registration_form_has_availability_hook_and_native_constraints(): void
    {
        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('data-availability-base="'.url('/events').'"', false)
            ->assertSee('data-availability-status', false)
            ->assertSee('id="name" name="name" value="" required maxlength="100"', false);
    }

    public function test_browse_filters_by_category_on_the_server(): void
    {
        Event::factory()->create(['status' => 'published', 'category' => 'Sports', 'title' => 'Futsal Night']);
        Event::factory()->create(['status' => 'published', 'category' => 'Technology', 'title' => 'Robotics Demo']);

        $this->get(route('events.browse', ['category' => 'Sports']))
            ->assertOk()
            ->assertSee('Futsal Night')
            ->assertDontSee('Robotics Demo');
    }

    public function test_browse_availability_filter_hides_full_events(): void
    {
        Event::factory()->create(['status' => 'published', 'title' => 'Open Seminar', 'capacity' => 10, 'seats_taken' => 1]);
        Event::factory()->create(['status' => 'published', 'title' => 'Sold Out Gala', 'capacity' => 10, 'seats_taken' => 10]);

        $this->get(route('events.browse', ['availability' => 'available']))
            ->assertSee('Open Seminar')
            ->assertDontSee('Sold Out Gala');
    }
}
