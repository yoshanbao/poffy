<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_mailer_offers_the_code_form_and_does_not_request_an_email(): void
    {
        config(['mail.default' => 'log']);
        Notification::fake();
        $user = User::factory()->create();
        $this->get('/forgot-password')->assertOk()->assertSeeText('Email delivery is unavailable')
            ->assertSeeText('Use a recovery code')->assertDontSeeText('Email reset link');
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasErrors('email');
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);

        config(['mail.default' => 'smtp']);
        $this->get('/forgot-password')->assertSeeText('Email reset link')->assertSeeText('Use my saved recovery code');
    }

    public function test_code_is_optional_password_protected_stored_as_a_digest_and_revealed_once(): void
    {
        $this->get('/account/recovery')->assertRedirect('/login');
        $user = User::factory()->create(['password' => 'first-password']);
        $this->actingAs($user)->get('/account/recovery')->assertSeeText('Create a recovery code');
        $this->from('/account/recovery')->post('/account/recovery', ['current_password' => 'incorrect'])->assertSessionHasErrors('current_password');
        $this->assertNull($user->fresh()->recovery_code_hash);
        $code = $this->generateCode();
        $digest = $user->fresh()->recovery_code_hash;
        $this->assertSame(hash('sha256', str_replace('-', '', $code)), $digest);
        $this->assertArrayNotHasKey('recovery_code_hash', $user->fresh()->toArray());
        $this->get('/account/recovery')->assertSeeText('Replace your recovery code')->assertDontSee($code);
        $secondCode = $this->generateCode();
        $this->assertNotSame($code, $secondCode);
        $this->assertNotSame($digest, $user->fresh()->recovery_code_hash);
    }

    public function test_recovery_code_changes_password_once_and_revokes_an_existing_email_link(): void
    {
        $user = User::factory()->create(['password' => 'first-password']);
        $this->actingAs($user);
        $code = $this->generateCode();
        $token = Password::createToken($user);
        $this->post('/logout');
        $input = $this->newPassword($user) + ['recovery_code' => strtolower(str_replace('-', ' ', $code))];

        $this->post('/recover-with-code', $input)->assertRedirect('/login');
        $this->assertTrue(Hash::check('second-password', $user->fresh()->password));
        $this->assertNull($user->fresh()->recovery_code_hash);
        $this->assertFalse(Password::tokenExists($user, $token));
        $this->post('/recover-with-code', $input)->assertSessionHasErrorsIn('code', 'recovery_code');
    }

    public function test_email_link_reset_revokes_the_offline_code(): void
    {
        $user = User::factory()->create(['password' => 'first-password']);
        $this->actingAs($user);
        $code = $this->generateCode();
        $token = Password::createToken($user);
        $this->post('/logout');

        $this->post('/reset-password', $this->newPassword($user) + ['token' => $token])->assertRedirect('/login');
        $this->assertNull($user->fresh()->recovery_code_hash);
        $this->post('/recover-with-code', $this->newPassword($user) + ['recovery_code' => $code])->assertSessionHasErrorsIn('code', 'recovery_code');
    }

    public function test_invalid_code_feedback_is_generic_and_form_errors_do_not_flash_credentials(): void
    {
        $user = User::factory()->create(['password' => 'first-password']);
        $data = $this->newPassword($user) + ['recovery_code' => str_repeat('A', 32)];
        foreach ([$user->email, 'missing@example.test'] as $email) {
            $this->post('/recover-with-code', array_replace($data, ['email' => $email]))
                ->assertSessionHasErrorsIn('code', ['recovery_code' => 'The email and recovery code do not match an active code.'])
                ->assertSessionMissing('_old_input.recovery_code')->assertSessionMissing('_old_input.password');
        }
        $this->post('/recover-with-code', array_replace($data, ['password_confirmation' => 'mismatch']))
            ->assertSessionHasErrorsIn('code', 'password')->assertSessionMissing('_old_input.recovery_code');
        $this->assertTrue(Hash::check('first-password', $user->fresh()->password));
    }

    private function generateCode(): string
    {
        $this->post('/account/recovery', ['current_password' => 'first-password'])->assertRedirect('/account/recovery');
        $response = $this->get('/account/recovery')->assertOk()->assertSeeText('Save your recovery code');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $code = $response->viewData('issuedCode');
        $this->assertMatchesRegularExpression('/^[A-F0-9]{4}(-[A-F0-9]{4}){7}$/', $code);
        return $code;
    }

    private function newPassword(User $user): array
    {
        return ['email' => $user->email, 'password' => 'second-password', 'password_confirmation' => 'second-password'];
    }
}
