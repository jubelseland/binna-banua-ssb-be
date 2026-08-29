<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Identity\IdentityCatalog;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasDefaultTenant;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, HasDefaultTenant, HasTenants, MustVerifyEmail
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasUuids;
    use Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'role' => UserRole::class,
        'last_login_at' => 'datetime',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($panel->getId() === 'ssb') {
            return $this->tenant_id !== null
                && ($this->hasRole(UserRole::Admin->value)
                    || collect($this->roleNames())
                        ->contains(fn (string $role): bool => str_starts_with($role, 'admin_')));
        }

        return true;
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $tenant instanceof Tenant
            && $this->tenant_id !== null
            && $this->tenant_id === $tenant->getKey();
    }

    public function getDefaultTenant(Panel $panel): ?Model
    {
        return $this->tenant;
    }

    /** @return Collection<int, Tenant> */
    public function getTenants(Panel $panel): Collection
    {
        $this->loadMissing('tenant');

        if ($this->tenant === null) {
            return new Collection;
        }

        return new Collection([$this->tenant]);
    }

    /** @return BelongsToMany<Team, $this> */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasOne<Student, $this> */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /** @return HasOne<Employee, $this> */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /** @return HasOneThrough<CoachProfile, Employee, $this> */
    public function coachProfile(): HasOneThrough
    {
        return $this->hasOneThrough(
            CoachProfile::class,
            Employee::class,
            'user_id',
            'employee_id',
            'id',
            'id',
        );
    }

    /** @return HasOne<Coach, $this> */
    public function coach(): HasOne
    {
        return $this->hasOne(Coach::class);
    }

    /** @return HasMany<ParentStudent, $this> */
    public function parentStudentLinks(): HasMany
    {
        return $this->hasMany(ParentStudent::class, 'user_id');
    }

    /** @return HasMany<StudentActivationToken, $this> */
    public function studentActivationTokens(): HasMany
    {
        return $this->hasMany(StudentActivationToken::class);
    }

    /** @return BelongsToMany<Student, $this> */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_student', 'user_id', 'student_id')
            ->withPivot(['relation', 'is_primary_contact'])
            ->withTimestamps();
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withTimestamps();
    }

    /**
     * @return list<string>
     */
    public function roleNames(): array
    {
        $this->loadMissing('roles');

        $names = $this->roles
            ->pluck('name')
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($names !== []) {
            /** @var list<string> $names */
            return $names;
        }

        if ($this->role === null) {
            return [];
        }

        return [$this->role->value];
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        $this->loadMissing('roles.permissions');

        $names = $this->roles
            ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        /** @var list<string> $names */
        return $names;
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roleNames(), true);
    }

    public function hasAnyRole(string ...$roles): bool
    {
        return array_intersect($this->roleNames(), $roles) !== [];
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionNames(), true);
    }

    public function canAccessApi(): bool
    {
        foreach ($this->roleNames() as $role) {
            if (IdentityCatalog::canAccessApi($role)) {
                return true;
            }
        }

        return false;
    }
}
