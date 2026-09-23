<?php

use App\Filament\App\Resources\BillTypes\BillTypeResource;
use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

test('bill type default amount uses Indonesian rupiah formatting', function (): void {
    $defaultAmount = collect(BillTypeResource::formComponents())
        ->first(fn (object $component): bool => $component->getName() === 'default_amount');

    expect($defaultAmount)
        ->toBeInstanceOf(TextInput::class)
        ->and($defaultAmount->getPrefixLabel())->toBe('Rp')
        ->and($defaultAmount->getMask())->toBeInstanceOf(RawJs::class)
        ->and($defaultAmount->getStripCharacters())->toBe(['.'])
        ->and($defaultAmount->isNumeric())->toBeTrue()
        ->and($defaultAmount->getMinValue())->toBe(0);
});
