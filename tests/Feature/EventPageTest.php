<?php

namespace Tests\Feature;

use Tests\TestCase;

class EventPageTest extends TestCase
{
    /** @return array<string, string|int> */
    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aisyah',
            'email' => 'aisyah@example.com',
            'event_id' => 1,
            'attendance_mode' => 'online',
            'terms' => '1',
        ], $overrides);
    }

    public function test_event_list_returns_200(): void
    {
        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Upcoming Event Schedule')
            ->assertSee('Gemini No Code Hackathon 2026');
    }

    public function test_known_event_detail_returns_200(): void
    {
        $this->get(route('events.show', 2))
            ->assertOk()
            ->assertSee('UPM College Sports Basketball First Semester 26/27');
    }

    public function test_unknown_event_detail_returns_404(): void
    {
        $this->get('/events/999')
            ->assertNotFound()
            ->assertSee("Sorry, we couldn't find that event.", false);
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

    public function test_invalid_registration_keeps_old_input_and_never_confirms(): void
    {
        $response = $this->from(route('events.index'))
            ->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration([
                'email' => 'not-an-email',
                'event_id' => 999,
                'attendance_mode' => 'teleport',
            ]));

        $response->assertOk()
            ->assertDontSee('Thank you,')
            ->assertSee('value="Aisyah"', false)
            ->assertSee('Please choose an event from the list.');
    }

    public function test_valid_registration_shows_confirmation(): void
    {
        $this->post(route('registrations.store'), $this->validRegistration())
            ->assertOk()
            ->assertSee('Thank you, Aisyah')
            ->assertSee('Online');
    }

    public function test_user_input_is_escaped_on_confirmation(): void
    {
        $this->post(route('registrations.store'), $this->validRegistration([
            'name' => '<script>alert(1)</script>',
        ]))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
