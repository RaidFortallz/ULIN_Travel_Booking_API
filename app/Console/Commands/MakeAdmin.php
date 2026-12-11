<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeAdmin extends Command
{
    protected $signature = 'ulin:make-admin {email : Email of an existing user}';

    protected $description = 'Give an existing user the admin role';

    public function handle(): int
    {
        $user = User::where('email', Str::lower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->error('User not found. Register the account first.');

            return self::FAILURE;
        }

        $user->forceFill(['role' => 'admin'])->save();
        $user->tokens()->delete();

        $this->info("{$user->email} is now an admin. They must log in again.");

        return self::SUCCESS;
    }
}