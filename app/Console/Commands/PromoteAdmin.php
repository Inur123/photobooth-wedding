<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('users:promote-admin {email}')]
#[Description('Berikan akses admin kepada akun aktif yang emailnya sudah terverifikasi.')]
class PromoteAdmin extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->where('is_active', true)->whereNotNull('email_verified_at')->first();
        if (! $user) {
            $this->error('Akun aktif dengan email terverifikasi tidak ditemukan.');

            return self::FAILURE;
        }
        if ($user->is_admin) {
            $this->info('Akun ini sudah memiliki akses admin.');

            return self::SUCCESS;
        }
        if (! $this->confirm("Berikan akses admin kepada {$user->email}?")) {
            return self::FAILURE;
        }

        $updated = User::whereKey($user->id)->where('email', $email)->where('is_active', true)
            ->whereNotNull('email_verified_at')->update(['is_admin' => true]);

        return $updated === 1 ? self::SUCCESS : self::FAILURE;
    }
}
