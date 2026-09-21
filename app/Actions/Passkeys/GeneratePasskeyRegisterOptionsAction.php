<?php

namespace App\Actions\Passkeys;

use App\Support\PasskeyCeremonyStore;
use Spatie\LaravelPasskeys\Actions\GeneratePasskeyRegisterOptionsAction as BaseAction;
use Spatie\LaravelPasskeys\Models\Concerns\HasPasskeys;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\PublicKeyCredentialCreationOptions;

final class GeneratePasskeyRegisterOptionsAction extends BaseAction
{
    public function __construct(
        ?PasskeyCeremonyStore $ceremonies = null,
    ) {
        $this->ceremonies = $ceremonies ?? new PasskeyCeremonyStore;
    }

    private PasskeyCeremonyStore $ceremonies;

    public function execute(HasPasskeys $authenticatable, bool $asJson = true): string | PublicKeyCredentialCreationOptions
    {
        $options = parent::execute($authenticatable, $asJson);

        if (! $asJson || ! is_string($options)) {
            return $options;
        }

        $this->ceremonies->putRegistrationOptions($authenticatable->getPassKeyId(), $options);

        return $options;
    }

    public function authenticatorSelection(): AuthenticatorSelectionCriteria
    {
        return new AuthenticatorSelectionCriteria(
            AuthenticatorSelectionCriteria::AUTHENTICATOR_ATTACHMENT_PLATFORM,
            AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_PREFERRED,
        );
    }
}
