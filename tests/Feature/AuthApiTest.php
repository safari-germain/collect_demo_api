<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_frontend_can_register_user_with_nom_postnom_code_and_password(): void
    {
        $response = $this->postJson('/api/register', [
            'nom' => 'Jean',
            'postnom' => 'Kasongo',
            'code' => 'USR-001',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.nom', 'Jean')
            ->assertJsonPath('user.postnom', 'Kasongo')
            ->assertJsonPath('user.code', 'USR-001');

        $this->assertDatabaseHas('users', [
            'nom' => 'Jean',
            'postnom' => 'Kasongo',
            'code' => 'USR-001',
        ]);
    }

    public function test_frontend_can_login_and_fetch_user_detail(): void
    {
        $user = User::factory()->create([
            'name' => 'Jean Kasongo',
            'nom' => 'Jean',
            'postnom' => 'Kasongo',
            'code' => 'USR-LOGIN',
            'password' => Hash::make('secret123'),
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'code' => 'USR-LOGIN',
            'password' => 'secret123',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('login_id', $user->id);

        $token = (string) $loginResponse->json('access_token');

        $this->getJson('/api/userdetail/'.$user->id, [
            'Authorization' => 'Bearer '.$token,
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.code', 'USR-LOGIN');
    }
}
