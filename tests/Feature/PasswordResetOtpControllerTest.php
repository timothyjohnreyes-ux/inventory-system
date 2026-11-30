<?php

namespace Tests\Feature;

use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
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

    public function test_password_reset_deletes_the_users_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['is_active' => true]);
        $otp = PasswordResetOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make('123456'),
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'verified_at' => now(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'password-reset-target-session',
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->withSession([
            'password_reset_user_id' => $user->id,
            'password_reset_verified_at' => now()->timestamp,
        ])->post(route('password.update'), [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('sessions', ['id' => 'password-reset-target-session']);
        $this->assertDatabaseMissing('password_reset_otps', ['id' => $otp->id]);
    }

    public function test_failed_verifications_across_codes_block_verification_and_new_codes_for_one_hour(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'limit@example.com', 'is_active' => true]);
        PasswordResetOtp::create([
            'user_id' => $user->id,
            'otp_hash' => Hash::make('123456'),
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
        ]);

        $this->withSession([
            'password_reset_email' => $user->email,
            'password_reset_otp_requested' => true,
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password.otp.verify'), ['otp' => '654321'])
                ->assertSessionHasErrors('otp');
        }

        $this->travel(61)->seconds();
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'));

        $this->travel(61)->seconds();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password.otp.verify'), ['otp' => '654321'])
                ->assertSessionHasErrors('otp');
        }

        $this->travel(61)->seconds();
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('success');

        Mail::assertSentCount(1);

        $this->travel(60)->minutes();
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'));

        Mail::assertSentCount(2);
    }
}
