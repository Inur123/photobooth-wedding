<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_configuration_does_not_pass_production_checks(): void
    {
        $this->artisan('app:check-deployment')
            ->expectsOutputToContain('APP_ENV=production')
            ->expectsOutputToContain('Turnstile')
            ->assertFailed();
    }

    public function test_admin_access_requires_active_verified_account_and_explicit_confirmation(): void
    {
        $user = User::factory()->unverified()->create();
        $args = ['email' => $user->email];
        $this->artisan('users:promote-admin', $args)->assertFailed();
        $user->markEmailAsVerified();
        $user->update(['is_active' => false]);
        $this->artisan('users:promote-admin', $args)->assertFailed();
        $user->update(['is_active' => true]);
        $this->artisan('users:promote-admin', $args)->expectsConfirmation("Berikan akses admin kepada {$user->email}?", 'no')->assertFailed();
        $this->assertFalse($user->refresh()->is_admin);
        $this->artisan('users:promote-admin', $args)->expectsConfirmation("Berikan akses admin kepada {$user->email}?", 'yes')->assertSuccessful();
        $this->assertTrue($user->refresh()->is_admin);
    }
}
