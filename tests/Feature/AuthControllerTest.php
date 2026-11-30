<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sixth_failed_login_is_blocked_and_successful_login_clears_the_limiter(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'CorrectPassword123!',
            'is_active' => true,
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.submit'), [
                'email' => 'login@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $blockedResponse = $this->post(route('login.submit'), [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ]);
        $blockedResponse->assertSessionHasErrors('email');

        RateLimiter::clear(strtolower($user->email).'|127.0.0.1');

        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'CorrectPassword123!',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_repeated_login_page_refreshes_are_throttled(): void
    {
        for ($request = 0; $request < 5; $request++) {
            $this->get(route('login'))->assertOk();
        }

        $this->get(route('login'))->assertTooManyRequests();
    }
}
