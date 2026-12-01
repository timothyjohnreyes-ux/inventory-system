<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_returns_an_info_message_when_user_is_unchanged(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Taylor Staff',
            'email' => 'taylor.staff@example.com',
            'role' => User::ROLE_STAFF,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => '1',
                'password' => null,
                'password_confirmation' => null,
            ]);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('info', 'No changes were made to the user.')
            ->assertSessionMissing('success');

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_update_saves_user_changes_and_returns_success(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Taylor Staff',
            'email' => 'taylor.staff@example.com',
            'role' => User::ROLE_STAFF,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->put(route('users.update', $user), [
                'name' => 'Taylor Updated',
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => '1',
                'password' => null,
                'password_confirmation' => null,
            ]);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'User Taylor Updated updated successfully!');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Taylor Updated',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'updated',
            'module' => 'User',
        ]);
    }
}
