<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'keyword_id',
        'type',
        'title',
        'message',
        'is_read',
        'email_sent',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'email_sent' => 'boolean',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function keyword()
    {
        return $this->belongsTo(Keyword::class);
    }

    // Helper methods
    public function markAsRead()
    {
        $this->is_read = true;
        $this->save();
    }

    public function markAsUnread()
    {
        $this->is_read = false;
        $this->save();
    }

    public function getTypeIconAttribute()
    {
        $icons = [
            'rank_improvement' => '📈',
            'rank_drop' => '📉',
            'new_keyword' => '🔑',
            'seo_analysis' => '📊',
            'system' => '⚙️',
            'warning' => '⚠️',
            'info' => 'ℹ️',
        ];

        return $icons[$this->type] ?? '📢';
    }

    public function getTypeColorAttribute()
    {
        $colors = [
            'rank_improvement' => 'green',
            'rank_drop' => 'red',
            'new_keyword' => 'blue',
            'seo_analysis' => 'purple',
            'system' => 'gray',
            'warning' => 'yellow',
            'info' => 'blue',
        ];

        return $colors[$this->type] ?? 'gray';
    }

    public function getFormattedDateAttribute()
    {
        return $this->created_at->format('d.m.Y H:i');
    }

    public function getTimeAgoAttribute()
    {
        return $this->created_at->diffForHumans();
    }
}

