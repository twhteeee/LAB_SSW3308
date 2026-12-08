<?php

namespace Tests\Feature;

use Tests\TestCase;

class EventPageTest extends TestCase
{
    public function test_event_list_returns_200(): void
    {
        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Featured Events');
    }

    public function test_known_event_detail_returns_200(): void
    {
        $this->get(route('events.show', 1))
            ->assertOk()
            ->assertSee('Gemini No Code Hackathon 2026');
    }

    public function test_unknown_event_detail_returns_404(): void
    {
        $this->get('/events/999')->assertNotFound();
    }

    public function test_non_numeric_event_id_returns_404(): void
    {
        $this->get('/events/abc')->assertNotFound();
    }

    public function test_invalid_registration_redirects_with_validation_errors(): void
    {
        $this->from(route('events.index'))
            ->post(route('registrations.store'), [])
            ->assertStatus(302)
            ->assertRedirect(route('events.index'))
            ->assertSessionHasErrors(['name', 'email', 'event_id', 'attendance_mode', 'terms']);
    }

    public function test_valid_registration_shows_confirmation(): void
    {
        $this->post(route('registrations.store'), [
            'name' => 'Aisyah',
            'email' => 'aisyah@example.com',
            'event_id' => 1,
            'attendance_mode' => 'online',
            'terms' => '1',
        ])
            ->assertOk()
            ->assertSee('Thank you, Aisyah')
            ->assertSee('Online');
    }

    public function test_home_page_shows_attendance_mode_options(): void
    {
        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('name="attendance_mode"', false)
            ->assertSee('In person')
            ->assertSee('Online');
    }

    public function test_invalid_attendance_mode_is_rejected(): void
    {
        $this->from(route('events.index'))
            ->post(route('registrations.store'), [
                'name' => 'Aisyah',
                'email' => 'aisyah@example.com',
                'event_id' => 1,
                'attendance_mode' => 'hybrid',
                'terms' => '1',
            ])
            ->assertRedirect(route('events.index'))
            ->assertSessionHasErrors('attendance_mode');
    }
}
