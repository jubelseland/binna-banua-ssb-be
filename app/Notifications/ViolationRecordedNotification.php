<?php

namespace App\Notifications;

use App\Models\Violation;
use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ViolationRecordedNotification extends Notification
{
    use Queueable;

    public function __construct(public Violation $violation) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $incidentDate = $this->violation->getAttribute('incident_date');

        return [
            'type' => 'pelanggaran',
            'title' => 'Catatan pelanggaran anak',
            'message' => 'Ada catatan pelanggaran terkait anak Anda. Silakan buka aplikasi untuk melihat detail pembinaan.',
            'violation_id' => (string) $this->violation->getKey(),
            'incident_date' => $incidentDate instanceof DateTimeInterface ? $incidentDate->format('Y-m-d') : (string) $incidentDate,
        ];
    }
}
