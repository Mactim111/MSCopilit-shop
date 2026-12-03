<?php

namespace Tests\Feature;

use App\Models\EmailChangeVerification;
use App\Models\PhoneChangeVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ProfilePhoneChangeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_phone_change_generates_a_code_and_does_not_update_the_phone_before_verification(): void
    {
        $user = User::factory()->create();
        $newPhone = '+375 (33) 212-92-08';
        $loggedCode = null;

        Log::shouldReceive('info')
            ->once()
            ->withArgs(function (string $message, array $context) use (&$loggedCode, $user, $newPhone): bool {
                if (!preg_match('/^Phone verification code: (\d{4})$/', $message, $matches)) {
                    return false;
                }

                $loggedCode = $matches[1];
                return $context === ['user_id' => $user->id, 'phone' => $newPhone];
            });

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.phone.update'), ['phone' => '+375332129208'])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('phone_change_step', 'code');

        $this->assertMatchesRegularExpression('/^\d{4}$/', $loggedCode);
        $this->assertSame($user->phone, $user->fresh()->phone);
        $this->assertDatabaseHas('phone_change_verifications', [
            'user_id' => $user->id,
            'phone' => $newPhone,
            'attempts' => 0,
        ]);
        $this->assertNotSame(
            $loggedCode,
            PhoneChangeVerification::where('user_id', $user->id)->value('code_hash')
        );
    }

    public function test_submitting_the_unchanged_pending_phone_returns_to_its_existing_code(): void
    {
        $user = User::factory()->create();
        $phone = '+375 (33) 212-92-08';
        $this->requestPhoneCode($user, $phone);
        $verification = PhoneChangeVerification::where('user_id', $user->id)->firstOrFail();
        $oldCodeHash = $verification->code_hash;
        $oldResendAvailableAt = $verification->resend_available_at->timestamp;

        $this->from(route('profile'))
            ->post(route('profile.phone.update'), ['phone' => $phone])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('phone_change_step', 'code');

        $verification->refresh();
        $this->assertSame($oldCodeHash, $verification->code_hash);
        $this->assertSame($oldResendAvailableAt, $verification->resend_available_at->timestamp);
    }

    public function test_cancelling_phone_change_discards_the_pending_number(): void
    {
        $user = User::factory()->create();
        $this->requestPhoneCode($user, '+375 (33) 212-92-08');

        $this->from(route('profile'))
            ->post(route('profile.phone.cancel'))
            ->assertRedirect(route('profile'));

        $this->assertDatabaseMissing('phone_change_verifications', ['user_id' => $user->id]);
    }

    public function test_changing_the_pending_phone_sends_a_new_code_and_restarts_the_cooldown(): void
    {
        $user = User::factory()->create();
        $oldPhone = '+375 (33) 212-92-08';
        $newPhone = '+375 (33) 212-92-09';
        $loggedPhones = [];

        Log::shouldReceive('info')
            ->twice()
            ->withArgs(function (string $message, array $context) use (&$loggedPhones): bool {
                if (!preg_match('/^Phone verification code: \d{4}$/', $message)) {
                    return false;
                }

                $loggedPhones[] = $context['phone'];
                return true;
            });

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.phone.update'), ['phone' => $oldPhone])
            ->assertRedirect(route('profile'));
        $verification = PhoneChangeVerification::where('user_id', $user->id)->firstOrFail();
        $oldCodeHash = $verification->code_hash;

        $this->from(route('profile'))
            ->post(route('profile.phone.update'), ['phone' => $newPhone])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('phone_change_step', 'code');

        $verification->refresh();
        $this->assertSame($newPhone, $verification->phone);
        $this->assertNotSame($oldCodeHash, $verification->code_hash);
        $this->assertTrue($verification->resend_available_at->isFuture());
        $this->assertSame([$oldPhone, $newPhone], $loggedPhones);
    }

    public function test_phone_code_request_limit_returns_to_the_form_instead_of_http_429(): void
    {
        $user = User::factory()->create();
        $rateLimitKey = 'profile-phone-code:' . $user->id;
        RateLimiter::clear($rateLimitKey);

        Log::shouldReceive('info')
            ->times(5)
            ->withArgs(static fn (string $message): bool => preg_match('/^Phone verification code: \d{4}$/', $message) === 1);

        for ($number = 10; $number < 15; $number++) {
            $phone = sprintf('+375 (33) 212-92-%02d', $number);
            $this->actingAs($user)
                ->from(route('profile'))
                ->post(route('profile.phone.update'), ['phone' => $phone])
                ->assertRedirect(route('profile'))
                ->assertSessionHas('phone_change_step', 'code');
        }

        $response = $this->from(route('profile'))
            ->post(route('profile.phone.update'), ['phone' => '+375 (33) 212-92-15']);

        $response->assertStatus(302)
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('phone')
            ->assertSessionHas('phone_change_step', 'phone');
        $this->assertSame(5, RateLimiter::attempts($rateLimitKey));
    }

    public function test_phone_already_used_in_another_format_is_rejected(): void
    {
        $user = User::factory()->create();
        User::factory()->create(['phone' => '+375 (29) 123-45-67']);

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.phone.update'), ['phone' => '+375291234567'])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors(['phone' => 'Номер телефона уже занят']);

        $this->assertDatabaseMissing('phone_change_verifications', ['user_id' => $user->id]);
    }

    public function test_phone_is_updated_only_after_the_correct_code_is_verified(): void
    {
        $user = User::factory()->create();
        $newPhone = '+375 (33) 212-92-08';
        $code = $this->requestPhoneCode($user, $newPhone);

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.phone.verify'), ['code' => $code])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('phone_change_success', true);

        $this->assertSame($newPhone, $user->fresh()->phone);
        $this->assertDatabaseMissing('phone_change_verifications', ['user_id' => $user->id]);
    }

    public function test_wrong_phone_codes_are_limited_to_three_attempts(): void
    {
        $user = User::factory()->create();
        $code = $this->requestPhoneCode($user, '+375 (33) 212-92-08');
        $wrongCode = $code === '0000' ? '0001' : '0000';

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $response = $this->actingAs($user)
                ->from(route('profile'))
                ->post(route('profile.phone.verify'), ['code' => $wrongCode]);
        }

        $response->assertRedirect(route('profile'))
            ->assertSessionHasErrors(['code' => 'Вы исчерпали лимит попыток верификации.'])
            ->assertSessionHas('phone_change_attempts_exhausted', true);
        $this->assertSame(3, PhoneChangeVerification::where('user_id', $user->id)->value('attempts'));

        $this->from(route('profile'))
            ->post(route('profile.phone.verify'), ['code' => $code])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors(['code' => 'Вы исчерпали лимит попыток верификации.']);

        $this->assertSame($user->phone, $user->fresh()->phone);
    }

    public function test_phone_code_cannot_be_resent_before_the_sixty_second_cooldown(): void
    {
        $user = User::factory()->create();
        $this->requestPhoneCode($user, '+375 (33) 212-92-08');

        $this->from(route('profile'))
            ->post(route('profile.phone.resend'))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('phone_change_resend_error');
    }

    public function test_resending_phone_code_after_cooldown_rotates_code_and_resets_attempts(): void
    {
        $user = User::factory()->create();
        $this->requestPhoneCode($user, '+375 (33) 212-92-08');
        $verification = PhoneChangeVerification::where('user_id', $user->id)->firstOrFail();
        $verification->update([
            'attempts' => 3,
            'resend_available_at' => now()->subSecond(),
        ]);
        $oldCodeHash = $verification->code_hash;
        $loggedCode = null;

        Log::shouldReceive('info')
            ->once()
            ->withArgs(function (string $message) use (&$loggedCode): bool {
                if (!preg_match('/^Phone verification code: (\d{4})$/', $message, $matches)) {
                    return false;
                }

                $loggedCode = $matches[1];
                return true;
            });

        $this->from(route('profile'))
            ->post(route('profile.phone.resend'))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('phone_change_step', 'code');

        $verification->refresh();
        $this->assertSame(0, $verification->attempts);
        $this->assertNotSame($oldCodeHash, $verification->code_hash);
        $this->assertMatchesRegularExpression('/^\d{4}$/', $loggedCode);
    }

    public function test_phone_is_checked_again_when_verification_code_is_submitted(): void
    {
        $user = User::factory()->create();
        $phone = '+375 (33) 212-92-08';
        $code = $this->requestPhoneCode($user, $phone);
        User::factory()->create(['phone' => '+375332129208']);

        $this->from(route('profile'))
            ->post(route('profile.phone.verify'), ['code' => $code])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors(['phone' => 'Номер телефона уже занят']);

        $this->assertSame($user->phone, $user->fresh()->phone);
        $this->assertDatabaseMissing('phone_change_verifications', ['user_id' => $user->id]);
    }

    public function test_phone_code_expires_after_ten_minutes(): void
    {
        $user = User::factory()->create();
        $code = $this->requestPhoneCode($user, '+375 (33) 212-92-08');
        PhoneChangeVerification::where('user_id', $user->id)
            ->update(['expires_at' => now()->subSecond()]);

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.phone.verify'), ['code' => $code])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors(['code' => 'Срок действия кода истёк. Запросите новый код.']);

        $this->assertSame($user->phone, $user->fresh()->phone);
    }

    public function test_logout_discards_pending_email_and_phone_changes(): void
    {
        $user = User::factory()->create();
        $verificationTime = now();
        PhoneChangeVerification::create([
            'user_id' => $user->id,
            'phone' => '+375 (33) 212-92-08',
            'code_hash' => Hash::make('1234'),
            'expires_at' => $verificationTime->copy()->addMinutes(10),
            'resend_available_at' => $verificationTime->copy()->addSeconds(60),
            'attempts' => 0,
        ]);
        EmailChangeVerification::create([
            'user_id' => $user->id,
            'email' => 'pending-address@example.com',
            'code_hash' => Hash::make('1234'),
            'expires_at' => $verificationTime->copy()->addMinutes(10),
            'resend_available_at' => $verificationTime->copy()->addSeconds(60),
            'attempts' => 0,
        ]);

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertDatabaseMissing('phone_change_verifications', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('email_change_verifications', ['user_id' => $user->id]);
    }

    private function requestPhoneCode(User $user, string $phone): string
    {
        $code = null;

        Log::shouldReceive('info')
            ->once()
            ->withArgs(function (string $message) use (&$code): bool {
                if (!preg_match('/^Phone verification code: (\d{4})$/', $message, $matches)) {
                    return false;
                }

                $code = $matches[1];
                return true;
            });

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.phone.update'), ['phone' => $phone])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('phone_change_step', 'code');

        return $code;
    }
}
