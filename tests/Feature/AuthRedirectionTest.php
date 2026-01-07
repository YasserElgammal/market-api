<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthRedirectionTest extends TestCase
{
    /**
     * Test unauthenticated API requests return JSON 401 instead of redirecting.
     */
    public function test_unauthenticated_api_request_returns_json_401()
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJson([
                'status' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ]);
    }

    /**
     * Test login with missing credentials returns 422 instead of 500.
     */
    public function test_login_with_missing_credentials_returns_422()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'yasser@example.com',
            // password missing
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['message', 'data']);
    }
}
