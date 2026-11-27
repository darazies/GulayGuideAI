<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'sandarafillartos@gmail.com');
        $password = env('ADMIN_PASSWORD', 'Sandarafillartos#06152004');
        $name = $this->uniqueName(env('ADMIN_NAME', 'administrator'), $email);

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );
    }

    private function uniqueName(string $name, string $email): string
    {
        $existingUser = User::where('name', $name)
            ->where('email', '<>', $email)
            ->first();

        if (! $existingUser) {
            return $name;
        }

        $prefix = strstr($email, '@', true) ?: 'admin';

        return $name . ' ' . $prefix;
    }
}
