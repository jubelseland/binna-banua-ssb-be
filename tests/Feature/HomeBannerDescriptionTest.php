<?php

use App\Filament\App\Resources\HomeBanners\HomeBannerResource;
use App\Models\HomeBanner;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Queries\PwaHomeQuery;
use Filament\Forms\Components\RichEditor;
use Illuminate\Support\Facades\Storage;

test('banner description is stored and returned with an S3 image URL', function (): void {
    Storage::fake('s3');
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $path = 'home-banners/banner.webp';
    Storage::disk('s3')->put($path, 'image');

    HomeBanner::factory()->create([
        'tenant_id' => $tenant->id,
        'image_path' => $path,
        'description' => '<p>Informasi pendaftaran siswa baru.</p>',
    ]);

    $banner = app(PwaHomeQuery::class)->bannersFor($user)[0];

    expect($banner)
        ->toMatchArray([
            'image_path' => Storage::disk('s3')->url($path),
            'description' => '<p>Informasi pendaftaran siswa baru.</p>',
        ]);
});

test('banner dashboard form provides the installed rich text editor for description', function (): void {
    expect(collect(HomeBannerResource::formComponents())
        ->contains(fn (mixed $component): bool => $component instanceof RichEditor))
        ->toBeTrue();
});

test('banner detail API returns an active banner from the current tenant', function (): void {
    Storage::fake('s3');
    $tenant = Tenant::factory()->create();
    $studentRole = Role::factory()->create(['tenant_id' => $tenant->id, 'code' => 'siswa']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $studentRole->users()->attach($user->id);
    $path = 'home-banners/detail.webp';
    Storage::disk('s3')->put($path, 'image');
    $banner = HomeBanner::factory()->create([
        'tenant_id' => $tenant->id,
        'image_path' => $path,
        'description' => '<p>Detail banner.</p>',
    ]);

    $this->withToken($user->createToken('banner-detail')->plainTextToken)
        ->getJson('/api/v1/pwa/home/banners/' . $banner->id)
        ->assertOk()
        ->assertJsonPath('data.id', $banner->id)
        ->assertJsonPath('data.description', '<p>Detail banner.</p>')
        ->assertJsonPath('data.image_path', Storage::disk('s3')->url($path));
});
