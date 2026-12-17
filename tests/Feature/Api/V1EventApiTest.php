<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class V1EventApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_is_paginated_with_iso_dates(): void
    {
        Event::factory()->count(12)->create(['status' => 'published']);

        $this->getJson('/api/v1/events?per_page=5')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonStructure(['data' => [['id', 'title', 'starts_at', 'seats_left']], 'links', 'meta']);

        $date = $this->getJson('/api/v1/events')->json('data.0.starts_at');
        $this->assertNotFalse(\DateTimeImmutable::createFromFormat(\DATE_ATOM, $date));   // ISO 8601
    }

    public function test_filter_and_sort_are_applied(): void
    {
        Event::factory()->create(['status' => 'published', 'category' => 'Sports', 'title' => 'B Futsal']);
        Event::factory()->create(['status' => 'published', 'category' => 'Sports', 'title' => 'A Netball']);
        Event::factory()->create(['status' => 'published', 'category' => 'Technology', 'title' => 'C Hack']);

        $this->getJson('/api/v1/events?filter[category]=Sports&sort=title')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'A Netball');
    }

    public function test_unsupported_sort_field_is_rejected(): void
    {
        $this->getJson('/api/v1/events?sort=password')
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'code', 'correlation_id', 'errors' => ['sort']])
            ->assertJson(['code' => 'validation_failed']);
    }

    public function test_unsupported_filter_is_rejected(): void
    {
        $this->getJson('/api/v1/events?filter[password]=x')
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['filter']]);
    }

    public function test_unknown_event_returns_404_in_standard_format(): void
    {
        $this->getJson('/api/v1/events/999999')
            ->assertNotFound()
            ->assertJson(['code' => 'not_found'])
            ->assertJsonStructure(['message', 'code', 'correlation_id'])
            ->assertHeader('X-Correlation-ID');
    }

    public function test_guest_gets_401_in_standard_format(): void
    {
        $this->getJson('/api/v1/me/registrations')
            ->assertUnauthorized()
            ->assertJson(['code' => 'unauthenticated']);
    }

    public function test_errors_keep_the_callers_correlation_id(): void
    {
        $id = (string) Str::uuid();

        foreach (['/api/v1/me/registrations' => 401, '/api/v1/events/999' => 404, '/api/v1/nope' => 404] as $url => $status) {
            $this->withHeader('X-Correlation-ID', $id)->getJson($url)
                ->assertStatus($status)
                ->assertHeader('X-Correlation-ID', $id)
                ->assertJsonPath('correlation_id', $id);
        }
    }

    public function test_valid_correlation_id_is_echoed_and_invalid_one_is_replaced(): void
    {
        $id = (string) Str::uuid();
        $this->withHeader('X-Correlation-ID', $id)->getJson('/api/v1/events')
            ->assertHeader('X-Correlation-ID', $id);

        $response = $this->withHeader('X-Correlation-ID', "bad\nvalue")->getJson('/api/v1/events');
        $this->assertTrue(Str::isUuid($response->headers->get('X-Correlation-ID')));
    }
}
