<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SeoReport extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'url',
        'seo_score',
        'meta_analysis',
        'heading_analysis',
        'content_analysis',
        'technical_analysis',
        'image_analysis',
        'url_analysis',
        'schema_analysis',
        'performance_analysis',
        'mobile_analysis',
    ];

    protected $casts = [
        'seo_score' => 'integer',
        'meta_analysis' => 'array',
        'heading_analysis' => 'array',
        'content_analysis' => 'array',
        'technical_analysis' => 'array',
        'image_analysis' => 'array',
        'url_analysis' => 'array',
        'schema_analysis' => 'array',
        'performance_analysis' => 'array',
        'mobile_analysis' => 'array',
    ];

    protected $dates = [
        'deleted_at',
    ];

    // Relationships
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    // Helper methods
    public function getSeoScoreColorAttribute()
    {
        if ($this->seo_score >= 80) {
            return 'green';
        } elseif ($this->seo_score >= 60) {
            return 'yellow';
        } else {
            return 'red';
        }
    }

    public function getSeoScoreTextAttribute()
    {
        if ($this->seo_score >= 80) {
            return 'Mükemmel';
        } elseif ($this->seo_score >= 60) {
            return 'İyi';
        } elseif ($this->seo_score >= 40) {
            return 'Orta';
        } else {
            return 'Zayıf';
        }
    }

    public function getTotalIssuesCount()
    {
        $total = 0;
        $analyses = [
            'meta_analysis',
            'heading_analysis',
            'content_analysis',
            'technical_analysis',
            'image_analysis',
            'url_analysis',
            'schema_analysis',
            'performance_analysis',
            'mobile_analysis',
        ];

        foreach ($analyses as $analysis) {
            if (isset($this->$analysis['issues'])) {
                $total += count($this->$analysis['issues']);
            }
        }

        return $total;
    }

    public function getRecommendationsCount()
    {
        $total = 0;
        $analyses = [
            'meta_analysis',
            'heading_analysis',
            'content_analysis',
            'technical_analysis',
            'image_analysis',
            'url_analysis',
            'schema_analysis',
            'performance_analysis',
            'mobile_analysis',
        ];

        foreach ($analyses as $analysis) {
            if (isset($this->$analysis['recommendations'])) {
                $total += count($this->$analysis['recommendations']);
            }
        }

        return $total;
    }
}

