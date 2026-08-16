<?php

namespace Tests\Unit\Models;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * UT-015: Test User Account Lock After Max Attempts
     */
    public function test_user_lock_account_after_max_attempts(): void
    {
        $user = User::factory()->create([
            'failed_attempts' => 0,
            'locked_until' => null,
        ]);

        for ($i = 0; $i < User::MAX_ATTEMPTS; $i++) {
            $user->recordFailedAttempt();
        }

        $user->refresh();
        $this->assertTrue($user->isLocked());
    }

    /**
     * UT-016: Test User Lock Remaining Minutes
     */
    public function test_user_lock_remaining_minutes(): void
    {
        $user = User::factory()->create();
        $user->lockAccount();

        $remaining = $user->lockRemainingMinutes();
        $this->assertGreaterThan(0, $remaining);
        $this->assertLessThanOrEqual(User::LOCKOUT_MINUTES, $remaining);
    }

    /**
     * UT-017: Test User Clear Lockout
     */
    public function test_user_clear_lockout(): void
    {
        $user = User::factory()->create();
        $user->lockAccount();
        $this->assertTrue($user->isLocked());

        $user->clearLockout();
        $user->refresh();

        $this->assertFalse($user->isLocked());
        $this->assertEquals(0, $user->failed_attempts);
    }

    /**
     * UT-018: Test User Company Relation
     */
    public function test_user_has_one_company(): void
    {
        $user = User::factory()
            ->has(\App\Models\Company::factory())
            ->create();

        $this->assertNotNull($user->company);
        $this->assertEquals($user->id, $user->company->user_id);
    }

    /**
     * UT-019: Test User Password Hashing
     */
    public function test_user_password_hashing(): void
    {
        $password = 'test-password-123';
        $user = User::factory()->create(['password' => $password]);

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($password, $user->password));
    }
}
