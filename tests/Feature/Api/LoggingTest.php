<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoggingTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<MessageLogged> */
    private array $logs = [];

    protected function setUp(): void
    {
        parent::setUp();
        Log::listen(function (MessageLogged $log) {
            $this->logs[] = $log;
        });
    }

    public function test_registration_log_has_operation_user_resource_and_correlation_id(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $event = Event::factory()->create();
        $id = (string) Str::uuid();

        $this->actingAs($student)->withHeader('X-Correlation-ID', $id)
            ->postJson("/api/v1/events/{$event->id}/registrations", ['attendance_mode' => 'online'])
            ->assertCreated();

        $this->assertCount(1, $this->logs);
        $this->assertSame('registration.created', $this->logs[0]->message);
        $this->assertEquals([
            'correlation_id' => $id,
            'user_id' => $student->id,
            'event_id' => $event->id,
            'registration_id' => $event->registrations()->sole()->id,
        ], $this->logs[0]->context);
    }

    public function test_rejected_registration_is_one_log_line_without_a_stack_trace(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $event = Event::factory()->create(['capacity' => 1, 'seats_taken' => 1]);

        $this->actingAs($student)
            ->postJson("/api/v1/events/{$event->id}/registrations", ['attendance_mode' => 'online'])
            ->assertConflict();

        $this->assertSame(['registration.rejected'], array_column($this->logs, 'message'));
        $this->assertSame('event_full', $this->logs[0]->context['reason']);
        $this->assertSame($student->id, $this->logs[0]->context['user_id']);
    }

    public function test_login_logs_contain_no_credentials(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-secret']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertSame(['auth.login_failed', 'auth.login'], array_column($this->logs, 'message'));
        foreach ($this->logs as $log) {
            $this->assertArrayHasKey('correlation_id', $log->context);
            $this->assertArrayNotHasKey('password', $log->context);
            $this->assertStringNotContainsString('wrong-secret', json_encode($log->context));
            $this->assertStringNotContainsString($user->email, json_encode($log->context));
        }
    }
}
