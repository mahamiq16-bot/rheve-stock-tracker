<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Maham Iqbal',
            'email' => 'maham@rheve.co',
            'password' => 'password123',
        ], $overrides);
    }

    public function test_user_can_register_with_valid_details(): void
    {
        $response = $this->postJson('/api/register', $this->validData());

        $response->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);
        $this->assertDatabaseHas('users', ['email' => 'maham@rheve.co']);
    }

    public function test_password_is_stored_hashed(): void
    {
        $this->postJson('/api/register', $this->validData());

        $user = User::where('email', 'maham@rheve.co')->first();
        $this->assertNotEquals('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'maham@rheve.co']);

        $this->postJson('/api/register', $this->validData())
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'email' => 'An account with this email already exists.',
            ]);
    }

    public function test_missing_fields_are_reported(): void
    {
        $this->postJson('/api/register', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_short_password_is_rejected(): void
    {
        $this->postJson('/api/register', $this->validData(['password' => 'short']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }
}