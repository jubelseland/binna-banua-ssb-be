<?php

use App\Jobs\AutoCompleteOpenedTrainingSessions;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Laravel\Sanctum\PersonalAccessToken;

Schedule::command('training-sessions:generate --days=14')->dailyAt('00:05')->withoutOverlapping();
Schedule::call(static function (): void {
    $expiration = config('sanctum.expiration');
    $tokenTable = (new PersonalAccessToken)->getTable();

    PersonalAccessToken::query()
        ->where(function (Builder $query) use ($expiration, $tokenTable): void {
            $query->where('expires_at', '<', now()->subHours(24));

            if (is_numeric($expiration) && (int) $expiration > 0) {
                $query->orWhere(function (Builder $query) use ($expiration, $tokenTable): void {
                    $query
                        ->whereNull('expires_at')
                        ->where('created_at', '<', now()->subMinutes((int) $expiration + 1440))
                        ->where('tokenable_type', User::class)
                        ->whereNotExists(function (QueryBuilder $subQuery) use ($tokenTable): void {
                            $subQuery
                                ->selectRaw('1')
                                ->from('employees')
                                ->whereColumn('employees.user_id', $tokenTable . '.tokenable_id');
                        });
                });
            }
        })
        ->delete();
})->dailyAt('01:00')->name('sanctum-prune-expired-preserving-employees')->withoutOverlapping();
Schedule::command('squads:promote-automatically')->yearlyOn(1, 1, '00:30')->withoutOverlapping();
Schedule::job(new AutoCompleteOpenedTrainingSessions)->everyMinute()->withoutOverlapping();

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
