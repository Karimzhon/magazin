<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    protected $fillable = [
        'login',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected $casts = [
        'password' => 'hashed',
        'role' => UserRole::class,
        'is_active' => 'boolean',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    /**
     * Новый пароль завершает все входы, открытые со старым.
     */
    public function changePassword(string $password): void
    {
        $this->password = $password;
        $this->setRememberToken(Str::random(60));
    }

    /**
     * Admin и admin — один и тот же логин.
     */
    protected function login(): Attribute
    {
        return Attribute::make(
            set: fn (string $login) => mb_strtolower($login),
        );
    }
}
