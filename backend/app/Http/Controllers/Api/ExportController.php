<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\SeoReport;
use App\Models\Keyword;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExportController extends Controller
{
    private $exportService;

    public function __construct(ExportService $exportService)
    {
        $this->exportService = $exportService;
    }

    public function exportSeoReportPdf(Request $request, $reportId)
    {
        $user = $request->user();
        $report = SeoReport::whereHas('project', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with('project')->findOrFail($reportId);

        try {
            $filename = $this->exportService->exportSeoReportPdf($report);
            
            return response()->json([
                'success' => true,
                'message' => 'PDF raporu oluşturuldu',
                'data' => [
                    'filename' => $filename,
                    'download_url' => route('api.download', ['filename' => $filename])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'PDF oluşturma hatası: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportSeoReportExcel(Request $request, $reportId)
    {
        $user = $request->user();
        $report = SeoReport::whereHas('project', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with('project')->findOrFail($reportId);

        try {
            $filename = $this->exportService->exportSeoReportExcel($report);
            
            return response()->json([
                'success' => true,
                'message' => 'Excel raporu oluşturuldu',
                'data' => [
                    'filename' => $filename,
                    'download_url' => route('api.download', ['filename' => $filename])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Excel oluşturma hatası: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportKeywordsPdf(Request $request, $projectId)
    {
        $user = $request->user();
        $project = $user->projects()->findOrFail($projectId);
        $keywords = $project->keywords()->with('rankings')->get();

        try {
            $filename = $this->exportService->exportKeywordsPdf($keywords, $project);
            
            return response()->json([
                'success' => true,
                'message' => 'Anahtar kelime PDF raporu oluşturuldu',
                'data' => [
                    'filename' => $filename,
                    'download_url' => route('api.download', ['filename' => $filename])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'PDF oluşturma hatası: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportKeywordsExcel(Request $request, $projectId)
    {
        $user = $request->user();
        $project = $user->projects()->findOrFail($projectId);
        $keywords = $project->keywords()->with('rankings')->get();

        try {
            $filename = $this->exportService->exportKeywordsExcel($keywords, $project);
            
            return response()->json([
                'success' => true,
                'message' => 'Anahtar kelime Excel raporu oluşturuldu',
                'data' => [
                    'filename' => $filename,
                    'download_url' => route('api.download', ['filename' => $filename])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Excel oluşturma hatası: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportProjectSummaryPdf(Request $request, $projectId)
    {
        $user = $request->user();
        $project = $user->projects()
            ->withCount(['keywords', 'seoReports'])
            ->with(['keywords' => function($query) {
                $query->orderBy('current_rank')->limit(20);
            }])
            ->with(['seoReports' => function($query) {
                $query->latest()->limit(10);
            }])
            ->findOrFail($projectId);

        try {
            $filename = $this->exportService->exportProjectSummaryPdf($project);
            
            return response()->json([
                'success' => true,
                'message' => 'Proje özeti PDF raporu oluşturuldu',
                'data' => [
                    'filename' => $filename,
                    'download_url' => route('api.download', ['filename' => $filename])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'PDF oluşturma hatası: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportProjectSummaryExcel(Request $request, $projectId)
    {
        $user = $request->user();
        $project = $user->projects()
            ->withCount(['keywords', 'seoReports'])
            ->with(['keywords', 'seoReports'])
            ->findOrFail($projectId);

        try {
            $filename = $this->exportService->exportProjectSummaryExcel($project);
            
            return response()->json([
                'success' => true,
                'message' => 'Proje özeti Excel raporu oluşturuldu',
                'data' => [
                    'filename' => $filename,
                    'download_url' => route('api.download', ['filename' => $filename])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Excel oluşturma hatası: ' . $e->getMessage()
            ], 500);
        }
    }

    public function download(Request $request, $filename)
    {
        $filePath = 'exports/' . $filename;
        
        if (!Storage::exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'Dosya bulunamadı'
            ], 404);
        }

        return Storage::download($filePath);
    }
}

