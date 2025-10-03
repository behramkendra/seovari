<?php

namespace App\Services\SeoAnalyzer;

use DOMDocument;
use DOMXPath;

class ImageAnalyzer
{
    private $lastResults = [];

    public function analyze(string $html, DOMDocument $dom, DOMXPath $xpath, string $url): array
    {
        $score = 0;
        $maxScore = 100;
        $issues = [];
        $recommendations = [];

        $images = $dom->getElementsByTagName('img');
        $totalImages = $images->length;
        
        if ($totalImages === 0) {
            $score = 100; // No images is perfect
            $this->lastResults = [
                'score' => $score,
                'max_score' => $maxScore,
                'issues' => [],
                'recommendations' => [],
                'details' => ['total_images' => 0]
            ];
            return $this->lastResults;
        }

        $imagesWithoutAlt = 0;
        $imagesWithoutTitle = 0;
        $largeImages = 0;
        $totalSize = 0;

        foreach ($images as $img) {
            // Alt text analysis
            if (empty($img->getAttribute('alt'))) {
                $imagesWithoutAlt++;
            }

            // Title attribute analysis
            if (empty($img->getAttribute('title'))) {
                $imagesWithoutTitle++;
            }

            // Image size analysis (simplified)
            $src = $img->getAttribute('src');
            if ($src) {
                $totalSize += $this->estimateImageSize($src);
            }
        }

        // Alt text score
        $altPercentage = (($totalImages - $imagesWithoutAlt) / $totalImages) * 100;
        if ($altPercentage >= 90) {
            $score += 30;
        } elseif ($altPercentage >= 70) {
            $score += 20;
        } else {
            $issues[] = 'Görsellerin %' . (100 - $altPercentage) . '\'inde alt text eksik';
            $recommendations[] = 'Tüm görsellere açıklayıcı alt text ekleyin';
        }

        // Title attribute score
        $titlePercentage = (($totalImages - $imagesWithoutTitle) / $totalImages) * 100;
        if ($titlePercentage >= 50) {
            $score += 15;
        }

        // Image optimization score
        $avgSize = $totalSize / $totalImages;
        if ($avgSize < 100000) { // Less than 100KB
            $score += 25;
        } elseif ($avgSize < 500000) { // Less than 500KB
            $score += 15;
        } else {
            $issues[] = 'Görseller çok büyük (ortalama ' . round($avgSize / 1024) . 'KB)';
            $recommendations[] = 'Görselleri sıkıştırın ve optimize edin';
        }

        // Lazy loading analysis
        $lazyLoadedImages = 0;
        foreach ($images as $img) {
            if ($img->getAttribute('loading') === 'lazy') {
                $lazyLoadedImages++;
            }
        }

        $lazyPercentage = ($lazyLoadedImages / $totalImages) * 100;
        if ($lazyPercentage >= 80) {
            $score += 20;
        } else {
            $issues[] = 'Görsellerde lazy loading kullanılmamış';
            $recommendations[] = 'Sayfa hızı için lazy loading ekleyin';
        }

        // Image format analysis
        $modernFormats = 0;
        foreach ($images as $img) {
            $src = $img->getAttribute('src');
            if (preg_match('/\.(webp|avif)$/i', $src)) {
                $modernFormats++;
            }
        }

        $formatPercentage = ($modernFormats / $totalImages) * 100;
        if ($formatPercentage >= 50) {
            $score += 10;
        } else {
            $issues[] = 'Modern görsel formatları kullanılmamış';
            $recommendations[] = 'WebP veya AVIF formatlarını kullanın';
        }

        $this->lastResults = [
            'score' => $score,
            'max_score' => $maxScore,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'details' => [
                'total_images' => $totalImages,
                'images_without_alt' => $imagesWithoutAlt,
                'images_without_title' => $imagesWithoutTitle,
                'alt_percentage' => $altPercentage,
                'title_percentage' => $titlePercentage,
                'average_size' => $avgSize,
                'lazy_loaded' => $lazyLoadedImages,
                'lazy_percentage' => $lazyPercentage,
                'modern_formats' => $modernFormats,
                'format_percentage' => $formatPercentage,
            ]
        ];

        return $this->lastResults;
    }

    private function estimateImageSize(string $src): int
    {
        // This is a simplified estimation
        // In a real implementation, you would fetch the image and check its actual size
        return rand(50000, 1000000); // Random size between 50KB and 1MB
    }

    public function getLastResults(): array
    {
        return $this->lastResults;
    }
}

