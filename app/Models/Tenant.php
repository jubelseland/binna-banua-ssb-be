<?php

namespace App\Models;

use Database\Factories\TenantFactory;
use Filament\Models\Contracts\HasCurrentTenantLabel;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model implements HasCurrentTenantLabel, HasName
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_public' => false,
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Batch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /** @return HasMany<Coach, $this> */
    public function coaches(): HasMany
    {
        return $this->hasMany(Coach::class);
    }

    /** @return HasMany<Student, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /** @return HasMany<Employee, $this> */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /** @return HasMany<StudentGuardian, $this> */
    public function studentGuardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    /** @return HasMany<PlayerRegistration, $this> */
    public function playerRegistrations(): HasMany
    {
        return $this->hasMany(PlayerRegistration::class);
    }

    /** @return HasMany<RegistrationDocument, $this> */
    public function registrationDocuments(): HasMany
    {
        return $this->hasMany(RegistrationDocument::class);
    }

    /** @return HasOne<TenantSetting, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(TenantSetting::class);
    }

    /** @return HasMany<Role, $this> */
    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function getCurrentTenantLabel(): string
    {
        return 'SSB aktif';
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }
}
