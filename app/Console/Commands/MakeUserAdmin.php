<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeUserAdmin extends Command
{
    protected $signature = 'user:make-admin {email : Email address of the existing user}';

    protected $description = 'Promote an existing user account to admin';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("No user found with email {$email}.");

            return self::FAILURE;
        }

        $user->update(['role' => 'admin']);

        $this->info("{$user->email} is now an admin.");

        return self::SUCCESS;
    }
}
