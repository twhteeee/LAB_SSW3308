<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private User $studentA;

    private User $studentB;

    private Event $published;

    private Event $draft;

    private Registration $registration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->owner = User::factory()->create(['role' => 'organizer']);
        $this->other = User::factory()->create(['role' => 'organizer']);
        $this->studentA = User::factory()->create(['role' => 'student']);
        $this->studentB = User::factory()->create(['role' => 'student']);

        $this->published = Event::factory()->create([
            'user_id' => $this->owner->id, 'status' => 'published', 'capacity' => 10, 'seats_taken' => 1,
        ]);
        $this->draft = Event::factory()->create(['user_id' => $this->owner->id, 'status' => 'draft']);

        $this->registration = $this->published->registrations()->make([
            'name' => $this->studentA->name,
            'email' => strtolower($this->studentA->email),
            'attendance_mode' => array_key_first(Registration::ATTENDANCE_MODES),
        ]);
        $this->registration->user_id = $this->studentA->id;
        $this->registration->save();
    }

    private function actor(string $key): ?User
    {
        return match ($key) {
            'guest' => null,
            'studentA' => $this->studentA,
            'studentB' => $this->studentB,
            'owner' => $this->owner,
            'other' => $this->other,
        };
    }

    private function eventPayload(): array
    {
        // Match the fields your SaveEventRequest requires
        return [
            'title' => 'New Event', 'description' => 'Test description',
            'starts_at' => now()->addWeek()->format('Y-m-d H:i:s'),
            'venue' => 'Dewan Besar', 'capacity' => 50, 'status' => 'draft', 'category' => 'Social',
        ];
    }

    private function request(string $action, ?User $actor)
    {
        if ($actor) {
            Sanctum::actingAs($actor);
        }
        $p = $this->published->id;

        return match ($action) {
            'list' => $this->getJson('/api/v1/events'),
            'show_published' => $this->getJson("/api/v1/events/{$p}"),
            'show_draft' => $this->getJson("/api/v1/events/{$this->draft->id}"),
            'create' => $this->postJson('/api/v1/events', $this->eventPayload()),
            'update' => $this->putJson("/api/v1/events/{$p}", $this->eventPayload()),
            'delete' => $this->deleteJson("/api/v1/events/{$p}"),
            'register' => $this->postJson("/api/v1/events/{$p}/registrations", [
                'attendance_mode' => array_key_first(Registration::ATTENDANCE_MODES),
            ]),
            'my_registrations' => $this->getJson('/api/v1/me/registrations'),
            'view_registration' => $this->getJson("/api/v1/registrations/{$this->registration->id}"),
            'event_registrations' => $this->getJson("/api/v1/events/{$p}/registrations"),
        };
    }

    public static function matrix(): array
    {
        return [
            // list and detail
            'list: guest' => ['list', 'guest', 200],
            'list: student A' => ['list', 'studentA', 200],
            'list: student B' => ['list', 'studentB', 200],
            'list: owner' => ['list', 'owner', 200],
            'list: other organizer' => ['list', 'other', 200],
            'show published: guest' => ['show_published', 'guest', 200],
            'show published: student A' => ['show_published', 'studentA', 200],
            'show published: student B' => ['show_published', 'studentB', 200],
            'show published: owner' => ['show_published', 'owner', 200],
            'show published: other organizer' => ['show_published', 'other', 200],
            'show draft: guest' => ['show_draft', 'guest', 404],
            'show draft: student A' => ['show_draft', 'studentA', 404],
            'show draft: student B' => ['show_draft', 'studentB', 404],
            'show draft: other organizer' => ['show_draft', 'other', 404],
            'show draft: owner' => ['show_draft', 'owner', 200],
            // create
            'create: guest' => ['create', 'guest', 401],
            'create: student A' => ['create', 'studentA', 403],
            'create: student B' => ['create', 'studentB', 403],
            'create: owner' => ['create', 'owner', 201],
            'create: other organizer' => ['create', 'other', 201],
            // update
            'update: guest' => ['update', 'guest', 401],
            'update: student A' => ['update', 'studentA', 403],
            'update: student B' => ['update', 'studentB', 403],
            'update: other organizer' => ['update', 'other', 403],
            'update: owner' => ['update', 'owner', 200],
            // delete
            'delete: guest' => ['delete', 'guest', 401],
            'delete: student A' => ['delete', 'studentA', 403],
            'delete: student B' => ['delete', 'studentB', 403],
            'delete: other organizer' => ['delete', 'other', 403],
            'delete: owner' => ['delete', 'owner', 204],
            // register
            'register: guest' => ['register', 'guest', 401],
            'register: student A (already registered)' => ['register', 'studentA', 409],
            'register: student B' => ['register', 'studentB', 201],
            'register: owner organizer' => ['register', 'owner', 403],
            'register: other organizer' => ['register', 'other', 403],
            // my registrations
            'my registrations: guest' => ['my_registrations', 'guest', 401],
            'my registrations: student A' => ['my_registrations', 'studentA', 200],
            'my registrations: student B' => ['my_registrations', 'studentB', 200],
            'my registrations: owner' => ['my_registrations', 'owner', 200],
            'my registrations: other organizer' => ['my_registrations', 'other', 200],
            // another user's registration
            'view registration: guest' => ['view_registration', 'guest', 401],
            'view registration: student A (own)' => ['view_registration', 'studentA', 200],
            'view registration: student B (not theirs)' => ['view_registration', 'studentB', 403],
            'view registration: owner organizer' => ['view_registration', 'owner', 200],
            'view registration: other organizer' => ['view_registration', 'other', 403],
            // attendee list
            'event registrations: guest' => ['event_registrations', 'guest', 401],
            'event registrations: student A' => ['event_registrations', 'studentA', 403],
            'event registrations: student B' => ['event_registrations', 'studentB', 403],
            'event registrations: owner' => ['event_registrations', 'owner', 200],
            'event registrations: other organizer' => ['event_registrations', 'other', 403],
        ];
    }

    #[DataProvider('matrix')]
    public function test_access_matrix(string $action, string $actorKey, int $expected): void
    {
        $this->request($action, $this->actor($actorKey))->assertStatus($expected);
    }

    public function test_students_only_see_their_own_registrations(): void
    {
        $this->request('my_registrations', $this->studentA)->assertJsonCount(1, 'data');
        $this->request('my_registrations', $this->studentB)->assertJsonCount(0, 'data');
    }

    public function test_full_event_returns_409(): void
    {
        $this->published->update(['capacity' => 1]);   // seats_taken is already 1

        $this->request('register', $this->studentB)
            ->assertStatus(409)
            ->assertJson(['code' => 'event_full']);
    }

    public function test_successful_registration_reduces_seats_left(): void
    {
        $this->request('register', $this->studentB)
            ->assertCreated()
            ->assertJsonPath('data.event_id', $this->published->id);

        $this->assertSame(2, $this->published->fresh()->seats_taken);
    }
}
