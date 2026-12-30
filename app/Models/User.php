<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'staffAdmin', 'isActive' => true];

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'isActive'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['email_verified_at' => 'datetime', 'password' => 'hashed', 'isActive' => 'boolean'];

    public function isHeadAdmin()
    {
        return $this->role === 'headAdmin';
    }
}
