<?php

namespace Tests\Feature;

use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetOtpControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_otp_is_accepted_after_one_wrong_attempt(): void
    {
        $user = User::factory()->create([
            'email' => 'otp@example.com',
            'is_active' => true,
        ]);

        PasswordResetOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make('123456'),
            'sent_at' => now(),
            'expires_at' => now()->subSeconds(23),
            'attempts' => 0,
        ]);

        $this->withSession([
            'password_reset_email' => $user->email,
            'password_reset_otp_requested' => true,
        ]);

        $wrongResponse = $this->post(route('password.otp.verify'), [
            'otp' => '654321',
        ]);

        $wrongResponse->assertSessionHasErrors('otp');
        $this->assertDatabaseHas('password_reset_otps', [
            'user_id' => $user->id,
            'attempts' => 1,
            'verified_at' => null,
        ]);

        $validResponse = $this->post(route('password.otp.verify'), [
            'otp' => '123456',
        ]);

        $validResponse
            ->assertRedirect(route('password.reset.form'))
            ->assertSessionHas('password_reset_user_id', $user->id);

        $this->assertDatabaseHas('password_reset_otps', [
            'user_id' => $user->id,
            'attempts' => 0,
        ]);

        $this->assertNotNull(
            PasswordResetOtp::where('user_id', $user->id)->firstOrFail()->verified_at
        );
    }
}
