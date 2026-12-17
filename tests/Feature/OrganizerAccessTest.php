<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The organizer web pages must enforce the same EventPolicy as the API. */
class OrganizerAccessTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $owner = User::factory()->create(['role' => 'organizer']);
        $this->event = Event::factory()->for($owner, 'owner')->create(['title' => 'Owned Event']);
    }

    public static function pages(): array
    {
        return [
            'show' => ['get', 'show'],
            'edit' => ['get', 'edit'],
            'update' => ['put', 'update'],
            'delete' => ['delete', 'destroy'],
            'add attendee' => ['post', 'registrations.store'],
        ];
    }

    private function visit(string $method, string $action): TestResponse
    {
        return $this->{$method}(route("organizer.events.{$action}", $this->event));
    }

    #[DataProvider('pages')]
    public function test_guest_is_sent_to_login(string $method, string $action): void
    {
        $this->visit($method, $action)->assertRedirect(route('login'));
        $this->assertModelExists($this->event);
    }

    #[DataProvider('pages')]
    public function test_student_and_non_owner_get_403(string $method, string $action): void
    {
        foreach (['student', 'organizer'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->visit($method, $action)->assertForbidden();
        }
        $this->assertModelExists($this->event);
    }

    public function test_student_cannot_open_the_list_or_create_events(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'student']));

        $this->get(route('organizer.events.index'))->assertForbidden();
        $this->get(route('organizer.events.create'))->assertForbidden();
        $this->post(route('organizer.events.store'))->assertForbidden();
        $this->get(route('explorer'))->assertDontSee('Manage Events');
    }

    public function test_list_shows_only_the_organizers_own_events(): void
    {
        $this->actingAs($this->event->owner)->get(route('organizer.events.index'))->assertSee('Owned Event');

        $this->actingAs(User::factory()->create(['role' => 'organizer']))
            ->get(route('organizer.events.index'))->assertOk()->assertDontSee('Owned Event');
    }
}
