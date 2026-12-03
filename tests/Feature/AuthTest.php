<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_game(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_user_can_register_and_is_authenticated(): void
    {
        $response = $this->post('/registar', [
            'name' => 'Teste Cassino',
            'email' => 'teste@example.com',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
            'is_admin' => true,
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'teste@example.com',
            'is_admin' => false,
        ]);
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $this->post('/registar', [
            'name' => 'Teste Cassino',
            'email' => 'teste@example.com',
            'password' => 'segredo123',
            'password_confirmation' => 'outra-senha',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'teste@example.com',
            'password' => bcrypt('segredo123'),
        ]);

        $this->post('/login', [
            'email' => 'teste@example.com',
            'password' => 'segredo123',
        ])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_login_returns_error(): void
    {
        $this->post('/login', [
            'email' => 'inexistente@example.com',
            'password' => 'senha-invalida',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
