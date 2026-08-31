<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

class SsbLogin extends FilamentLogin
{
    protected static string $layout = 'filament.auth.layout.login';

    protected bool $hasTopbar = false;

    /** @var array<string, mixed> */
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
        return 'Masukkan username atau email dan kata sandi untuk akses panel admin SSB.';
    }

    /** @return array<string, mixed> */
    protected function getLayoutData(): array
    {
        return [
            ...parent::getLayoutData(),
            'productBrand' => true,
        ];
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('login')
            ->label('Username atau email')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    /** @param array<string, mixed> $data */
    protected function getCredentialsFromFormData(array $data): array
    {
        $login = (string) $data['login'];

        return [
            filter_var($login, FILTER_VALIDATE_EMAIL) !== false ? 'email' : 'username' => $login,
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => 'Username, email, atau kata sandi salah.',
        ]);
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()
            ->label('Masuk');
    }
}
