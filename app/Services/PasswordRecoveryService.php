<?php

namespace App\Services;

use App\Enums\OneTimeCodePurpose;
use App\Exceptions\OneTimeCodeThrottledException;
use App\Models\User;
use App\Notifications\OneTimeCodeNotification;
use App\Support\EmailNormalizer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Resets a forgotten password with a code emailed to the account address.
 *
 * Used by both the PWA API and the dashboard login page; every SSB account that shares
 * the proven email gets the new password.
 */
class PasswordRecoveryService
{
    public function __construct(
        private readonly OneTimeCodeService $codes,
    ) {}

    /**
     * A code is recorded whether or not the email belongs to an account, so the response
     * and the resend limits never reveal which addresses are registered.
     *
     * @throws OneTimeCodeThrottledException
     */
    public function sendCode(string $email): void
    {
        $email = EmailNormalizer::normalize($email) ?? '';
        $code = $this->codes->issue(OneTimeCodePurpose::PasswordReset, $email);

        if ($this->accounts($email)->isEmpty()) {
            return;
        }

        Notification::route('mail', $email)
            ->notify(new OneTimeCodeNotification(OneTimeCodePurpose::PasswordReset, $code));
    }

    /**
     * Returns false when no account matches or the code is wrong, expired, or already used.
     */
    public function reset(string $email, string $code, string $password): bool
    {
        $email = EmailNormalizer::normalize($email) ?? '';
        $accounts = $this->accounts($email);

        if ($accounts->isEmpty() || ! $this->codes->consume(OneTimeCodePurpose::PasswordReset, $email, $code)) {
            return false;
        }

        DB::transaction(function () use ($accounts, $password): void {
            foreach ($accounts as $account) {
                $account->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $account->tokens()->delete();
            }
        });

        $accounts->each(fn (User $account) => event(new PasswordReset($account)));

        return true;
    }

    /**
     * @return Collection<int, User>
     */
    private function accounts(string $email): Collection
    {
        if ($email === '') {
            return new Collection;
        }

        return User::query()->where('email', $email)->get();
    }
}
