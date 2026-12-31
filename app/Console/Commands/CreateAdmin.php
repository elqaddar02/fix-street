<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * The site has no page that makes someone an admin, and a new install has no
 * account at all. This runs on the server, so only its owner can use it.
 */
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create an admin account (asks for the name, email and password)';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Name'));
        $email = mb_strtolower(trim((string) $this->ask('Email')));
        // Typed hidden, never an option: a command line is kept in the shell history.
        $password = (string) $this->secret('Password (at least 12 characters, hidden while you type)');
        $again = (string) $this->secret('Same password again');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $again,
        ], [
            'name' => ['required', 'string', 'max:255'],
            // An existing citizen account is refused, never silently promoted.
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        // Already verified: whoever runs this owns the server, and mail may not work yet.
        (new User)->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_admin' => true,
            'active' => true,
            'email_verified_at' => now(),
        ])->save();

        $this->info("Admin account created for {$email}. Sign in at ".route('login'));

        return self::SUCCESS;
    }
}
