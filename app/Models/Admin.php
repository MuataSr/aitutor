<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Admin Model
 *
 * Refactored from ATutor's 'admins' table
 * System administrators with privilege bitmask
 *
 * @property string $login
 * @property string $password
 * @property string $real_name
 * @property string $email
 * @property string $language
 * @property int $privileges
 */
class Admin extends Model
{
    protected $primaryKey = 'login';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'login',
        'password',
        'real_name',
        'email',
        'language',
        'privileges',
        'last_login',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'privileges' => 'integer',
        'last_login' => 'datetime',
    ];

    // Privilege constants (mirrors ATutor)
    public const PRIV_ADMIN = 1;
    public const PRIV_NONE = 0;

    // ==================== METHODS ====================

    /**
     * Check if admin has a specific privilege.
     */
    public function hasPrivilege(int $privilege): bool
    {
        return ($this->privileges & $privilege) === $privilege;
    }

    /**
     * Check if this is a super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasPrivilege(self::PRIV_ADMIN);
    }

    /**
     * Get all privilege flags as array.
     */
    public function getPrivilegeFlags(): array
    {
        $flags = [];
        if ($this->isSuperAdmin()) {
            $flags[] = 'admin';
        }
        return $flags;
    }
}
