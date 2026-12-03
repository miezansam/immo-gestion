<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'nom' => 'Koné',
            'prenoms' => 'Awa',
            'telephone' => '07 08 09 10 11',
            'email' => 'Test@Example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'nom' => 'KONÉ', 'role' => 'gestionnaire']);
    }

    public function test_password_must_contain_letters_and_numbers(): void
    {
        $this->post('/register', [
            'nom' => 'Koné',
            'prenoms' => 'Awa',
            'telephone' => '0708091011',
            'email' => 'awa@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }
}
