<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Keyword;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class KeywordController extends Controller
{
    public function index(Request $request, $projectId)
    {
        $user = $request->user();
        $project = $user->projects()->findOrFail($projectId);

        $keywords = $project->keywords()
            ->withCount('rankings')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $keywords
        ]);
    }

    public function store(Request $request, $projectId)
    {
        $validator = Validator::make($request->all(), [
            'keyword' => 'required|string|max:255',
            'search_volume' => 'nullable|integer|min:0',
            'difficulty' => 'nullable|integer|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        $project = $user->projects()->findOrFail($projectId);

        // Check keyword limit
        $maxKeywords = config('app.max_keywords_per_project', 100);
        if ($project->keywords()->count() >= $maxKeywords) {
            return response()->json([
                'success' => false,
                'message' => "Maksimum {$maxKeywords} anahtar kelime ekleyebilirsiniz"
            ], 400);
        }

        // Check if keyword already exists
        if ($project->keywords()->where('keyword', $request->keyword)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Bu anahtar kelime zaten mevcut'
            ], 400);
        }

        $keyword = Keyword::create([
            'project_id' => $project->id,
            'keyword' => $request->keyword,
            'search_volume' => $request->search_volume,
            'difficulty' => $request->difficulty,
            'is_active' => true,
        ]);

        // Log activity
        ActivityLog::log($user->id, 'add_keyword', "Anahtar kelime eklendi: {$keyword->keyword}");

        return response()->json([
            'success' => true,
            'message' => 'Anahtar kelime başarıyla eklendi',
            'data' => $keyword
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $keyword = Keyword::whereHas('project', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with(['project', 'rankings' => function($query) {
            $query->orderBy('search_date', 'desc')->limit(30);
        }])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $keyword
        ]);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'keyword' => 'sometimes|required|string|max:255',
            'search_volume' => 'nullable|integer|min:0',
            'difficulty' => 'nullable|integer|min:0|max:100',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        $keyword = Keyword::whereHas('project', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })->findOrFail($id);

        $keyword->update($request->only([
            'keyword', 'search_volume', 'difficulty', 'is_active'
        ]));

        // Log activity
        ActivityLog::log($user->id, 'update_keyword', "Anahtar kelime güncellendi: {$keyword->keyword}");

        return response()->json([
            'success' => true,
            'message' => 'Anahtar kelime başarıyla güncellendi',
            'data' => $keyword
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $keyword = Keyword::whereHas('project', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })->findOrFail($id);

        $keywordName = $keyword->keyword;
        $keyword->delete();

        // Log activity
        ActivityLog::log($user->id, 'delete_keyword', "Anahtar kelime silindi: {$keywordName}");

        return response()->json([
            'success' => true,
            'message' => 'Anahtar kelime başarıyla silindi'
        ]);
    }

    public function checkRank(Request $request, $id)
    {
        $user = $request->user();
        $keyword = Keyword::whereHas('project', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with('project')->findOrFail($id);

        // Check if user has credits
        if (!$user->hasCredits(1)) {
            return response()->json([
                'success' => false,
                'message' => 'Yeterli krediniz yok'
            ], 400);
        }

        // Deduct credits
        $user->deductCredits(1);

        // Here you would call the SERP crawler service
        // For now, we'll simulate a rank check
        $simulatedRank = rand(1, 100);
        $keyword->updateRank($simulatedRank, 'https://example.com/page', 1);

        // Log activity
        ActivityLog::log($user->id, 'check_rank', "Rank kontrolü yapıldı: {$keyword->keyword}");

        return response()->json([
            'success' => true,
            'message' => 'Rank kontrolü tamamlandı',
            'data' => [
                'keyword' => $keyword->keyword,
                'current_rank' => $keyword->current_rank,
                'previous_rank' => $keyword->rankings()->orderBy('search_date', 'desc')->skip(1)->first()?->rank,
                'credits_remaining' => $user->credits,
            ]
        ]);
    }

    public function bulkCheckRank(Request $request, $projectId)
    {
        $validator = Validator::make($request->all(), [
            'keyword_ids' => 'required|array',
            'keyword_ids.*' => 'exists:keywords,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        $project = $user->projects()->findOrFail($projectId);
        
        $keywordIds = $request->keyword_ids;
        $keywords = $project->keywords()->whereIn('id', $keywordIds)->get();
        
        $requiredCredits = count($keywords);
        
        if (!$user->hasCredits($requiredCredits)) {
            return response()->json([
                'success' => false,
                'message' => "Yeterli krediniz yok. Gerekli: {$requiredCredits}, Mevcut: {$user->credits}"
            ], 400);
        }

        $results = [];
        foreach ($keywords as $keyword) {
            $simulatedRank = rand(1, 100);
            $keyword->updateRank($simulatedRank, 'https://example.com/page', 1);
            $results[] = [
                'keyword' => $keyword->keyword,
                'rank' => $simulatedRank,
            ];
        }

        // Deduct credits
        $user->deductCredits($requiredCredits);

        // Log activity
        ActivityLog::log($user->id, 'bulk_check_rank', "Toplu rank kontrolü yapıldı: {$requiredCredits} anahtar kelime");

        return response()->json([
            'success' => true,
            'message' => 'Toplu rank kontrolü tamamlandı',
            'data' => [
                'results' => $results,
                'credits_used' => $requiredCredits,
                'credits_remaining' => $user->credits,
            ]
        ]);
    }
}

