<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('flipplay:creator {email : Email akun yang akan diberi akses creator}')]
#[Description('Berikan akses Creator Studio kepada akun yang sudah terdaftar.')]
class GrantCreatorRole extends Command
{
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Akun tidak ditemukan. Daftarkan akun terlebih dahulu.');

            return Command::FAILURE;
        }

        $user->update(['role' => 'creator']);
        $this->info("Akses creator diberikan kepada {$user->email}.");

        return Command::SUCCESS;
    }
}
