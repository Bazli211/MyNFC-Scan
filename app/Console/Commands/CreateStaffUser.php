<?php

namespace App\Console\Commands;

use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateStaffUser extends Command
{
    protected $signature = 'campusguard:staff';
    protected $description = 'Create a CampusGuard staff login';

    public function handle(): int
    {
        $identity = Validator::make([
            'name' => trim((string) $this->ask('Name')),
            'email' => strtolower(trim((string) $this->ask('Email'))),
            'staff_id' => trim((string) $this->ask('Staff ID')),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'staff_id' => ['required', 'string', 'max:255', 'unique:users,staff_id'],
        ]);

        if ($identity->fails()) {
            $this->error($identity->errors()->first());

            return self::FAILURE;
        }

        $password = $this->secret('New password', false);
        $confirmation = $this->secret('Confirm password', false);
        if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72 || $password !== $confirmation) {
            $this->error('Enter the same password twice, using between 12 and 72 bytes.');

            return self::FAILURE;
        }

        User::create($identity->validated() + ['password' => Hash::make($password)]);
        $this->info('Staff account created.');

        return self::SUCCESS;
    }
}
