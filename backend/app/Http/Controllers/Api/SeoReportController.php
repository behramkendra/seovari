<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\SeoReport;
use App\Models\ActivityLog;
use App\Services\SeoAnalyzer\SeoAnalyzerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SeoReportController extends Controller
{
    private $seoAnalyzer;

    public function __construct(SeoAnalyzerService $seoAnalyzer)
    {
        $this->seoAnalyzer = $seoAnalyzer;
    }

    public function index(Request $request, $projectId)
    {
        $user = $request->user();
        $project = $user->projects()->findOrFail($projectId);

        $reports = $project->seoReports()
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $reports
        ]);
    }

    public function analyze(Request $request, $projectId)
    {
        $validator = Validator::make($request->all(), [
            'url' => 'required|url|max:500',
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

        // Check if user has credits
        if (!$user->hasCredits(5)) {
            return response()->json([
                'success' => false,
                'message' => 'Yeterli krediniz yok (Gerekli: 5 kredi)'
            ], 400);
        }

        try {
            // Perform SEO analysis
            $report = $this->seoAnalyzer->analyzeUrl($project, $request->url);

            // Deduct credits
            $user->deductCredits(5);

            // Log activity
            ActivityLog::log($user->id, 'analyze_seo', "SEO analizi yapıldı: {$request->url}");

            return response()->json([
                'success' => true,
                'message' => 'SEO analizi tamamlandı',
                'data' => $report
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'SEO analizi başarısız: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $report = SeoReport::whereHas('project', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $report
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $report = SeoReport::whereHas('project', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })->findOrFail($id);

        $reportUrl = $report->url;
        $report->delete();

        // Log activity
        ActivityLog::log($user->id, 'delete_report', "SEO raporu silindi: {$reportUrl}");

        return response()->json([
            'success' => true,
            'message' => 'SEO raporu başarıyla silindi'
        ]);
    }

    public function getAnalysisDetails(Request $request, $id, $type)
    {
        $user = $request->user();
        $report = SeoReport::whereHas('project', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })->findOrFail($id);

        $analysisField = $type . '_analysis';
        
        if (!isset($report->$analysisField)) {
            return response()->json([
                'success' => false,
                'message' => 'Analiz türü bulunamadı'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'type' => $type,
                'analysis' => $report->$analysisField,
                'url' => $report->url,
                'created_at' => $report->created_at,
            ]
        ]);
    }

    public function getSummary(Request $request, $projectId)
    {
        $user = $request->user();
        $project = $user->projects()->findOrFail($projectId);

        $summary = [
            'total_reports' => $project->seoReports()->count(),
            'average_score' => $project->seoReports()->avg('seo_score'),
            'highest_score' => $project->seoReports()->max('seo_score'),
            'lowest_score' => $project->seoReports()->min('seo_score'),
            'latest_report' => $project->seoReports()->latest()->first(),
            'score_distribution' => $this->getScoreDistribution($project),
            'common_issues' => $this->getCommonIssues($project),
        ];

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }

    private function getScoreDistribution($project)
    {
        $reports = $project->seoReports()->get();
        
        $distribution = [
            'excellent' => 0, // 80-100
            'good' => 0,      // 60-79
            'fair' => 0,      // 40-59
            'poor' => 0,      // 0-39
        ];

        foreach ($reports as $report) {
            $score = $report->seo_score;
            if ($score >= 80) {
                $distribution['excellent']++;
            } elseif ($score >= 60) {
                $distribution['good']++;
            } elseif ($score >= 40) {
                $distribution['fair']++;
            } else {
                $distribution['poor']++;
            }
        }

        return $distribution;
    }

    private function getCommonIssues($project)
    {
        $reports = $project->seoReports()->get();
        $allIssues = [];

        foreach ($reports as $report) {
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
                if (isset($report->$analysis['issues'])) {
                    $allIssues = array_merge($allIssues, $report->$analysis['issues']);
                }
            }
        }

        $issueCounts = array_count_values($allIssues);
        arsort($issueCounts);

        return array_slice($issueCounts, 0, 10, true);
    }
}

