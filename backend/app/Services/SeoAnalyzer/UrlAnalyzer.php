<?php

namespace App\Services\SeoAnalyzer;

use DOMDocument;
use DOMXPath;

class UrlAnalyzer
{
    private $lastResults = [];

    public function analyze(string $html, DOMDocument $dom, DOMXPath $xpath, string $url): array
    {
        $score = 0;
        $maxScore = 100;
        $issues = [];
        $recommendations = [];

        $parsedUrl = parse_url($url);
        $path = $parsedUrl['path'] ?? '';
        $query = $parsedUrl['query'] ?? '';
        $fragment = $parsedUrl['fragment'] ?? '';

        // URL length analysis
        $urlLength = strlen($url);
        if ($urlLength > 100) {
            $issues[] = 'URL çok uzun (' . $urlLength . ' karakter)';
            $recommendations[] = 'URL\'yi 100 karakterden kısa tutun';
        } else {
            $score += 20;
        }

        // URL structure analysis
        if (strpos($path, '//') !== false || strpos($path, '..') !== false) {
            $issues[] = 'URL yapısı SEO dostu değil';
            $recommendations[] = 'Temiz ve anlamlı URL yapısı kullanın';
        } else {
            $score += 20;
        }

        // Query parameters analysis
        if (!empty($query)) {
            $issues[] = 'URL\'de query parametreleri var';
            $recommendations[] = 'Query parametrelerini minimize edin';
        } else {
            $score += 15;
        }

        // Fragment analysis
        if (!empty($fragment)) {
            $issues[] = 'URL\'de fragment (#) var';
            $recommendations[] = 'Fragment kullanımını minimize edin';
        } else {
            $score += 10;
        }

        // HTTPS analysis
        if (isset($parsedUrl['scheme']) && $parsedUrl['scheme'] === 'https') {
            $score += 20;
        } else {
            $issues[] = 'HTTPS kullanılmıyor';
            $recommendations[] = 'Güvenlik için HTTPS kullanın';
        }

        // WWW analysis
        $host = $parsedUrl['host'] ?? '';
        if (strpos($host, 'www.') === 0) {
            $score += 10;
        } else {
            $issues[] = 'WWW subdomain kullanılmıyor';
            $recommendations[] = 'Tutarlılık için WWW kullanın veya kullanmayın';
        }

        // Canonical URL analysis
        $canonical = $this->getCanonicalUrl($dom);
        if ($canonical && $canonical === $url) {
            $score += 15;
        } elseif ($canonical) {
            $issues[] = 'Canonical URL farklı';
            $recommendations[] = 'Canonical URL\'yi kontrol edin';
        } else {
            $issues[] = 'Canonical URL bulunamadı';
            $recommendations[] = 'Canonical URL ekleyin';
        }

        $this->lastResults = [
            'score' => $score,
            'max_score' => $maxScore,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'details' => [
                'url' => $url,
                'url_length' => $urlLength,
                'has_query' => !empty($query),
                'has_fragment' => !empty($fragment),
                'is_https' => isset($parsedUrl['scheme']) && $parsedUrl['scheme'] === 'https',
                'has_www' => strpos($host, 'www.') === 0,
                'canonical_url' => $canonical,
            ]
        ];

        return $this->lastResults;
    }

    private function getCanonicalUrl(DOMDocument $dom): string
    {
        $linkTags = $dom->getElementsByTagName('link');
        foreach ($linkTags as $tag) {
            if ($tag->getAttribute('rel') === 'canonical') {
                return trim($tag->getAttribute('href'));
            }
        }
        return '';
    }

    public function getLastResults(): array
    {
        return $this->lastResults;
    }
}

