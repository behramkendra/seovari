<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'domain',
        'target_country',
        'target_language',
        'google_domain',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $dates = [
        'deleted_at',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function keywords()
    {
        return $this->hasMany(Keyword::class);
    }

    public function seoReports()
    {
        return $this->hasMany(SeoReport::class);
    }

    // Helper methods
    public function getGoogleDomainAttribute($value)
    {
        if (empty($value)) {
            $countryMap = [
                'tr' => 'google.com.tr',
                'de' => 'google.de',
                'uk' => 'google.co.uk',
                'fr' => 'google.fr',
                'es' => 'google.es',
                'it' => 'google.it',
                'nl' => 'google.nl',
                'pl' => 'google.pl',
                'ru' => 'google.ru',
                'br' => 'google.com.br',
                'ca' => 'google.ca',
                'au' => 'google.com.au',
                'in' => 'google.co.in',
                'jp' => 'google.co.jp',
                'ae' => 'google.ae',
            ];
            
            return $countryMap[$this->target_country] ?? 'google.com';
        }
        
        return $value;
    }

    public function getActiveKeywordsCount()
    {
        return $this->keywords()->where('is_active', true)->count();
    }

    public function getLatestSeoScore()
    {
        $latestReport = $this->seoReports()->latest()->first();
        return $latestReport ? $latestReport->seo_score : null;
    }
}

