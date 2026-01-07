<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExceptionHandlerTest extends TestCase
{
    /**
     * Test that 404 responses follow the API format.
     */
    public function test_not_found_exception_returns_api_format(): void
    {
        $response = $this->getJson('/api/non-existent-route');

        $response->assertStatus(404)
            ->assertJson([
                'status' => false,
                'message' => 'The requested resource was not found.',
                'data' => null,
            ]);
    }
}
