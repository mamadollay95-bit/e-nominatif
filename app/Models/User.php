<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_PIC = 'pic';
    public const ROLE_APPROVER = 'approver';
    public const ROLE_UNIT_HEAD = 'unit_head';
    public const ROLE_ADMIN = 'admin';

    public const ROLE_LABELS = [
        self::ROLE_USER => 'User',
        self::ROLE_PIC => 'PIC CTXD',
        self::ROLE_APPROVER => 'Tim CTXD',
        self::ROLE_UNIT_HEAD => 'Unit Head',
        self::ROLE_ADMIN => 'Admin',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'submitter_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPic(): bool
    {
        return $this->role === self::ROLE_PIC;
    }

    public function isApprover(): bool
    {
        return $this->role === self::ROLE_APPROVER;
    }

    public function isUnitHead(): bool
    {
        return $this->role === self::ROLE_UNIT_HEAD;
    }

    public function canCreateOrEdit(): bool
    {
        return in_array($this->role, [self::ROLE_USER, self::ROLE_ADMIN], true);
    }

    public function canValidate(): bool
    {
        return in_array($this->role, [self::ROLE_PIC, self::ROLE_ADMIN], true);
    }

    public function canApproveOrReject(): bool
    {
        return in_array($this->role, [self::ROLE_PIC, self::ROLE_APPROVER, self::ROLE_ADMIN], true);
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst($this->role);
    }
}
