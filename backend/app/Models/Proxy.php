<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Proxy extends Model
{
    use HasFactory;

    protected $fillable = [
        'host',
        'port',
        'username',
        'password',
        'type',
        'country',
        'is_active',
        'success_rate',
        'last_used',
        'failure_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'success_rate' => 'decimal:2',
        'last_used' => 'datetime',
        'failure_count' => 'integer',
    ];

    // Helper methods
    public function getProxyUrl()
    {
        $url = $this->type . '://';
        
        if ($this->username && $this->password) {
            $url .= $this->username . ':' . $this->password . '@';
        }
        
        $url .= $this->host . ':' . $this->port;
        
        return $url;
    }

    public function markAsUsed($success = true)
    {
        $this->last_used = now();
        
        if ($success) {
            $this->failure_count = 0;
            $this->success_rate = min(100, $this->success_rate + 1);
        } else {
            $this->failure_count++;
            $this->success_rate = max(0, $this->success_rate - 1);
            
            // Deactivate proxy if too many failures
            if ($this->failure_count >= 5) {
                $this->is_active = false;
            }
        }
        
        $this->save();
    }

    public function isHealthy()
    {
        return $this->is_active && $this->success_rate >= 50;
    }

    public function getStatusAttribute()
    {
        if (!$this->is_active) {
            return 'inactive';
        }
        
        if ($this->success_rate >= 80) {
            return 'excellent';
        } elseif ($this->success_rate >= 60) {
            return 'good';
        } elseif ($this->success_rate >= 40) {
            return 'fair';
        } else {
            return 'poor';
        }
    }
}

