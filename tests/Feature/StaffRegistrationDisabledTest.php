<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffRegistrationDisabledTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_register_returns_404_for_guests(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_post_register_returns_404_for_guests(): void
    {
        $this->post('/register', [
            'name' => 'Someone',
            'email' => 'someone@example.com',
            'password' => 'password12345',
            'password_confirmation' => 'password12345',
        ])->assertNotFound();
    }
}
