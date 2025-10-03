<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Keyword extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'keyword',
        'search_volume',
        'difficulty',
        'current_rank',
        'best_rank',
        'worst_rank',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'search_volume' => 'integer',
        'difficulty' => 'integer',
        'current_rank' => 'integer',
        'best_rank' => 'integer',
        'worst_rank' => 'integer',
    ];

    protected $dates = [
        'deleted_at',
    ];

    // Relationships
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function rankings()
    {
        return $this->hasMany(Ranking::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }

    // Helper methods
    public function getLatestRanking()
    {
        return $this->rankings()->latest('search_date')->first();
    }

    public function updateRank($newRank, $url = null, $page = 1)
    {
        $oldRank = $this->current_rank;
        
        // Update current rank
        $this->current_rank = $newRank;
        
        // Update best rank
        if ($newRank > 0 && ($this->best_rank === null || $newRank < $this->best_rank)) {
            $this->best_rank = $newRank;
        }
        
        // Update worst rank
        if ($newRank > 0 && ($this->worst_rank === null || $newRank > $this->worst_rank)) {
            $this->worst_rank = $newRank;
        }
        
        $this->save();
        
        // Create ranking record
        $this->rankings()->create([
            'rank' => $newRank,
            'page' => $page,
            'url' => $url,
            'search_date' => now(),
        ]);
        
        // Check for rank changes and create alerts
        if ($oldRank && $oldRank !== $newRank) {
            $this->createRankChangeAlert($oldRank, $newRank);
        }
    }

    private function createRankChangeAlert($oldRank, $newRank)
    {
        $change = $oldRank - $newRank; // Positive means improvement
        $threshold = 5; // Alert threshold
        
        if (abs($change) >= $threshold) {
            $type = $change > 0 ? 'rank_improvement' : 'rank_drop';
            $title = $change > 0 ? 'Rank İyileşmesi' : 'Rank Düşüşü';
            $message = sprintf(
                'Anahtar kelime "%s" %d pozisyondan %d pozisyona %s',
                $this->keyword,
                $oldRank,
                $newRank,
                $change > 0 ? 'yükseldi' : 'düştü'
            );
            
            $this->alerts()->create([
                'user_id' => $this->project->user_id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'is_read' => false,
                'email_sent' => false,
            ]);
        }
    }
}

