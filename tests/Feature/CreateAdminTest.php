<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'a-long-test-password';

    private function runCommand(string $email, string $password, string $again)
    {
        return $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Owner')
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Password (at least 12 characters, hidden while you type)', $password)
            ->expectsQuestion('Same password again', $again);
    }

    public function test_the_new_admin_can_sign_in_and_open_the_admin(): void
    {
        $this->runCommand('Owner@Example.com', self::PASSWORD, self::PASSWORD)->assertSuccessful();

        $this->post('/login', ['email' => 'owner@example.com', 'password' => self::PASSWORD]);

        $this->assertAuthenticated();
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_a_short_or_mistyped_password_creates_nothing(): void
    {
        $this->runCommand('owner@example.com', 'short', 'short')->assertFailed();
        $this->runCommand('owner@example.com', self::PASSWORD, 'something-else')->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_an_existing_account_is_left_alone(): void
    {
        $user = User::factory()->create(['email' => 'citizen@example.com']);

        $this->runCommand('citizen@example.com', self::PASSWORD, self::PASSWORD)->assertFailed();

        $this->assertFalse($user->fresh()->is_admin);
    }
}
