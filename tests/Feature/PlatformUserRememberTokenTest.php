<?php

use App\Models\PlatformUser;

it('stores a remember token for platform users who choose remember me', function (): void {
    $platformUser = PlatformUser::factory()->create();

    auth('platform')->login($platformUser, true);

    expect($platformUser->fresh()->getRememberToken())->toBeString()->not->toBeEmpty();
});
