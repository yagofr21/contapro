<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_closed_registration_refuses_new_accounts_and_hides_the_link(): void
    {
        config(['auth.registration_enabled' => false]);

        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertDatabaseCount('users', 0);
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->where('canRegister', false));
    }

    public function test_login_hides_the_demo_access_in_production(): void
    {
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('showDemoAccess', true));

        $this->app['env'] = 'production';

        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('showDemoAccess', false));
    }
}
