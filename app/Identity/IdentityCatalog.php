<?php

namespace App\Identity;

final class IdentityCatalog
{
    /**
     * @return list<string>
     */
    public static function roles(): array
    {
        return [
            'admin',
            'admin_staff',
            'admin_finance',
            'admin_operations',
            'admin_health',
            'admin_tournament',
            'pelatih',
            'siswa',
        ];
    }

    /**
     * @return list<string>
     */
    public static function permissions(): array
    {
        return [
            'student.profile.view',
            'student.schedule.view',
            'student.attendance.view',
            'student.bill.view',
            'marketplace.order.view',
            'marketplace.order.create',
            'coach.schedule.view',
            'coach.attendance.record',
            'coach.assessment.record',
            'staff.student.view',
            'staff.student.manage',
            'finance.bill.view',
            'finance.bill.manage',
        ];
    }

    /**
     * @return list<string>
     */
    public static function permissionsForRole(string $role): array
    {
        $all = self::permissions();

        return match ($role) {
            'admin' => $all,
            'admin_staff' => [
                'staff.student.view',
                'staff.student.manage',
                'coach.schedule.view',
                'coach.attendance.record',
            ],
            'admin_finance' => [
                'finance.bill.view',
                'finance.bill.manage',
                'staff.student.view',
            ],
            'admin_operations' => [
                'staff.student.view',
                'staff.student.manage',
                'coach.schedule.view',
                'coach.attendance.record',
                'coach.assessment.record',
            ],
            'admin_health' => [
                'staff.student.view',
            ],
            'admin_tournament' => [
                'staff.student.view',
                'coach.schedule.view',
            ],
            'pelatih' => [
                'coach.schedule.view',
                'coach.attendance.record',
                'coach.assessment.record',
                'student.schedule.view',
                'student.attendance.view',
                'marketplace.order.view',
                'marketplace.order.create',
            ],
            'siswa' => [
                'student.profile.view',
                'student.schedule.view',
                'student.attendance.view',
                'student.bill.view',
                'marketplace.order.view',
                'marketplace.order.create',
            ],
            default => [],
        };
    }

    public static function canAccessApi(string $role): bool
    {
        return $role !== 'admin'
            && $role !== 'orang_tua'
            && in_array($role, self::roles(), true);
    }
}
