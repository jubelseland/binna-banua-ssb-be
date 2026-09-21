<?php

namespace App\Actions\Passkeys;

use App\Support\PasskeyCeremonyStore;
use Illuminate\Support\Str;
use Spatie\LaravelPasskeys\Support\Serializer;
use Webauthn\PublicKeyCredentialRequestOptions;

final class GeneratePasskeyAuthenticationOptionsAction
{
    public function __construct(
        ?PasskeyCeremonyStore $ceremonies = null,
    ) {
        $this->ceremonies = $ceremonies ?? new PasskeyCeremonyStore;
    }

    private PasskeyCeremonyStore $ceremonies;

    public function execute(): string
    {
        $options = new PublicKeyCredentialRequestOptions(
            challenge: Str::random(),
            rpId: config('passkeys.relying_party.id'),
            allowCredentials: [],
            userVerification: PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
        );
        $optionsJson = Serializer::make()->toJson($options);

        $this->ceremonies->putAuthenticationOptions($optionsJson);

        return $optionsJson;
    }
}
