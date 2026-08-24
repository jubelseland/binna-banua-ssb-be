<?php

namespace App\Notifications;

use App\Models\TournamentResult;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TournamentResultRecordedNotification extends Notification
{
    use Queueable;

    public function __construct(public TournamentResult $result) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $tournament = $this->result->tournament;

        return [
            'type' => 'turnamen',
            'title' => 'Hasil turnamen tersedia',
            'message' => 'Hasil pertandingan turnamen anak Anda sudah tersedia.',
            'tournament_id' => (string) $this->result->tournament_id,
            'tournament_name' => $tournament?->name,
            'result_id' => (string) $this->result->getKey(),
        ];
    }
}
