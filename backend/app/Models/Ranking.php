<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ranking extends Model
{
    use HasFactory;

    protected $fillable = [
        'keyword_id',
        'rank',
        'page',
        'url',
        'search_date',
    ];

    protected $casts = [
        'rank' => 'integer',
        'page' => 'integer',
        'search_date' => 'datetime',
    ];

    // Relationships
    public function keyword()
    {
        return $this->belongsTo(Keyword::class);
    }

    // Helper methods
    public function getRankDisplayAttribute()
    {
        if ($this->rank === 0) {
            return 'Bulunamadı';
        }
        
        return $this->rank;
    }

    public function getPageDisplayAttribute()
    {
        return "Sayfa {$this->page}";
    }
}

