<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\RolePermissionCacheService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use NotificationChannels\WebPush\HasPushSubscriptions;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPushSubscriptions, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'avatar',
        'password',
        'role_id',
        'is_active',
        'is_all_locations',
    ];

    protected $with = ['role'];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function distributionPoints()
    {
        return $this->belongsToMany(DistributionPoint::class);
    }

    public function technicianAssignments()
    {
        return $this->hasMany(TechnicianAssignment::class, 'user_id');
    }

    public function technicianAssignmentItems()
    {
        return $this->hasManyThrough(
            TechnicianAssignmentItem::class,
            TechnicianAssignment::class,
            'user_id',
            'technician_assignment_id'
        );
    }

    public function isAdmin()
    {
        return $this->role && $this->role->name === 'Admin';
    }

    public function hasRole($roleName)
    {
        return $this->role && $this->role->name === $roleName;
    }

    private ?array $cachedSlugs = null;

    public function hasPermission($permissionSlug)
    {
        /*
        if ($this->isAdmin()) {
            return true;
        }
        */

        if (! $this->role_id) {
            return false;
        }

        if ($this->cachedSlugs === null) {
            $this->cachedSlugs = RolePermissionCacheService::getSlugs($this->role_id);
        }

        return in_array($permissionSlug, $this->cachedSlugs);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_all_locations' => 'boolean',
        ];
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class);
    }
}
