<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;

/**
 * There is no sign-up page, so accounts are made on the server with this command.
 */
#[Signature('users:create {email : Login email, also where reminders go} {--name= : Display name}')]
#[Description('Create a user who can log in (asks for the password)')]
class CreateUser extends Command
{
    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $name = (string) ($this->option('name') ?: strstr($email, '@', true));

        $validator = Validator::make(['email' => $email, 'name' => $name], [
            'email' => ['required', 'email', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $chosenPassword = password(
            label: 'Password for '.$email,
            required: true,
            validate: fn (string $value): ?string => mb_strlen($value) < 12 ? 'Use at least 12 characters.' : null,
        );

        User::query()->create(['name' => $name, 'email' => $email, 'password' => $chosenPassword]);

        $this->info("User {$email} created.");

        return self::SUCCESS;
    }
}
