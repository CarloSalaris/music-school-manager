<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Creates the first administrator of a real installation, where the demo
 * users are not seeded. Asks for everything, the password included, so it
 * never ends up in the shell history.
 */
#[Signature('app:create-admin')]
#[Description('Crea un account amministratore')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Nome'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (almeno 8 caratteri)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        User::create([...$data, 'role' => Role::Admin]);

        $this->info("Amministratore {$data['email']} creato.");

        return self::SUCCESS;
    }
}
