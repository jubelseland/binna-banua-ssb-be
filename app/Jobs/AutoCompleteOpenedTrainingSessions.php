<?php

namespace App\Jobs;

use App\Models\TrainingSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AutoCompleteOpenedTrainingSessions implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(): void
    {
        $now = now();

        TrainingSession::query()
            ->with('tenant.settings')
            ->where('status', TrainingSession::STATUS_SCHEDULED)
            ->whereNotNull('attendance_opened_at')
            ->get()
            ->each(function (TrainingSession $session) use ($now): void {
                $timezone = $session->tenant?->settings?->timezone ?: config('app.timezone', 'UTC');
                $localNow = $now->copy()->setTimezone($timezone);
                $openedAt = $session->attendance_opened_at?->copy()->setTimezone($timezone);

                if ($openedAt === null || ! $localNow->isSameDay($openedAt) || $localNow->lt($localNow->copy()->setTime(18, 0))) {
                    return;
                }

                TrainingSession::query()
                    ->whereKey($session->id)
                    ->where('status', TrainingSession::STATUS_SCHEDULED)
                    ->whereNotNull('attendance_opened_at')
                    ->update(['status' => TrainingSession::STATUS_COMPLETED]);
            });
    }
}
