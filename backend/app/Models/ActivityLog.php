<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'description',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Helper methods
    public static function log($userId, $action, $description, $metadata = [])
    {
        return self::create([
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'metadata' => $metadata,
        ]);
    }

    public function getActionIconAttribute()
    {
        $icons = [
            'login' => '🔐',
            'logout' => '🚪',
            'register' => '👤',
            'create_project' => '📁',
            'update_project' => '✏️',
            'delete_project' => '🗑️',
            'add_keyword' => '🔑',
            'update_keyword' => '✏️',
            'delete_keyword' => '🗑️',
            'analyze_seo' => '📊',
            'export_report' => '📄',
            'check_rank' => '🔍',
        ];

        return $icons[$this->action] ?? '📝';
    }

    public function getFormattedDateAttribute()
    {
        return $this->created_at->format('d.m.Y H:i');
    }
}

