<?php

namespace App\Actions\Announcement;

use App\Exceptions\ApiException;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateAnnouncement
{
    public function __construct(
        private readonly SaveAnnouncementTarget $targets,
    ) {}

    /** @param array<string, mixed> $data */
    public function __invoke(User $user, array $data): Announcement
    {
        if ($user->tenant_id === null || (! $user->hasRole('admin') && ! $user->hasPermission('announcement.create'))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin membuat announcement', 403);
        }

        return DB::transaction(function () use ($user, $data): Announcement {
            $announcement = Announcement::query()->create([
                'tenant_id' => $user->tenant_id,
                'created_by' => $user->id,
                'title_indonesian' => $data['title_indonesian'],
                'content_indonesian' => $data['content_indonesian'],
                'title_english' => $data['title_english'],
                'content_english' => $data['content_english'],
                'attachment_path' => $data['attachment_path'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
                'status' => 'draft',
            ]);

            foreach ($data['targets'] ?? [['target_type' => 'all', 'target_id' => null]] as $target) {
                ($this->targets)($user, $announcement, $target);
            }

            return $announcement->load('targets');
        });
    }
}
