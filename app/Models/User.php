<?php

namespace App\Models;

use App\Support\EmailNormalizer;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;
use LogicException;
use Spatie\LaravelPasskeys\Models\Concerns\HasPasskeys;
use Spatie\LaravelPasskeys\Models\Concerns\InteractsWithPasskeys;

class User extends Authenticatable implements FilamentUser, HasName, HasPasskeys, HasTenants
{
    use HasApiTokens;
    use HasFactory;
    use HasUuids;
    use InteractsWithPasskeys;
    use Notifiable;

    protected $fillable = ['tenant_id', 'username', 'email', 'password', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['last_login_at' => 'datetime', 'is_active' => 'boolean', 'password' => 'hashed'];

    public function getPassKeyName(): string
    {
        return $this->email ?? $this->username ?? (string) $this->id;
    }

    public function getPassKeyId(): string
    {
        return (string) $this->id;
    }

    public function getPassKeyDisplayName(): string
    {
        return $this->getFilamentName();
    }

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            $actor = auth()->user();
            $actor = $actor instanceof User ? $actor : null;

            if (! $user->canBeDeletedBy($actor)) {
                throw new LogicException($user->deletionRestrictionMessage($actor));
            }

            $user->notifications()->delete();
        });
    }

    public function setEmailAttribute(mixed $value): void
    {
        $this->attributes['email'] = EmailNormalizer::normalize($value);
    }

    /** @var list<string>|null */
    protected ?array $permissionNamesCache = null;

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function coachProfile(): HasOneThrough
    {
        return $this->hasOneThrough(CoachProfile::class, Employee::class, 'user_id', 'employee_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->using(UserRole::class)
            ->whereExists(fn (QueryBuilder $query): QueryBuilder => $query
                ->selectRaw('1')
                ->from('users')
                ->whereColumn('users.id', 'user_roles.user_id')
                ->whereColumn('users.tenant_id', 'roles.tenant_id'))
            ->withTimestamps('created_at', false);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function delete(): ?bool
    {
        return $this->getConnection()->transaction(
            fn (): ?bool => parent::delete(),
        );
    }

    public function userPushTokens(): HasMany
    {
        return $this->hasMany(UserPushToken::class);
    }

    public function deleteIfNoProfilesRemain(): bool
    {
        if ($this->student()->exists() || $this->employee()->exists()) {
            return false;
        }

        $this->notifications()->delete();

        return (bool) $this->delete();
    }

    public function marketplaceFavorites(): HasMany
    {
        return $this->hasMany(MarketplaceFavorite::class);
    }

    public function marketplaceCarts(): HasMany
    {
        return $this->hasMany(MarketplaceCart::class);
    }

    public function roleNames(): array
    {
        return $this->relationLoaded('roles')
            ? $this->loadedRoles()->pluck('code')->all()
            : $this->roles()->pluck('code')->all();
    }

    public function hasRole(string $role): bool
    {
        return $this->relationLoaded('roles')
            ? $this->loadedRoles()->pluck('code')->contains($role)
            : $this->roles()->where('roles.code', $role)->exists();
    }

    public function hasAnyRole(string ...$roles): bool
    {
        return $this->relationLoaded('roles')
            ? $this->loadedRoles()->pluck('code')->intersect($roles)->isNotEmpty()
            : $this->roles()->whereIn('roles.code', $roles)->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function superAdminCount(): int
    {
        if (blank($this->tenant_id)) {
            return 0;
        }

        return static::query()
            ->where('tenant_id', $this->tenant_id)
            ->whereExists(function (QueryBuilder $query): void {
                $query
                    ->selectRaw('1')
                    ->from('user_roles')
                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->whereColumn('user_roles.user_id', 'users.id')
                    ->where('roles.tenant_id', $this->tenant_id)
                    ->where('roles.code', 'admin');
            })
            ->count();
    }

    public function isLastSuperAdmin(): bool
    {
        return $this->isSuperAdmin() && $this->superAdminCount() <= 1;
    }

    public function canBeDeletedBy(?User $actor = null): bool
    {
        if ($actor instanceof User && (string) $actor->getKey() === (string) $this->getKey()) {
            return false;
        }

        return ! $this->isLastSuperAdmin();
    }

    public function deletionRestrictionMessage(?User $actor = null): string
    {
        if ($actor instanceof User && (string) $actor->getKey() === (string) $this->getKey()) {
            return 'Akun yang sedang login tidak dapat dihapus.';
        }

        if ($this->isLastSuperAdmin()) {
            return 'Super Admin terakhir tidak dapat dihapus. Tambahkan Super Admin lain terlebih dahulu.';
        }

        return 'Pengguna ini tidak dapat dihapus.';
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionNames(), true);
    }

    /** @return list<string> */
    public function permissionNames(): array
    {
        return $this->permissionNamesCache ??= $this->roles()
            ->with('permissions')
            ->get()
            ->flatMap(fn (Role $role): Collection => $role->permissions->pluck('code'))
            ->unique()
            ->values()
            ->all();
    }

    /** @return Collection<int, Role> */
    private function loadedRoles(): Collection
    {
        return $this->getRelation('roles');
    }

    public function forgetPermissionCache(): void
    {
        $this->permissionNamesCache = null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active || $this->tenant_id === null) {
            return false;
        }

        return $this->hasAnyRole('admin', 'pelatih')
            || $this->roles()->where('roles.is_system', false)->exists();
    }

    public function getTenants(Panel $panel): array
    {
        return $this->tenant ? [$this->tenant] : [];
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $this->tenant_id === $tenant->getKey() && $this->is_active;
    }

    public function getFilamentName(): string
    {
        return $this->student?->name
            ?? $this->employee?->full_name
            ?? $this->email
            ?? 'Pengguna';
    }
}
