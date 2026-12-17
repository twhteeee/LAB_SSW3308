<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_login_succeeds_and_regenerates_the_session(): void
    {
        $user = User::factory()->create(['role' => 'student']);   // factory password: "password"

        $this->startSession();
        $before = session()->getId();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_error_does_not_reveal_whether_the_email_exists(): void
    {
        $user = User::factory()->create();
        $message = 'These credentials do not match our records.';

        $this->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => $message]);
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => $message]);
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())->withSession(['secret' => 'old data']);
        $before = session()->getId();
        $token = session()->token();

        $this->post('/logout')->assertRedirect()->assertSessionMissing('secret');

        $this->assertGuest();
        $this->assertNotSame($before, session()->getId());
        $this->assertNotSame($token, session()->token());
    }
}
