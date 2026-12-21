<?php

namespace Tests\Feature;

use App\Http\Controllers\Organizer\EventController;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** Lab 8. The T numbers refer to the threat table in SECURITY-REVIEW.md. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $otherOrganizer;

    private User $student;

    private User $otherStudent;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->owner = User::factory()->create(['role' => 'organizer']);
        $this->otherOrganizer = User::factory()->create(['role' => 'organizer']);
        $this->student = User::factory()->create(['role' => 'student']);
        $this->otherStudent = User::factory()->create(['role' => 'student']);
        $this->event = Event::factory()->for($this->owner, 'owner')
            ->create(['title' => 'Chess Night', 'capacity' => 10]);
    }

    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);      // static state, must not leak into other tests
        Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR);
        parent::tearDown();
    }

    /** Laravel skips CSRF and trusted-host checks while testing. This switches them on. */
    private function actLikeProduction(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => false]);
    }

    private function eventData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Robotics Workshop', 'description' => 'Hands-on robotics.',
            'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            'venue' => 'Main Hall', 'capacity' => 30, 'status' => 'published', 'category' => 'Technology',
        ], $overrides);
    }

    private function publicForm(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aisyah', 'email' => 'aisyah@example.com', 'event_id' => 1,
            'attendance_mode' => 'online', 'terms' => '1',
        ], $overrides);
    }

    private function registrationFor(User $user): Registration
    {
        $registration = $this->event->registrations()->make([
            'name' => $user->name, 'email' => $user->email, 'attendance_mode' => 'online',
        ]);
        $registration->user_id = $user->id;
        $registration->save();

        return $registration;
    }

    // ---------- T1: access control ----------
    public function test_organizer_area_requires_login_and_role(): void
    {
        $this->get(route('organizer.events.index'))->assertRedirect(route('login'));
        $this->actingAs($this->student)->get(route('organizer.events.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('organizer.events.index'))->assertOk();
    }

    public function test_form_request_denies_a_non_owner_even_if_the_route_forgets_the_policy(): void
    {
        Route::put('/unguarded/{event}', [EventController::class, 'update'])
            ->middleware('web');

        $this->actingAs($this->otherOrganizer)->put("/unguarded/{$this->event->id}", $this->eventData())
            ->assertForbidden();
        $this->assertSame('Chess Night', $this->event->fresh()->title);
    }

    // ---------- T2: ID tampering ----------
    public function test_user_cannot_read_another_users_registration_by_changing_the_id(): void
    {
        $mine = $this->registrationFor($this->student);
        $theirs = $this->registrationFor($this->otherStudent);
        $this->actingAs($this->student);

        $this->getJson("/api/v1/registrations/{$mine->id}")->assertOk()
            ->assertJsonPath('data.email', $this->student->email);
        $this->getJson("/api/v1/registrations/{$theirs->id}")->assertForbidden()
            ->assertDontSee($this->otherStudent->email);
    }

    public function test_organizer_cannot_change_another_organizers_event_by_changing_the_id(): void
    {
        $this->actingAs($this->otherOrganizer);

        $this->get(route('organizer.events.edit', $this->event))->assertForbidden();
        $this->put(route('organizer.events.update', $this->event), $this->eventData())->assertForbidden();
        $this->delete(route('organizer.events.destroy', $this->event))->assertForbidden();
        $this->putJson("/api/v1/events/{$this->event->id}", $this->eventData())->assertForbidden();
        $this->deleteJson("/api/v1/events/{$this->event->id}")->assertForbidden();
        $this->getJson("/api/v1/events/{$this->event->id}/registrations")->assertForbidden();
        $this->assertSame('Chess Night', $this->event->fresh()->title);

        $this->actingAs($this->owner)->put(route('organizer.events.update', $this->event), $this->eventData())
            ->assertRedirect();
        $this->assertSame('Robotics Workshop', $this->event->fresh()->title);
    }

    // ---------- T3: mass assignment ----------
    public function test_event_update_ignores_ownership_and_seat_fields(): void
    {
        $this->actingAs($this->owner)->put(
            route('organizer.events.update', $this->event),
            $this->eventData(['user_id' => $this->otherOrganizer->id, 'seats_taken' => 9, 'id' => 999])
        )->assertRedirect();

        $event = $this->event->fresh();
        $this->assertSame('Robotics Workshop', $event->title);       // the allowed field changed
        $this->assertSame($this->owner->id, $event->user_id);        // the others did not
        $this->assertSame(0, $event->seats_taken);
    }

    public function test_student_cannot_register_as_someone_else(): void
    {
        $this->actingAs($this->student)->postJson("/api/v1/events/{$this->event->id}/registrations", [
            'attendance_mode' => 'online', 'email' => 'victim@example.com', 'user_id' => $this->otherStudent->id,
        ])->assertCreated();

        $saved = Registration::sole();
        $this->assertSame($this->student->id, $saved->user_id);
        $this->assertSame(strtolower($this->student->email), $saved->email);
    }

    // ---------- T4: CSRF ----------
    public function test_post_without_csrf_token_is_rejected(): void
    {
        $this->actLikeProduction();

        $this->post(route('registrations.store'), $this->publicForm())->assertStatus(419);
    }

    public function test_post_with_a_valid_csrf_token_is_accepted(): void
    {
        $this->actLikeProduction();

        $this->withSession(['_token' => 'valid-token'])
            ->post(route('registrations.store'), $this->publicForm(['_token' => 'valid-token']))
            ->assertOk()->assertSee('Thank you, Aisyah');
    }

    public function test_state_changing_routes_all_need_a_csrf_token(): void
    {
        $this->actLikeProduction();
        $this->post(route('login.store'), [])->assertStatus(419);

        $this->actingAs($this->owner);
        $this->post(route('organizer.events.store'), $this->eventData())->assertStatus(419);
        $this->put(route('organizer.events.update', $this->event), $this->eventData())->assertStatus(419);
        $this->delete(route('organizer.events.destroy', $this->event))->assertStatus(419);
        $this->post(route('logout'))->assertStatus(419);

        $this->assertModelExists($this->event);
        $this->assertAuthenticatedAs($this->owner);
    }

    public function test_api_calls_that_use_the_session_cookie_need_a_csrf_token(): void
    {
        $this->actLikeProduction();
        $this->actingAs($this->student);
        $sameSite = ['Referer' => config('app.url').'/explorer'];
        $body = ['attendance_mode' => 'online', 'terms' => true];

        foreach (['/api', '/api/v1'] as $prefix) {
            $this->postJson("{$prefix}/events/{$this->event->id}/registrations", $body, $sameSite)
                ->assertStatus(419)->assertJson(['code' => 'session_expired']);
        }
        $this->assertDatabaseCount('registrations', 0);

        // Same request with the header that events-api.js sends
        $this->withSession(['_token' => 'valid-token'])->postJson(
            "/api/events/{$this->event->id}/registrations", $body, $sameSite + ['X-CSRF-TOKEN' => 'valid-token']
        )->assertCreated();
    }

    // ---------- T5: XSS ----------
    public function test_event_text_is_escaped_in_html(): void
    {
        $script = '<script>alert(1)</script>';
        $this->event->update(['title' => $script, 'description' => $script]);

        $this->get(route('events.browse'))->assertOk()
            ->assertDontSee($script, false)->assertSee('&lt;script&gt;', false);
        $this->get(route('events.browse', ['q' => '"><script>alert(2)</script>']))->assertOk()
            ->assertDontSee('<script>alert(2)', false);
        $this->actingAs($this->owner)->get(route('organizer.events.show', $this->event))->assertOk()
            ->assertDontSee($script, false);
    }

    public function test_no_unsafe_html_sinks_in_templates(): void
    {
        $files = Finder::create()->files()->in([resource_path('views'), resource_path('js')])
            ->name(['*.blade.php', '*.vue', '*.js'])->notName('welcome.blade.php');
        $this->assertGreaterThan(10, iterator_count($files));

        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression(
                '/\{!!|v-html=|\.innerHTML\s*=|insertAdjacentHTML|document\.write/',
                $file->getContents(),
                $file->getRelativePathname()
            );
        }
    }

    // ---------- T6: login throttling ----------
    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $attempt = fn (string $email, string $password) => $this->post('/login', compact('email', 'password'));

        for ($i = 0; $i < 5; $i++) {
            $attempt($this->student->email, 'wrong')->assertRedirect();
        }

        $attempt(strtoupper($this->student->email), 'password')->assertTooManyRequests();   // even the right one
        $this->assertGuest();

        $attempt($this->otherStudent->email, 'password')->assertRedirect();      // other accounts still work
        $this->assertAuthenticatedAs($this->otherStudent);
    }

    public function test_trying_many_accounts_from_one_address_is_throttled(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', ['email' => "user{$i}@example.com", 'password' => 'x'])->assertRedirect();
        }

        $this->post('/login', ['email' => 'user99@example.com', 'password' => 'x'])->assertTooManyRequests();
    }

    public function test_faked_forwarded_address_does_not_reset_the_login_limit(): void
    {
        $login = fn (int $i) => $this->withHeader('X-Forwarded-For', "203.0.113.{$i}")
            ->post('/login', ['email' => $this->student->email, 'password' => 'wrong']);

        for ($i = 1; $i <= 5; $i++) {
            $login($i)->assertRedirect();
        }
        $login(6)->assertTooManyRequests();
    }

    // ---------- T7: secrets ----------
    public function test_secret_files_are_git_ignored(): void
    {
        $rules = file(base_path('.gitignore'), FILE_IGNORE_NEW_LINES);

        foreach (['.env', '.env.*', '!.env.example', '*.sql', '*.log', '*.key', '*.pem'] as $rule) {
            $this->assertContains($rule, $rules);
        }
    }

    public function test_env_example_contains_placeholders_only(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        $this->assertMatchesRegularExpression('/^APP_KEY=\r?$/m', $example);
        $this->assertMatchesRegularExpression('/^DB_PASSWORD=your-local-password\r?$/m', $example);
        $this->assertMatchesRegularExpression('/^AWS_SECRET_ACCESS_KEY=\r?$/m', $example);
        $this->assertStringNotContainsString('base64:', $example);
    }

    public function test_demo_accounts_cannot_be_seeded_in_production(): void
    {
        $this->actLikeProduction();
        $this->expectException(RuntimeException::class);

        $this->app->make(DatabaseSeeder::class)->run();
    }

    // ---------- T8: registration spam ----------
    public function test_public_registration_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('registrations.store'), $this->publicForm())->assertOk();
        }

        $this->post(route('registrations.store'), $this->publicForm())->assertTooManyRequests();
    }

    public function test_api_registration_is_rate_limited_per_user(): void
    {
        $url = "/api/v1/events/{$this->event->id}/registrations";

        $this->actingAs($this->student);
        for ($i = 0; $i < 10; $i++) {
            $this->postJson($url, [])->assertUnprocessable();
        }
        $this->postJson($url, [])->assertTooManyRequests()->assertJson(['code' => 'too_many_requests']);

        $this->actingAs($this->otherStudent)->postJson($url, ['attendance_mode' => 'online'])->assertCreated();
    }

    // ---------- T9: injection and malformed input ----------
    public function test_sql_injection_strings_are_treated_as_data(): void
    {
        foreach (["' OR '1'='1", "'; DROP TABLE events; --", '%', '_'] as $text) {
            $this->getJson('/api/events?'.http_build_query(['search' => $text]))->assertOk()->assertJsonCount(0, 'data');
            $this->get(route('events.browse', ['q' => $text]))->assertOk()->assertDontSee('Chess Night');
        }
        $this->getJson('/api/v1/events?sort=title;DROP')->assertUnprocessable();

        $this->getJson('/api/events?search=Chess')->assertJsonCount(1, 'data');
    }

    /** These returned a 500 before Lab 8. */
    public function test_array_input_does_not_crash_the_application(): void
    {
        $this->get('/events/browse?q[]=x')->assertOk();
        $this->getJson('/api/events?search[]=x')->assertOk();

        $this->actingAs($this->owner);
        $this->postJson(route('organizer.events.store'), $this->eventData(['title' => ['x'], 'starts_at' => ['x']]))
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'starts_at']);
        $this->postJson(route('organizer.events.registrations.store', $this->event), [
            'name' => ['x'], 'email' => ['x'], 'attendance_mode' => 'online',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email']);
    }

    #[DataProvider('outOfRange')]
    public function test_out_of_range_event_input_is_rejected(string $field, mixed $value): void
    {
        $this->actingAs($this->owner)->postJson('/api/v1/events', $this->eventData([$field => $value]))
            ->assertUnprocessable()->assertJsonValidationErrors([$field]);
        $this->assertDatabaseCount('events', 1);
    }

    public static function outOfRange(): array
    {
        return [
            'title too long' => ['title', str_repeat('a', 151)],
            'capacity zero' => ['capacity', 0],
            'capacity too large' => ['capacity', 100001],
            'capacity not a number' => ['capacity', 'many'],
            'date in the past' => ['starts_at', '2001-01-01'],
            'date too far away' => ['starts_at', '9999-12-31'],
            'unknown status' => ['status', 'hacked'],
        ];
    }

    // ---------- T10: sessions ----------
    public function test_session_cookie_is_http_only_and_same_site(): void
    {
        $cookie = $this->get('/login')->getCookie(config('session.cookie'), false);

        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_session_cookie_is_secure_by_default_in_production(): void
    {
        $before = [$_SERVER['APP_ENV'] ?? null, $_ENV['APP_ENV'] ?? null];

        try {
            $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'production';
            $production = require config_path('session.php');
        } finally {
            [$_SERVER['APP_ENV'], $_ENV['APP_ENV']] = $before;
            $_SERVER = array_filter($_SERVER, fn ($value) => $value !== null);
            $_ENV = array_filter($_ENV, fn ($value) => $value !== null);
        }
        $this->assertTrue($production['secure']);

        config(['session.secure' => true]);
        $this->assertTrue($this->get('/login')->getCookie(config('session.cookie'), false)->isSecure());
    }

    // ---------- T11: error messages ----------
    public function test_server_errors_do_not_leak_internals(): void
    {
        $this->actLikeProduction();
        $fail = fn () => throw new RuntimeException('SQLSTATE secret-password');
        Route::get('/api/boom', $fail);
        Route::get('/boom', $fail);

        $this->getJson('/api/boom')->assertStatus(500)
            ->assertJson(['code' => 'server_error'])->assertDontSee('secret-password');
        $this->get('/boom')->assertStatus(500)->assertDontSee('secret-password');
    }

    // ---------- T15, T16: headers and hosts ----------
    public function test_security_headers_are_present(): void
    {
        foreach (['/login', '/api/v1/events', '/no-such-page'] as $url) {
            $this->get($url)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeaderMissing('Strict-Transport-Security');      // not over plain http
        }
        $this->assertStringContainsString("frame-ancestors 'none'",
            $this->get('/login')->headers->get('Content-Security-Policy'));
    }

    public function test_https_responses_send_hsts_in_production(): void
    {
        $this->actLikeProduction();

        $this->get(str_replace('http://', 'https://', config('app.url')).'/login')
            ->assertOk()->assertHeader('Strict-Transport-Security');
    }

    public function test_unknown_host_header_is_rejected_in_production(): void
    {
        $this->actLikeProduction();

        $this->get('/login')->assertOk();
        $this->get('http://evil.example.com/login')->assertStatus(400);
    }
}
