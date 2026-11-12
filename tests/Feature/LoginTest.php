<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::factory()->create([
            'email' => 'maham@rheve.co',
            'password' => 'password123',
        ]);
    }

    public function test_user_can_sign_in_with_correct_details(): void
    {
        $this->makeUser();

        $this->postJson('/api/login', [
            'email' => 'maham@rheve.co',
            'password' => 'password123',
        ])->assertOk()
          ->assertJsonStructure(['user' => ['id', 'email'], 'token']);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->makeUser();

        $this->postJson('/api/login', [
            'email' => 'maham@rheve.co',
            'password' => 'wrong-password',
        ])->assertStatus(401)
          ->assertJson(['message' => 'Email or password is incorrect']);
    }

    public function test_unknown_email_gets_the_same_message(): void
    {
        $this->postJson('/api/login', [
            'email' => 'nobody@rheve.co',
            'password' => 'password123',
        ])->assertStatus(401)
          ->assertJson(['message' => 'Email or password is incorrect']);
    }

    public function test_empty_fields_are_reported(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_sign_out_removes_the_token(): void
    {
        $this->makeUser();
        $token = $this->postJson('/api/login', [
            'email' => 'maham@rheve.co',
            'password' => 'password123',
        ])->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_protected_route_needs_a_token(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }
}