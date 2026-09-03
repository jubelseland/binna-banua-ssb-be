<?php

use App\Models\User;
use App\Support\UserAvatarStorage;

test('user avatar storage returns null when the path is empty', function (): void {
    expect(UserAvatarStorage::url(null))->toBeNull()
        ->and(UserAvatarStorage::url(''))->toBeNull();
});

test('user avatar storage keeps public http urls', function (): void {
    expect(UserAvatarStorage::url('https://cdn.example/avatars/coach.webp'))
        ->toBe('https://cdn.example/avatars/coach.webp');
});

test('the user model exposes the filament avatar url from avatar_path', function (): void {
    $user = new User(['avatar_path' => 'https://cdn.example/avatars/coach.webp']);

    expect($user->getFilamentAvatarUrl())->toBe('https://cdn.example/avatars/coach.webp');

    $userWithoutPhoto = new User(['avatar_path' => null]);

    expect($userWithoutPhoto->getFilamentAvatarUrl())->toBeNull();
});
