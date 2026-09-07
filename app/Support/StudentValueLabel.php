<?php

namespace App\Support;

final class StudentValueLabel
{
    /** @var array<string, string> */
    private const GENDERS = ['male' => 'Laki-laki', 'female' => 'Perempuan', 'l' => 'Laki-laki', 'p' => 'Perempuan'];

    /** @var array<string, string> */
    private const RELIGIONS = ['islam' => 'Islam', 'kristen' => 'Kristen', 'katolik' => 'Katolik', 'hindu' => 'Hindu', 'buddha' => 'Buddha', 'konghucu' => 'Konghucu', 'lainnya' => 'Lainnya'];

    /** @var array<string, string> */
    private const REGISTRATION_STATUSES = ['draft' => 'Draf', 'submitted' => 'Diajukan', 'under_review' => 'Sedang ditinjau', 'accepted' => 'Diterima', 'rejected' => 'Ditolak', 'waitlisted' => 'Daftar tunggu'];

    /** @var array<string, string> */
    private const PLAYER_STATUSES = ['pending' => 'Menunggu', 'active' => 'Aktif', 'inactive' => 'Tidak aktif', 'alumni' => 'Alumni'];

    /** @var array<string, string> */
    private const GUARDIAN_RELATIONS = ['father' => 'Ayah', 'mother' => 'Ibu', 'guardian' => 'Wali'];

    public static function gender(?string $value): ?string
    {
        return self::lookup($value, self::GENDERS);
    }

    public static function religion(?string $value): ?string
    {
        return self::lookup($value, self::RELIGIONS);
    }

    public static function registrationStatus(?string $value): ?string
    {
        return self::lookup($value, self::REGISTRATION_STATUSES);
    }

    public static function playerStatus(?string $value): ?string
    {
        return self::lookup($value, self::PLAYER_STATUSES);
    }

    public static function guardianRelation(?string $value): ?string
    {
        return self::lookup($value, self::GUARDIAN_RELATIONS);
    }

    /** @param array<string, string> $values */
    private static function lookup(?string $value, array $values): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return $values[strtolower(trim($value))] ?? $value;
    }
}
