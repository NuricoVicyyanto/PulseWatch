<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteAdmin extends Command
{
    protected $signature = 'users:promote {email : Email address of an existing user}';

    protected $description = 'Grant system administrator access to an existing user.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        if (! $user) {
            $this->error('No user found with that email. Register the account first.');

            return self::FAILURE;
        }

        if ($user->is_admin) {
            $this->info("{$user->email} is already an administrator.");

            return self::SUCCESS;
        }

        $user->update(['is_admin' => true]);

        $this->info("{$user->email} is now a system administrator.");

        return self::SUCCESS;
    }
}
