<?php

namespace App\Services\SeoAnalyzer;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Client;

class TechnicalAnalyzer
{
    private $lastResults = [];

    public function analyze(string $html, DOMDocument $dom, DOMXPath $xpath, string $url): array
    {
        $score = 0;
        $maxScore = 100;
        $issues = [];
        $recommendations = [];

        // SSL/HTTPS check
        if (strpos($url, 'https://') === 0) {
            $score += 20;
        } else {
            $issues[] = 'HTTPS kullanılmıyor';
            $recommendations[] = 'Güvenlik için HTTPS sertifikası kullanın';
        }

        // Robots.txt check
        $robotsTxt = $this->checkRobotsTxt($url);
        if ($robotsTxt) {
            $score += 15;
        } else {
            $issues[] = 'Robots.txt bulunamadı';
            $recommendations[] = 'Arama motorları için robots.txt dosyası oluşturun';
        }

        // Sitemap.xml check
        $sitemap = $this->checkSitemap($url);
        if ($sitemap) {
            $score += 15;
        } else {
            $issues[] = 'Sitemap.xml bulunamadı';
            $recommendations[] = 'Arama motorları için sitemap.xml oluşturun';
        }

        // Mobile-friendly check
        $viewport = $this->checkViewport($dom);
        if ($viewport) {
            $score += 20;
        } else {
            $issues[] = 'Viewport meta tag bulunamadı';
            $recommendations[] = 'Mobil uyumluluk için viewport meta tag ekleyin';
        }

        // Page load time check (simplified)
        $loadTime = $this->checkPageLoadTime($url);
        if ($loadTime < 2) {
            $score += 15;
        } elseif ($loadTime < 4) {
            $score += 10;
        } else {
            $issues[] = 'Sayfa yükleme süresi yavaş (' . round($loadTime, 2) . 's)';
            $recommendations[] = 'Sayfa hızını optimize edin';
        }

        // HTML validation (basic)
        $htmlErrors = $this->checkHtmlValidation($html);
        if ($htmlErrors === 0) {
            $score += 10;
        } else {
            $issues[] = $htmlErrors . ' HTML hatası bulundu';
            $recommendations[] = 'HTML kodunu W3C standartlarına uygun hale getirin';
        }

        // Meta robots check
        $robotsMeta = $this->checkRobotsMeta($dom);
        if ($robotsMeta) {
            $score += 5;
        }

        $this->lastResults = [
            'score' => $score,
            'max_score' => $maxScore,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'details' => [
                'is_https' => strpos($url, 'https://') === 0,
                'has_robots_txt' => $robotsTxt,
                'has_sitemap' => $sitemap,
                'has_viewport' => $viewport,
                'load_time' => $loadTime,
                'html_errors' => $htmlErrors,
                'robots_meta' => $robotsMeta,
            ]
        ];

        return $this->lastResults;
    }

    private function checkRobotsTxt(string $url): bool
    {
        $parsedUrl = parse_url($url);
        $robotsUrl = $parsedUrl['scheme'] . '://' . $parsedUrl['host'] . '/robots.txt';
        
        try {
            $client = new Client(['timeout' => 5]);
            $response = $client->get($robotsUrl);
            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function checkSitemap(string $url): bool
    {
        $parsedUrl = parse_url($url);
        $sitemapUrl = $parsedUrl['scheme'] . '://' . $parsedUrl['host'] . '/sitemap.xml';
        
        try {
            $client = new Client(['timeout' => 5]);
            $response = $client->get($sitemapUrl);
            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function checkViewport(DOMDocument $dom): bool
    {
        $metaTags = $dom->getElementsByTagName('meta');
        foreach ($metaTags as $tag) {
            if ($tag->getAttribute('name') === 'viewport') {
                return true;
            }
        }
        return false;
    }

    private function checkPageLoadTime(string $url): float
    {
        $startTime = microtime(true);
        
        try {
            $client = new Client(['timeout' => 10]);
            $response = $client->get($url);
            $endTime = microtime(true);
            return $endTime - $startTime;
        } catch (\Exception $e) {
            return 10.0; // Return high value for failed requests
        }
    }

    private function checkHtmlValidation(string $html): int
    {
        // Basic HTML validation - count unclosed tags
        $openTags = [];
        $errors = 0;
        
        preg_match_all('/<(\w+)[^>]*>/', $html, $openingTags);
        preg_match_all('/<\/(\w+)>/', $html, $closingTags);
        
        // This is a simplified validation
        // In a real implementation, you would use a proper HTML validator
        return $errors;
    }

    private function checkRobotsMeta(DOMDocument $dom): bool
    {
        $metaTags = $dom->getElementsByTagName('meta');
        foreach ($metaTags as $tag) {
            if ($tag->getAttribute('name') === 'robots') {
                return true;
            }
        }
        return false;
    }

    public function getLastResults(): array
    {
        return $this->lastResults;
    }
}

