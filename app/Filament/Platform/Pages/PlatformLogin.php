<?php

namespace App\Filament\Platform\Pages;

use App\Filament\Pages\Auth\SsbLogin;
use Illuminate\Contracts\Support\Htmlable;

class PlatformLogin extends SsbLogin
{
    protected static string $layout = 'filament.auth.layout.login';

    protected bool $hasTopbar = false;

    /** @var array<string, mixed> */
    protected array $extraBodyAttributes = [
        'class' => 'sky-login-page sky-login-platform-page',
    ];

    public function getHeading(): string | Htmlable | null
    {
        return 'Masuk ke Platform';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Kelola tenant dan operasional backend SSB dari satu dashboard.';
    }

    /** @return array<string, mixed> */
    protected function getLayoutData(): array
    {
        return [
            ...parent::getLayoutData(),
            'productBrand' => true,
            'loginBadge' => 'Pusat kendali SSB',
            'loginBannerTitle' => 'Semua operasional, dalam satu kendali.',
            'loginBannerText' => 'Pantau tenant, layanan, dan aktivitas backend Akademi SSB.',
            'loginFootnote' => 'Akses khusus pengelola platform',
        ];
    }
}
