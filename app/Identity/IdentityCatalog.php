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
            'student.profile.update',
            'student.guardian.view',
            'student.guardian.update',
            'student.medical.view',
            'student.schedule.view',
            'student.attendance.view',
            'student.bill.view',
            'student.squad.view',
            'marketplace.order.view',
            'marketplace.order.create',
            'coach.schedule.view',
            'coach.attendance.record',
            'coach.assessment.record',
            'coach.squad.view',
            'staff.student.view',
            'staff.student.manage',
            'staff.employee.view',
            'staff.employee.manage',
            'staff.coach.view',
            'staff.coach.manage',
            'staff.squad.view',
            'staff.squad.manage',
            'staff.promotion.manage',
            'staff.registration.view',
            'staff.registration.review',
            'staff.registration.document.verify',
            'staff.registration.convert',
            'staff.schedule.view',
            'staff.schedule.manage',
            'staff.attendance.view',
            'staff.attendance.manage',
            'coach.profile.view',
            'coach.profile.update',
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
                'staff.employee.view',
                'staff.employee.manage',
                'staff.coach.view',
                'staff.coach.manage',
                'staff.squad.view',
                'staff.squad.manage',
                'staff.promotion.manage',
                'staff.registration.view',
                'staff.registration.review',
                'staff.registration.document.verify',
                'staff.registration.convert',
                'staff.schedule.view',
                'staff.schedule.manage',
                'staff.attendance.view',
                'staff.attendance.manage',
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
                'staff.employee.view',
                'staff.employee.manage',
                'staff.coach.view',
                'staff.coach.manage',
                'staff.squad.view',
                'staff.squad.manage',
                'staff.promotion.manage',
                'staff.registration.view',
                'staff.registration.review',
                'staff.registration.document.verify',
                'staff.registration.convert',
                'staff.schedule.view',
                'staff.schedule.manage',
                'staff.attendance.view',
                'staff.attendance.manage',
                'coach.schedule.view',
                'coach.attendance.record',
                'coach.assessment.record',
            ],
            'admin_health' => [
                'staff.student.view',
            ],
            'admin_tournament' => [
                'staff.student.view',
                'staff.squad.view',
                'coach.schedule.view',
            ],
            'pelatih' => [
                'coach.profile.view',
                'coach.profile.update',
                'coach.schedule.view',
                'coach.attendance.record',
                'coach.assessment.record',
                'coach.squad.view',
                'student.schedule.view',
                'student.attendance.view',
                'marketplace.order.view',
                'marketplace.order.create',
            ],
            'siswa' => [
                'student.profile.view',
                'student.profile.update',
                'student.guardian.view',
                'student.guardian.update',
                'student.schedule.view',
                'student.attendance.view',
                'student.bill.view',
                'student.squad.view',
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

    /**
     * @param  list<string>  $permissions
     * @return list<array{key:string, label:string, permission:string, path:string}>
     */
    public static function menuForPermissions(array $permissions): array
    {
        $menu = [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'permission' => '', 'path' => '/dashboard'],
            ['key' => 'student.profile', 'label' => 'Profil Saya', 'permission' => 'student.profile.view', 'path' => '/student/me'],
            ['key' => 'student.guardians', 'label' => 'Kontak Wali', 'permission' => 'student.guardian.view', 'path' => '/student/guardians'],
            ['key' => 'student.schedule', 'label' => 'Jadwal Latihan', 'permission' => 'student.schedule.view', 'path' => '/student/schedules'],
            ['key' => 'student.attendance', 'label' => 'Absensi Saya', 'permission' => 'student.attendance.view', 'path' => '/student/attendance'],
            ['key' => 'student.squads', 'label' => 'Squad Saya', 'permission' => 'student.squad.view', 'path' => '/student/squads'],
            ['key' => 'coach.profile', 'label' => 'Profil Pelatih', 'permission' => 'coach.profile.view', 'path' => '/coach/me'],
            ['key' => 'coach.schedule', 'label' => 'Jadwal Tim', 'permission' => 'coach.schedule.view', 'path' => '/coach/schedules'],
            ['key' => 'coach.attendance', 'label' => 'Absensi Pemain', 'permission' => 'coach.attendance.record', 'path' => '/coach/attendance'],
            ['key' => 'coach.assessments', 'label' => 'Penilaian Skill', 'permission' => 'coach.assessment.record', 'path' => '/coach/assessments'],
            ['key' => 'coach.squads', 'label' => 'Squad Binaan', 'permission' => 'coach.squad.view', 'path' => '/squads'],
            ['key' => 'staff.students', 'label' => 'Data Siswa', 'permission' => 'staff.student.view', 'path' => '/admin/students'],
            ['key' => 'staff.employees', 'label' => 'Data Employee', 'permission' => 'staff.employee.view', 'path' => '/admin/employees'],
            ['key' => 'staff.coaches', 'label' => 'Profil Pelatih', 'permission' => 'staff.coach.view', 'path' => '/admin/coach-profiles'],
            ['key' => 'staff.squads', 'label' => 'Squad', 'permission' => 'staff.squad.view', 'path' => '/squads'],
            ['key' => 'staff.promotions', 'label' => 'Promosi Pemain', 'permission' => 'staff.promotion.manage', 'path' => '/admin/promotions'],
            ['key' => 'staff.schedules', 'label' => 'Jadwal Latihan', 'permission' => 'staff.schedule.view', 'path' => '/staff/schedules'],
            ['key' => 'staff.attendance', 'label' => 'Absensi Pemain', 'permission' => 'staff.attendance.view', 'path' => '/admin/attendance'],
            ['key' => 'finance.bills', 'label' => 'Tagihan', 'permission' => 'finance.bill.view', 'path' => '/finance/bills'],
            ['key' => 'marketplace.orders', 'label' => 'Pesanan', 'permission' => 'marketplace.order.view', 'path' => '/marketplace/orders'],
        ];

        return array_values(array_filter(
            $menu,
            fn (array $item): bool => $item['permission'] === '' || in_array($item['permission'], $permissions, true),
        ));
    }
}
