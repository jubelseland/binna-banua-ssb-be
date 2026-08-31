<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Announcement> */
class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    public function definition(): array
    {
        return ['tenant_id' => Tenant::factory(), 'created_by' => User::factory(), 'title_indonesian' => 'Pengumuman Development', 'content_indonesian' => 'Konten pengumuman development.', 'title_english' => 'Development Announcement', 'content_english' => 'Development announcement content.', 'attachment_path' => null, 'status' => 'draft', 'published_at' => null, 'expires_at' => null];
    }
}
