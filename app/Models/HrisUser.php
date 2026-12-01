<?php

namespace App\Models;

use App\Enums\Module\ModuleAction;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Services\PermissionService;
use Database\Factories\HrisUserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

// use Illuminate\Database\Eloquent\Model;

class HrisUser extends Authenticatable
{
    /** @use HasFactory<HrisUserFactory> */
    use HasApiTokens, HasFactory, LogsActivity, Notifiable;

    protected $table = 'tblHrisUser';

    protected $fillable = [
        'control_no',
        'firstname',
        'lastname',
        'username',
        'password',
        'status',
        'role',
        'profile_pic',
        // 'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'immutable_datetime',
            'password' => 'hashed',
            'role' => UserType::class,
            'status' => UserStatus::class,
            // 'must_change_password' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'control_no',
                'firstname',
                'lastname',
                'username',
                'role',
                'profile_pic',
                // 'must_change_password',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('User Management')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName() ?? 'System';

                return match ($eventName) {
                    'created' => "User '{$actor}' created an account for '{$this->getFullName()}'.",
                    'updated' => "User '{$actor}' updated account of '{$this->getFullName()}'.",
                    'deleted' => "User '{$actor}' deleted account of '{$this->getFullName()}'.",
                    default => "User '{$actor}' performed {$eventName} on account of '{$this->getFullName()}'.",
                };
            });
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserType::SuperAdmin;
    }

    public function hasRole(UserType ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function getFullName(): string
    {
        return trim("{$this->firstname} {$this->lastname}");
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(HrisUserAccess::class, 'user_id', 'id');
    }

    public function notifications(): MorphMany
    {
        return $this->morphMany(HrisNotification::class, 'notifiable')->latest();
    }

    /**
     * Determine whether the user has permission to perform an action on a module.
     */
    public function canDo(string $mkey, ModuleAction|string $action): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return app(PermissionService::class)->can($this, $mkey, $action);
    }

    // SCOPES FOR DATA FILTERING
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $query;
        }

        $terms = array_filter(
            array_map(
                fn($term) => trim($term, ",. \t\n\r\0\x0B"),
                preg_split('/[\s,]+/', $search) ?: []
            )
        );

        return $query->where(function (Builder $builder) use ($terms) {
            foreach ($terms as $term) {
                $builder->where(function (Builder $t) use ($term) {
                    $t->where('username', 'like', "{$term}%")
                        ->orWhere('firstname', 'like', "{$term}%")
                        ->orWhere('lastname', 'like', "{$term}%")
                        ->orWhere('user_position', 'like', "{$term}%");
                });
            }
        });
    }

    public function scopeUsername(Builder $query, ?string $username): Builder
    {
        $username = trim((string) $username);

        if ($username === '') {
            return $query;
        }

        return $query->where('username', 'like', "{$username}%");
    }

    public function scopeFirstname(Builder $query, ?string $firstname): Builder
    {
        $firstname = trim((string) $firstname);

        if ($firstname === '') {
            return $query;
        }

        return $query->where('firstname', 'like', "{$firstname}%");
    }

    public function scopeLastname(Builder $query, ?string $lastname): Builder
    {
        $lastname = trim((string) $lastname);

        if ($lastname === '') {
            return $query;
        }

        return $query->where('lastname', 'like', "{$lastname}%");
    }

    public function scopeRole(Builder $query, mixed $role): Builder
    {
        if (blank($role)) {
            return $query;
        }

        $value = $role instanceof UserType ? $role->value : (string) $role;

        return $query->where('role', $value);
    }

    public function scopeStatus(Builder $query, mixed $status): Builder
    {
        if (blank($status)) {
            return $query;
        }

        $value = $status instanceof UserStatus ? $status->value : (string) $status;

        return $query->where('status', $value);
    }

    /**
     * @param  array{search?: ?string, username?: ?string, firstname?: ?string, lastname?: ?string, role?: mixed, status?: mixed}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, fn(Builder $q, $search) => $q->search($search))
            ->when($filters['username'] ?? null, fn(Builder $q, $username) => $q->username($username))
            ->when($filters['firstname'] ?? null, fn(Builder $q, $firstname) => $q->firstname($firstname))
            ->when($filters['lastname'] ?? null, fn(Builder $q, $lastname) => $q->lastname($lastname))
            ->when($filters['role'] ?? null, fn(Builder $q, $role) => $q->role($role))
            ->when($filters['status'] ?? null, fn(Builder $q, $status) => $q->status($status));
    }

    public function activeEmployee(): HasOne
    {
        return $this->hasOne(ActiveEmployee::class, 'ControlNo', 'control_no');
    }
}
