<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'mobile',
        'password',
        'role',
        'exhibitor_id',
        'is_active',
        'must_change_password',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // There must always be at least one active super admin.
        static::saving(function (User $user) {
            if ($user->exists && $user->getOriginal('role') === UserRole::SuperAdmin
                && $user->getOriginal('is_active')
                && (! $user->is_active || $user->role !== UserRole::SuperAdmin)) {
                static::guardLastSuperAdmin($user);
            }
        });

        static::deleting(function (User $user) {
            if ($user->getOriginal('role') === UserRole::SuperAdmin && $user->getOriginal('is_active')) {
                static::guardLastSuperAdmin($user);
            }
        });
    }

    private static function guardLastSuperAdmin(User $user): void
    {
        $others = static::query()->superAdmins()->where('is_active', true)->whereKeyNot($user->getKey())->count();

        if ($others === 0) {
            throw ValidationException::withMessages([
                'user' => 'There must always be at least one active super admin.',
            ]);
        }
    }

    protected function username(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)));
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => blank($value) ? null : mb_strtolower(trim($value)));
    }

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isExhibitor(): bool
    {
        return $this->role === UserRole::Exhibitor;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return filled($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    /** Can this account log in / keep using its session right now? */
    public function canLogIn(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isExhibitor()) {
            // Always read fresh: an admin may have just deactivated or deleted the exhibitor.
            $exhibitor = $this->exhibitor()->first();

            return $exhibitor !== null && $exhibitor->is_active;
        }

        return $this->isSuperAdmin();
    }

    public function scopeSuperAdmins(Builder $query): void
    {
        $query->where('role', UserRole::SuperAdmin);
    }
}
