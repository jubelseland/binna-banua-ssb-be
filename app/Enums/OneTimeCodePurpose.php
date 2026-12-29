<?php

namespace App\Enums;

/**
 * What an emailed one-time code proves. A code issued for one purpose never verifies another.
 */
enum OneTimeCodePurpose: string
{
    case PasswordReset = 'password_reset';

    public function mailSubject(): string
    {
        return match ($this) {
            self::PasswordReset => 'Kode atur ulang kata sandi Binna Banua',
        };
    }

    public function mailIntro(): string
    {
        return match ($this) {
            self::PasswordReset => 'Kami menerima permintaan untuk mengatur ulang kata sandi akun Binna Banua dengan email ini. Masukkan kode berikut di halaman lupa kata sandi:',
        };
    }

    public function mailIgnoreNotice(): string
    {
        return match ($this) {
            self::PasswordReset => 'Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini. Kata sandi Anda tidak berubah.',
        };
    }
}
