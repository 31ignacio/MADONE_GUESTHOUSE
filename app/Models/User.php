<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public function role() { return $this->belongsTo(Role::class); }

    public function hasPermission(string $name): bool
    {
        if (!$this->is_active || !$this->role) return false;
        static $cache = [];
        $key = $this->role_id;
        $cache[$key] ??= $this->role->permissions()->pluck('name')->all();
        return in_array($name, $cache[$key], true);
    }

    public function isAdmin(): bool { return $this->role?->name === 'admin'; }
}
