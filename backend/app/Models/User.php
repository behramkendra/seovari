<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'credits',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'credits' => 'integer',
    ];

    protected $dates = [
        'deleted_at',
    ];

    // Relationships
    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }

    // Helper methods
    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isReseller()
    {
        return $this->role === 'reseller';
    }

    public function isUser()
    {
        return $this->role === 'user';
    }

    public function hasCredits($amount = 1)
    {
        return $this->credits >= $amount;
    }

    public function deductCredits($amount = 1)
    {
        if ($this->hasCredits($amount)) {
            $this->credits -= $amount;
            $this->save();
            return true;
        }
        return false;
    }

    public function addCredits($amount)
    {
        $this->credits += $amount;
        $this->save();
    }
}

