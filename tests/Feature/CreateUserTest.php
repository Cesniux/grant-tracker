<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_be_created_from_the_command_line(): void
    {
        $this->artisan('users:create', ['email' => 'me@example.org', '--name' => 'Me'])
            ->expectsQuestion('Password for me@example.org', 'a-long-enough-password')
            ->assertSuccessful();

        $user = User::query()->where('email', 'me@example.org')->sole();
        $this->assertSame('Me', $user->name);
        $this->assertTrue(Hash::check('a-long-enough-password', $user->password));
    }

    public function test_an_email_that_is_already_taken_is_refused(): void
    {
        User::factory()->create(['email' => 'me@example.org']);

        $this->artisan('users:create', ['email' => 'me@example.org'])->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
