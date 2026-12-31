<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements FilamentUser
{
    protected $fillable = ['name', 'email', 'password', 'is_admin', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['is_admin' => false, 'is_active' => true];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_admin' => 'boolean', 'is_active' => 'boolean'];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }
}
