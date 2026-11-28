<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class MakePawcareAdmin extends Command
{
    protected $signature = 'pawcare:make-admin {email?}';
    protected $description = 'Create or promote a PawCare administrator account';
    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Email admin');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) { $this->error('Email tidak valid.'); return self::FAILURE; }
        $name = $this->ask('Nama admin', 'PawCare Admin');
        $password = $this->secret('Kata sandi (minimal 10 karakter)');
        if (! is_string($password) || strlen($password) < 10) { $this->error('Kata sandi minimal 10 karakter.'); return self::FAILURE; }
        $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => Hash::make($password), 'role' => 'admin']);
        $this->info("Akun admin {$user->email} siap digunakan.");
        return self::SUCCESS;
    }
}
