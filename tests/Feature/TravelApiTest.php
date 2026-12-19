<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_search_combines_type_category_and_destination(): void
    {
        $query = http_build_query(['type' => 'tour', 'category' => 'bangladesh', 'q' => "Cox's Bazar"]);

        $this->getJson('/api/v1/catalog?'.$query)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'coastal-escape');

        $this->getJson('/api/v1/catalog/unknown')->assertNotFound();
    }

    public function test_booking_requests_persist_and_invalid_requests_do_not(): void
    {
        $payload = [
            'slug' => 'coastal-escape',
            'name' => 'Demo Traveler',
            'email' => 'demo@example.com',
            'date' => now()->addDay()->toDateString(),
            'guests' => 2,
        ];

        $this->postJson('/api/v1/bookings', array_replace($payload, ['slug' => 'unknown', 'guests' => 0]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug', 'guests']);

        $response = $this->postJson('/api/v1/bookings', $payload)->assertCreated();
        $this->assertDatabaseHas('travel_inquiries', ['type' => 'booking', 'reference' => $response->json('reference')]);
        $this->assertDatabaseCount('travel_inquiries', 1);
    }

    public function test_contact_and_newsletter_requests_are_saved(): void
    {
        $this->postJson('/api/v1/contact', ['name' => 'Demo Traveler', 'email' => 'demo@example.com', 'message' => 'I have a question.'])
            ->assertCreated();
        $this->assertDatabaseHas('travel_inquiries', ['type' => 'contact']);

        $this->postJson('/api/v1/newsletter', ['email' => 'Demo@example.com'])->assertOk();
        $this->postJson('/api/v1/newsletter', ['email' => 'demo@example.com'])->assertOk();
        $this->assertDatabaseHas('newsletter_subscriptions', ['email' => 'demo@example.com']);
        $this->assertDatabaseCount('newsletter_subscriptions', 1);
    }
}
