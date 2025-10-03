<?php

namespace App\Services\SeoAnalyzer;

use DOMDocument;
use DOMXPath;

class HeadingAnalyzer
{
    private $lastResults = [];

    public function analyze(string $html, DOMDocument $dom, DOMXPath $xpath, string $url): array
    {
        $score = 0;
        $maxScore = 100;
        $issues = [];
        $recommendations = [];

        // Get all headings
        $headings = $this->getHeadings($dom);
        
        // H1 analysis
        $h1Count = count($headings['h1']);
        if ($h1Count === 0) {
            $issues[] = 'H1 etiketi bulunamadı';
            $recommendations[] = 'Her sayfa için tek bir H1 etiketi ekleyin';
        } elseif ($h1Count > 1) {
            $issues[] = 'Birden fazla H1 etiketi var (' . $h1Count . ' adet)';
            $recommendations[] = 'Her sayfa için sadece bir H1 etiketi kullanın';
        } else {
            $score += 25;
        }

        // H2-H6 analysis
        $totalHeadings = array_sum(array_map('count', $headings));
        if ($totalHeadings < 2) {
            $issues[] = 'Yeterli başlık etiketi yok';
            $recommendations[] = 'İçeriği organize etmek için H2-H6 etiketlerini kullanın';
        } else {
            $score += 20;
        }

        // Heading hierarchy analysis
        $hierarchyScore = $this->analyzeHeadingHierarchy($headings);
        $score += $hierarchyScore;
        
        if ($hierarchyScore < 20) {
            $issues[] = 'Başlık hiyerarşisi düzensiz';
            $recommendations[] = 'Başlıkları mantıklı bir sırayla kullanın (H1 > H2 > H3...)';
        }

        // Keyword in headings analysis
        $keywordInHeadings = $this->analyzeKeywordsInHeadings($headings);
        $score += $keywordInHeadings;
        
        if ($keywordInHeadings < 15) {
            $issues[] = 'Anahtar kelimeler başlıklarda yeterince kullanılmamış';
            $recommendations[] = 'İlgili anahtar kelimeleri başlıklarda kullanın';
        }

        // Heading length analysis
        $lengthScore = $this->analyzeHeadingLengths($headings);
        $score += $lengthScore;
        
        if ($lengthScore < 10) {
            $issues[] = 'Bazı başlıklar çok uzun';
            $recommendations[] = 'Başlıkları kısa ve öz tutun (60 karakterden az)';
        }

        // Duplicate headings
        $duplicateScore = $this->checkDuplicateHeadings($headings);
        $score += $duplicateScore;
        
        if ($duplicateScore < 10) {
            $issues[] = 'Tekrarlanan başlıklar var';
            $recommendations[] = 'Her başlığın benzersiz olmasına dikkat edin';
        }

        $this->lastResults = [
            'score' => $score,
            'max_score' => $maxScore,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'details' => [
                'h1_count' => $h1Count,
                'total_headings' => $totalHeadings,
                'headings' => $headings,
                'hierarchy_score' => $hierarchyScore,
                'keyword_score' => $keywordInHeadings,
                'length_score' => $lengthScore,
                'duplicate_score' => $duplicateScore,
            ]
        ];

        return $this->lastResults;
    }

    private function getHeadings(DOMDocument $dom): array
    {
        $headings = ['h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => []];
        
        for ($i = 1; $i <= 6; $i++) {
            $hTags = $dom->getElementsByTagName('h' . $i);
            foreach ($hTags as $tag) {
                $headings['h' . $i][] = trim($tag->textContent);
            }
        }
        
        return $headings;
    }

    private function analyzeHeadingHierarchy(array $headings): int
    {
        $score = 0;
        
        // Check if H1 exists before other headings
        if (!empty($headings['h1'])) {
            $score += 10;
        }
        
        // Check if H2 exists after H1
        if (!empty($headings['h1']) && !empty($headings['h2'])) {
            $score += 10;
        }
        
        return $score;
    }

    private function analyzeKeywordsInHeadings(array $headings): int
    {
        $score = 0;
        $allHeadings = array_merge(...array_values($headings));
        
        if (count($allHeadings) > 0) {
            // Simple keyword analysis - can be enhanced
            $score = min(15, count($allHeadings) * 2);
        }
        
        return $score;
    }

    private function analyzeHeadingLengths(array $headings): int
    {
        $score = 10;
        $allHeadings = array_merge(...array_values($headings));
        
        foreach ($allHeadings as $heading) {
            if (mb_strlen($heading) > 60) {
                $score -= 2;
            }
        }
        
        return max(0, $score);
    }

    private function checkDuplicateHeadings(array $headings): int
    {
        $allHeadings = array_merge(...array_values($headings));
        $uniqueHeadings = array_unique($allHeadings);
        
        if (count($allHeadings) === count($uniqueHeadings)) {
            return 10;
        }
        
        return 5;
    }

    public function getLastResults(): array
    {
        return $this->lastResults;
    }
}

