<?php

namespace App\Services;

use App\Models\Project;
use App\Models\SeoReport;
use App\Models\Keyword;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExportService
{
    public function exportSeoReportPdf(SeoReport $report): string
    {
        $filename = 'seo_report_' . $report->id . '_' . time() . '.pdf';
        
        $pdf = Pdf::loadView('exports.seo-report', [
            'report' => $report,
            'project' => $report->project,
        ]);
        
        $pdf->save(storage_path('app/exports/' . $filename));
        
        return $filename;
    }

    public function exportSeoReportExcel(SeoReport $report): string
    {
        $filename = 'seo_report_' . $report->id . '_' . time() . '.xlsx';
        
        $data = [
            'SEO Raporu' => [
                ['Özellik', 'Değer'],
                ['URL', $report->url],
                ['SEO Skoru', $report->seo_score],
                ['Oluşturulma Tarihi', $report->created_at->format('d.m.Y H:i')],
            ],
            'Meta Analizi' => $this->formatAnalysisData($report->meta_analysis),
            'Başlık Analizi' => $this->formatAnalysisData($report->heading_analysis),
            'İçerik Analizi' => $this->formatAnalysisData($report->content_analysis),
            'Teknik Analiz' => $this->formatAnalysisData($report->technical_analysis),
        ];

        Excel::create('SEO Raporu', function($excel) use ($data) {
            foreach ($data as $sheetName => $sheetData) {
                $excel->sheet($sheetName, function($sheet) use ($sheetData) {
                    $sheet->fromArray($sheetData, null, 'A1', false, false);
                });
            }
        })->store('xlsx', storage_path('app/exports'));

        return $filename;
    }

    public function exportKeywordsPdf($keywords, Project $project): string
    {
        $filename = 'keywords_' . $project->id . '_' . time() . '.pdf';
        
        $pdf = Pdf::loadView('exports.keywords', [
            'keywords' => $keywords,
            'project' => $project,
        ]);
        
        $pdf->save(storage_path('app/exports/' . $filename));
        
        return $filename;
    }

    public function exportKeywordsExcel($keywords, Project $project): string
    {
        $filename = 'keywords_' . $project->id . '_' . time() . '.xlsx';
        
        $data = [];
        foreach ($keywords as $keyword) {
            $data[] = [
                'Anahtar Kelime' => $keyword->keyword,
                'Mevcut Sıra' => $keyword->current_rank ?? 'Bulunamadı',
                'En İyi Sıra' => $keyword->best_rank ?? '-',
                'En Kötü Sıra' => $keyword->worst_rank ?? '-',
                'Arama Hacmi' => $keyword->search_volume ?? '-',
                'Zorluk' => $keyword->difficulty ?? '-',
                'Durum' => $keyword->is_active ? 'Aktif' : 'Pasif',
                'Oluşturulma Tarihi' => $keyword->created_at->format('d.m.Y H:i'),
            ];
        }

        Excel::create('Anahtar Kelimeler', function($excel) use ($data) {
            $excel->sheet('Anahtar Kelimeler', function($sheet) use ($data) {
                $sheet->fromArray($data, null, 'A1', false, false);
            });
        })->store('xlsx', storage_path('app/exports'));

        return $filename;
    }

    public function exportProjectSummaryPdf(Project $project): string
    {
        $filename = 'project_summary_' . $project->id . '_' . time() . '.pdf';
        
        $pdf = Pdf::loadView('exports.project-summary', [
            'project' => $project,
        ]);
        
        $pdf->save(storage_path('app/exports/' . $filename));
        
        return $filename;
    }

    public function exportProjectSummaryExcel(Project $project): string
    {
        $filename = 'project_summary_' . $project->id . '_' . time() . '.xlsx';
        
        $data = [
            'Proje Bilgileri' => [
                ['Özellik', 'Değer'],
                ['Proje Adı', $project->name],
                ['Domain', $project->domain],
                ['Hedef Ülke', $project->target_country],
                ['Hedef Dil', $project->target_language],
                ['Anahtar Kelime Sayısı', $project->keywords_count],
                ['Rapor Sayısı', $project->seo_reports_count],
                ['Oluşturulma Tarihi', $project->created_at->format('d.m.Y H:i')],
            ],
            'Anahtar Kelimeler' => $this->formatKeywordsData($project->keywords),
            'SEO Raporları' => $this->formatReportsData($project->seoReports),
        ];

        Excel::create('Proje Özeti', function($excel) use ($data) {
            foreach ($data as $sheetName => $sheetData) {
                $excel->sheet($sheetName, function($sheet) use ($sheetData) {
                    $sheet->fromArray($sheetData, null, 'A1', false, false);
                });
            }
        })->store('xlsx', storage_path('app/exports'));

        return $filename;
    }

    private function formatAnalysisData($analysis): array
    {
        if (!$analysis) {
            return [['Özellik', 'Değer'], ['Veri', 'Bulunamadı']];
        }

        $data = [['Özellik', 'Değer']];
        
        if (isset($analysis['details'])) {
            foreach ($analysis['details'] as $key => $value) {
                $data[] = [$key, is_array($value) ? json_encode($value) : $value];
            }
        }
        
        if (isset($analysis['issues']) && !empty($analysis['issues'])) {
            $data[] = ['Sorunlar', implode(', ', $analysis['issues'])];
        }
        
        if (isset($analysis['recommendations']) && !empty($analysis['recommendations'])) {
            $data[] = ['Öneriler', implode(', ', $analysis['recommendations'])];
        }

        return $data;
    }

    private function formatKeywordsData($keywords): array
    {
        $data = [['Anahtar Kelime', 'Mevcut Sıra', 'En İyi Sıra', 'En Kötü Sıra', 'Arama Hacmi', 'Zorluk', 'Durum']];
        
        foreach ($keywords as $keyword) {
            $data[] = [
                $keyword->keyword,
                $keyword->current_rank ?? 'Bulunamadı',
                $keyword->best_rank ?? '-',
                $keyword->worst_rank ?? '-',
                $keyword->search_volume ?? '-',
                $keyword->difficulty ?? '-',
                $keyword->is_active ? 'Aktif' : 'Pasif',
            ];
        }

        return $data;
    }

    private function formatReportsData($reports): array
    {
        $data = [['URL', 'SEO Skoru', 'Oluşturulma Tarihi']];
        
        foreach ($reports as $report) {
            $data[] = [
                $report->url,
                $report->seo_score,
                $report->created_at->format('d.m.Y H:i'),
            ];
        }

        return $data;
    }
}

