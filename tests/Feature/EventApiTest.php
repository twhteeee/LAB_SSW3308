<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function published(array $attributes = []): Event
    {
        return Event::factory()->create(array_merge(['status' => 'published'], $attributes));
    }

    private function actingAsStudent(): User
    {
        $student = User::factory()->create(['name' => 'Aina Sofea', 'email' => 'aina@example.com', 'role' => 'student']);
        $this->actingAs($student);

        return $student;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'attendance_mode' => array_key_first(Registration::ATTENDANCE_MODES),
            'terms' => true,
        ], $overrides);
    }

    public function test_explorer_page_contains_the_mount_point(): void
    {
        $this->get(route('explorer'))->assertOk()->assertSee('id="event-explorer"', false);
    }

    public function test_list_is_paginated_json(): void
    {
        Event::factory()->count(8)->create(['status' => 'published']);

        $this->getJson('/api/events')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonStructure(['data' => [['id', 'title', 'seats_left', 'is_full']], 'categories', 'attendance_modes']);
    }

    public function test_filters_by_search_category_and_availability(): void
    {
        $this->published(['title' => 'Futsal Night', 'category' => 'Sports', 'capacity' => 10, 'seats_taken' => 1]);
        $this->published(['title' => 'Robotics Demo', 'category' => 'Technology']);
        $this->published(['title' => 'Sold Out Gala', 'category' => 'Sports', 'capacity' => 5, 'seats_taken' => 5]);

        $this->getJson('/api/events?search=Futsal')->assertJsonCount(1, 'data');
        $this->getJson('/api/events?category=Sports')->assertJsonCount(2, 'data');
        $this->getJson('/api/events?category=Sports&availability=available')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Futsal Night');
    }

    public function test_invalid_category_is_ignored_and_drafts_are_hidden(): void
    {
        $this->published();
        Event::factory()->create(['status' => 'draft']);

        $this->getJson('/api/events?category=Hacking')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_successful_registration_returns_updated_capacity(): void
    {
        $this->actingAsStudent();
        $event = $this->published(['capacity' => 10, 'seats_taken' => 4]);

        $this->postJson("/api/events/{$event->id}/registrations", $this->payload())
            ->assertCreated()
            ->assertJsonPath('event.seats_left', 5);

        $this->assertDatabaseHas('registrations', ['event_id' => $event->id, 'email' => 'aina@example.com']);
    }

    public function test_invalid_registration_returns_422_with_field_keys(): void
    {
        $this->actingAsStudent();
        $event = $this->published();

        $this->postJson("/api/events/{$event->id}/registrations", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attendance_mode', 'terms']);
    }

    public function test_duplicate_email_is_rejected_for_the_same_event(): void
    {
        $this->actingAsStudent();
        $event = $this->published(['capacity' => 10, 'seats_taken' => 0]);

        $this->postJson("/api/events/{$event->id}/registrations", $this->payload())->assertCreated();
        $this->postJson("/api/events/{$event->id}/registrations", $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_full_event_rejects_registration(): void
    {
        $this->actingAsStudent();
        $event = $this->published(['capacity' => 1, 'seats_taken' => 1]);

        $this->postJson("/api/events/{$event->id}/registrations", $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['event']);
    }

    public function test_guest_and_organizer_cannot_register(): void
    {
        $event = $this->published();
        $url = "/api/events/{$event->id}/registrations";

        $this->postJson($url, $this->payload())->assertUnauthorized()->assertJson(['code' => 'unauthenticated']);

        $this->actingAs(User::factory()->create(['role' => 'organizer']));
        $this->postJson($url, $this->payload())->assertForbidden()->assertJson(['code' => 'forbidden']);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_student_cannot_register_as_someone_else(): void
    {
        $student = $this->actingAsStudent();
        $event = $this->published();

        $this->postJson("/api/events/{$event->id}/registrations", $this->payload([
            'name' => 'Someone Else', 'email' => 'victim@example.com', 'user_id' => 999,
        ]))->assertCreated();

        $this->assertDatabaseHas('registrations', ['email' => 'aina@example.com', 'user_id' => $student->id]);
        $this->assertDatabaseMissing('registrations', ['email' => 'victim@example.com']);
    }

    public function test_unknown_event_returns_404(): void
    {
        $this->actingAsStudent();
        $this->postJson('/api/events/999999/registrations', $this->payload())->assertNotFound();
    }
}
