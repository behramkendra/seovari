<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $projects = $user->projects()
            ->withCount(['keywords', 'seoReports'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $projects
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255',
            'target_country' => 'required|string|size:2',
            'target_language' => 'required|string|max:5',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        
        // Check project limit
        $maxProjects = config('app.max_projects_per_user', 10);
        if ($user->projects()->count() >= $maxProjects) {
            return response()->json([
                'success' => false,
                'message' => "Maksimum {$maxProjects} proje ekleyebilirsiniz"
            ], 400);
        }

        $project = Project::create([
            'user_id' => $user->id,
            'name' => $request->name,
            'domain' => $request->domain,
            'target_country' => $request->target_country,
            'target_language' => $request->target_language,
            'is_active' => true,
        ]);

        // Log activity
        ActivityLog::log($user->id, 'create_project', "Proje oluşturuldu: {$project->name}");

        return response()->json([
            'success' => true,
            'message' => 'Proje başarıyla oluşturuldu',
            'data' => $project
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $project = $user->projects()
            ->withCount(['keywords', 'seoReports'])
            ->with(['keywords' => function($query) {
                $query->orderBy('created_at', 'desc')->limit(10);
            }])
            ->with(['seoReports' => function($query) {
                $query->orderBy('created_at', 'desc')->limit(5);
            }])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $project
        ]);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'domain' => 'sometimes|required|string|max:255',
            'target_country' => 'sometimes|required|string|size:2',
            'target_language' => 'sometimes|required|string|max:5',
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
        $project = $user->projects()->findOrFail($id);

        $project->update($request->only([
            'name', 'domain', 'target_country', 'target_language', 'is_active'
        ]));

        // Log activity
        ActivityLog::log($user->id, 'update_project', "Proje güncellendi: {$project->name}");

        return response()->json([
            'success' => true,
            'message' => 'Proje başarıyla güncellendi',
            'data' => $project
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $project = $user->projects()->findOrFail($id);

        $projectName = $project->name;
        $project->delete();

        // Log activity
        ActivityLog::log($user->id, 'delete_project', "Proje silindi: {$projectName}");

        return response()->json([
            'success' => true,
            'message' => 'Proje başarıyla silindi'
        ]);
    }

    public function stats(Request $request, $id)
    {
        $user = $request->user();
        $project = $user->projects()->findOrFail($id);

        $stats = [
            'keywords_count' => $project->keywords()->count(),
            'active_keywords_count' => $project->keywords()->where('is_active', true)->count(),
            'reports_count' => $project->seoReports()->count(),
            'latest_seo_score' => $project->getLatestSeoScore(),
            'avg_rank' => $project->keywords()->whereNotNull('current_rank')->avg('current_rank'),
            'top_ranked_keywords' => $project->keywords()
                ->whereNotNull('current_rank')
                ->orderBy('current_rank')
                ->limit(5)
                ->get(['keyword', 'current_rank']),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}

