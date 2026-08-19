<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

class SsbLogin extends FilamentLogin
{
    protected static string $layout = 'filament.auth.layout.login';

    protected bool $hasTopbar = false;

    /**
     * @var array<string, mixed>
     */
    protected array $extraBodyAttributes = [
        'class' => 'sky-login-page',
    ];

    public function getMaxWidth(): Width | string | null
    {
        return Width::Full;
    }

    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): string | Htmlable | null
    {
        return 'Selamat datang';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Masukkan email dan kata sandi untuk akses panel admin SSB.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getLayoutData(): array
    {
        return [
            ...parent::getLayoutData(),
            'productBrand' => true,
        ];
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()
            ->label('Masuk');
    }
}
