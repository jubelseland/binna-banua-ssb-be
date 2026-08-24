<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Database\Seeder;

class SsbNotificationSeeder extends Seeder
{
    public function run(): void
    {
        $notifications = [
            [
                'title' => 'Jadwal latihan baru',
                'body' => 'Jadwal latihan kelompok U-12 telah diperbarui.',
                'icon' => 'heroicon-o-calendar-days',
            ],
            [
                'title' => 'Absensi perlu diperiksa',
                'body' => 'Absensi sesi latihan sore ini belum dilengkapi pelatih.',
                'icon' => 'heroicon-o-clipboard-document-check',
            ],
            [
                'title' => 'Perkembangan siswa menunggu',
                'body' => 'Penilaian skill siswa untuk periode ini siap ditinjau.',
                'icon' => 'heroicon-o-chart-bar',
            ],
            [
                'title' => 'Pembinaan disiplin diperbarui',
                'body' => 'Catatan tindak lanjut pembinaan telah diperbarui oleh pelatih terkait.',
                'icon' => 'heroicon-o-shield-exclamation',
            ],
            [
                'title' => 'Turnamen mendatang',
                'body' => 'Pastikan daftar siswa untuk event turnamen sudah lengkap.',
                'icon' => 'heroicon-o-trophy',
            ],
            [
                'title' => 'Data siswa perlu dilengkapi',
                'body' => 'Beberapa data kontak orang tua belum lengkap.',
                'icon' => 'heroicon-o-user-circle',
            ],
        ];

        User::query()
            ->where('role', UserRole::Admin)
            ->whereNotNull('tenant_id')
            ->each(function (User $user) use ($notifications): void {
                foreach ($notifications as $notification) {
                    Notification::make()
                        ->title($notification['title'])
                        ->body($notification['body'])
                        ->icon($notification['icon'])
                        ->persistent()
                        ->sendToDatabase($user);
                }
            });
    }
}
