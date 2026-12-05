<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_login_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Connexion');
    }

    public function test_admin_can_log_in(): void
    {
        $user = User::factory()->create(['email' => 'admin@awani.ma']);

        $this->post(route('login.store'), [
            'email' => 'admin@awani.ma',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        User::factory()->create(['email' => 'admin@awani.ma']);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'admin@awani.ma',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_redirects_back_to_the_intended_page(): void
    {
        $user = User::factory()->create(['email' => 'admin@awani.ma']);

        $this->get(route('admin.orders.index'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => 'admin@awani.ma',
            'password' => 'password',
        ])->assertRedirect(route('admin.orders.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->create(['email' => 'admin@awani.ma']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'admin@awani.ma',
                'password' => 'wrong-password',
            ]);
        }

        $this->post(route('login.store'), [
            'email' => 'admin@awani.ma',
            'password' => 'wrong-password',
        ])->assertStatus(429);

        $this->assertGuest();
    }
}
