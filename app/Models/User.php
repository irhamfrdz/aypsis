<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use Auditable, HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'password',
        'karyawan_id',
        'karyawan_tidak_tetap_id',
        'status',
        'registration_reason',
        'approved_by',
        'approved_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    /**
     * The relationship with the Karyawan model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function isSuperAdmin(): bool
    {
        return in_array(strtolower((string) $this->username), ['admin', 'kiky'], true);
    }

    public function canEditTypeGajiId(): bool
    {
        return in_array((string) $this->karyawan?->nik, Karyawan::nikAliases('1593'), true);
    }

    /**
     * The relationship with the KaryawanTidakTetap model.
     */
    public function karyawanTidakTetap()
    {
        return $this->belongsTo(\App\Models\KaryawanTidakTetap::class, 'karyawan_tidak_tetap_id');
    }

    /**
     * The relationship with the admin who approved this user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Check if user is approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if user is pending approval
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if user is rejected
     */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * The relationship with the Permission model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'user_permissions', 'user_id', 'permission_id');
    }

    /**
     * Check if the user has a specific permission.
     */
    public function hasPermissionTo(string $permissionName): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Check if the user's permissions collection contains the permission with the given name.
        return $this->permissions->contains('name', $permissionName);
    }

    /**
     * Check if the user has any permission whose name starts with the given prefix.
     * Useful when permissions are scoped by resource (e.g. "tagihan-kontainer-sewa.*").
     */
    public function hasPermissionLike(string $prefix): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->permissions->contains(function ($perm) use ($prefix) {
            return strpos($perm->name ?? '', $prefix) === 0;
        });
    }

    /**
     * Heuristic permission match: compare tokens of the requested ability and each permission
     * and return true when there's a sufficient overlap. This helps when ability names and
     * permission names use different prefixes but share core tokens (e.g. "master-pranota-tagihan-kontainer" vs "tagihan-kontainer-sewa.index").
     */
    public function hasPermissionMatch(string $ability): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $abilityTokens = array_filter(array_map('strtolower', preg_split('/[^a-z0-9]+/i', $ability)));
        if (empty($abilityTokens)) {
            return false;
        }

        foreach ($this->permissions as $perm) {
            $pname = strtolower($perm->name ?? '');
            if ($pname === '') {
                continue;
            }

            // exact or substring matches already covered elsewhere, but keep quick checks
            if ($pname === strtolower($ability) || strpos($pname, strtolower($ability)) !== false || strpos(strtolower($ability), $pname) !== false) {
                return true;
            }

            $permTokens = array_filter(array_map('strtolower', preg_split('/[^a-z0-9]+/i', $pname)));
            if (empty($permTokens)) {
                continue;
            }

            $intersect = array_intersect($abilityTokens, $permTokens);
            // require at least two token overlaps to reduce false positives
            if (count($intersect) >= 2) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the user is a driver (supir) based on karyawan divisi
     */
    public function isSupir(): bool
    {
        // Check if user has karyawan relationship
        if (! $this->karyawan) {
            return false;
        }

        // Check if karyawan's divisi is 'supir' (case insensitive)
        $divisi = strtoupper(trim($this->karyawan->divisi ?? ''));

        return $divisi === 'SUPIR' || $divisi === 'DRIVER';
    }

    /**
     * The relationship with the Role model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    /**
     * Check if the user has a specific role.
     */
    public function hasRole(string $roleName): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->roles->contains('name', $roleName);
    }

    /**
     * Check if the user can perform a specific action (alias for hasPermissionTo).
     * This method is used by the sidebar layout and other parts of the application.
     *
     * @param  string|array  $abilities
     * @param  array  $arguments
     */
    public function can($abilities, $arguments = []): bool
    {
        // Shared unrestricted authorization for admin and kiky.
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Handle string ability (most common case in this app)
        if (is_string($abilities)) {
            // First try exact match
            if ($this->hasPermissionTo($abilities)) {
                return true;
            }

            // If exact match fails, try flexible matching for compatibility
            return $this->hasFlexiblePermission($abilities);
        }

        // Handle array of abilities
        if (is_array($abilities)) {
            foreach ($abilities as $ability) {
                if (is_string($ability)) {
                    if ($this->hasPermissionTo($ability) || $this->hasFlexiblePermission($ability)) {
                        return true;
                    }
                }
            }

            return false;
        }

        // For other cases, fall back to parent implementation
        return parent::can($abilities, $arguments);
    }

    /**
     * Check permission with flexible matching to handle different naming conventions
     */
    private function hasFlexiblePermission(string $ability): bool
    {
        // Try various permission name patterns that might match the ability
        $patterns = [
            $ability,                           // exact match (already tried)
            str_replace('-', '.', $ability),    // dash to dot (master-coa-view -> master.coa.view)
            str_replace('.', '-', $ability),    // dot to dash (master.coa.view -> master-coa-view)
        ];

        // Check for common action mappings
        $actionMappings = [
            'view' => ['index', 'show', 'view'],
            'create' => ['create', 'store'],
            'update' => ['edit', 'update'],
            'delete' => ['destroy', 'delete'],
        ];

        // Extract module and action from ability
        if (preg_match('/^(.+)-([^-]+)$/', $ability, $matches)) {
            $module = $matches[1];
            $action = $matches[2];

            // Add mapped actions to patterns
            if (isset($actionMappings[$action])) {
                foreach ($actionMappings[$action] as $mappedAction) {
                    $patterns[] = $module.'-'.$mappedAction;
                    $patterns[] = $module.'.'.$mappedAction;
                }
            }
        }

        // Check each pattern against user permissions
        foreach ($patterns as $pattern) {
            if ($this->hasPermissionTo($pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the name attribute (accessor)
     * Use karyawan nama_lengkap if available, otherwise use username
     */
    public function getNameAttribute(): string
    {
        return $this->karyawan->nama_lengkap ?? $this->username;
    }
}
