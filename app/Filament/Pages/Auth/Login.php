<?php

namespace App\Filament\Pages\Auth;

use Filament\Support\Enums\Width;

class Login extends \Filament\Auth\Pages\Login
{
    protected static string $layout = 'filament.auth.layout.login';

    protected bool $hasTopbar = false;

    /**
     * @var array<string, mixed>
     */
    protected array $extraBodyAttributes = [
        'class' => 'sky-login-page',
    ];

    public function mount(): void
    {
        parent::mount();

        $this->form->fill([
            'email' => 'admin@filamentphp.com',
            'password' => 'demo.Filament@2021!',
            'remember' => true,
        ]);
    }

    public function getMaxWidth(): Width | string | null
    {
        return Width::Full;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getLayoutData(): array
    {
        return [
            ...parent::getLayoutData(),
            'productBrand' => false,
        ];
    }
}
