<?php

namespace App\Services\SeoAnalyzer;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Client;

class PerformanceAnalyzer
{
    private $lastResults = [];

    public function analyze(string $html, DOMDocument $dom, DOMXPath $xpath, string $url): array
    {
        $score = 0;
        $maxScore = 100;
        $issues = [];
        $recommendations = [];

        // Page load time analysis
        $loadTime = $this->measurePageLoadTime($url);
        if ($loadTime < 1) {
            $score += 25;
        } elseif ($loadTime < 2) {
            $score += 20;
        } elseif ($loadTime < 3) {
            $score += 15;
        } else {
            $issues[] = 'Sayfa yükleme süresi yavaş (' . round($loadTime, 2) . 's)';
            $recommendations[] = 'Sayfa hızını optimize edin (hedef: <2s)';
        }

        // Image optimization analysis
        $imageScore = $this->analyzeImageOptimization($dom);
        $score += $imageScore;
        
        if ($imageScore < 15) {
            $issues[] = 'Görseller optimize edilmemiş';
            $recommendations[] = 'Görselleri sıkıştırın ve modern formatlar kullanın';
        }

        // CSS optimization analysis
        $cssScore = $this->analyzeCssOptimization($dom);
        $score += $cssScore;
        
        if ($cssScore < 10) {
            $issues[] = 'CSS dosyaları optimize edilmemiş';
            $recommendations[] = 'CSS\'i minify edin ve kritik CSS\'i inline yapın';
        }

        // JavaScript optimization analysis
        $jsScore = $this->analyzeJsOptimization($dom);
        $score += $jsScore;
        
        if ($jsScore < 10) {
            $issues[] = 'JavaScript dosyaları optimize edilmemiş';
            $recommendations[] = 'JavaScript\'i minify edin ve gereksiz kodları kaldırın';
        }

        // Caching analysis
        $cachingScore = $this->analyzeCaching($url);
        $score += $cachingScore;
        
        if ($cachingScore < 10) {
            $issues[] = 'Caching yapılandırması eksik';
            $recommendations[] = 'Browser ve server-side caching ekleyin';
        }

        // Gzip compression analysis
        $compressionScore = $this->analyzeCompression($url);
        $score += $compressionScore;
        
        if ($compressionScore < 10) {
            $issues[] = 'Gzip sıkıştırması aktif değil';
            $recommendations[] = 'Gzip sıkıştırmasını etkinleştirin';
        }

        // CDN analysis
        $cdnScore = $this->analyzeCdn($dom);
        $score += $cdnScore;
        
        if ($cdnScore < 5) {
            $issues[] = 'CDN kullanılmıyor';
            $recommendations[] = 'Performans için CDN kullanmayı düşünün';
        }

        $this->lastResults = [
            'score' => $score,
            'max_score' => $maxScore,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'details' => [
                'load_time' => $loadTime,
                'image_score' => $imageScore,
                'css_score' => $cssScore,
                'js_score' => $jsScore,
                'caching_score' => $cachingScore,
                'compression_score' => $compressionScore,
                'cdn_score' => $cdnScore,
            ]
        ];

        return $this->lastResults;
    }

    private function measurePageLoadTime(string $url): float
    {
        $startTime = microtime(true);
        
        try {
            $client = new Client(['timeout' => 10]);
            $response = $client->get($url);
            $endTime = microtime(true);
            return $endTime - $startTime;
        } catch (\Exception $e) {
            return 5.0; // Return high value for failed requests
        }
    }

    private function analyzeImageOptimization(DOMDocument $dom): int
    {
        $images = $dom->getElementsByTagName('img');
        $totalImages = $images->length;
        
        if ($totalImages === 0) {
            return 20; // No images is perfect
        }

        $optimizedImages = 0;
        
        foreach ($images as $img) {
            $src = $img->getAttribute('src');
            
            // Check for modern formats
            if (preg_match('/\.(webp|avif)$/i', $src)) {
                $optimizedImages++;
            }
            
            // Check for lazy loading
            if ($img->getAttribute('loading') === 'lazy') {
                $optimizedImages++;
            }
        }
        
        $optimizationPercentage = ($optimizedImages / ($totalImages * 2)) * 100;
        
        if ($optimizationPercentage >= 80) {
            return 20;
        } elseif ($optimizationPercentage >= 60) {
            return 15;
        } elseif ($optimizationPercentage >= 40) {
            return 10;
        } else {
            return 5;
        }
    }

    private function analyzeCssOptimization(DOMDocument $dom): int
    {
        $links = $dom->getElementsByTagName('link');
        $cssCount = 0;
        $minifiedCount = 0;
        
        foreach ($links as $link) {
            if ($link->getAttribute('rel') === 'stylesheet') {
                $cssCount++;
                $href = $link->getAttribute('href');
                
                // Check for minified CSS
                if (strpos($href, '.min.css') !== false) {
                    $minifiedCount++;
                }
            }
        }
        
        if ($cssCount === 0) {
            return 10; // No external CSS
        }
        
        $minificationPercentage = ($minifiedCount / $cssCount) * 100;
        
        if ($minificationPercentage >= 80) {
            return 15;
        } elseif ($minificationPercentage >= 50) {
            return 10;
        } else {
            return 5;
        }
    }

    private function analyzeJsOptimization(DOMDocument $dom): int
    {
        $scripts = $dom->getElementsByTagName('script');
        $jsCount = 0;
        $minifiedCount = 0;
        
        foreach ($scripts as $script) {
            $src = $script->getAttribute('src');
            if ($src) {
                $jsCount++;
                
                // Check for minified JS
                if (strpos($src, '.min.js') !== false) {
                    $minifiedCount++;
                }
            }
        }
        
        if ($jsCount === 0) {
            return 10; // No external JS
        }
        
        $minificationPercentage = ($minifiedCount / $jsCount) * 100;
        
        if ($minificationPercentage >= 80) {
            return 15;
        } elseif ($minificationPercentage >= 50) {
            return 10;
        } else {
            return 5;
        }
    }

    private function analyzeCaching(string $url): int
    {
        try {
            $client = new Client(['timeout' => 5]);
            $response = $client->head($url);
            $headers = $response->getHeaders();
            
            $score = 0;
            
            // Check for cache-control header
            if (isset($headers['Cache-Control'][0])) {
                $score += 5;
            }
            
            // Check for expires header
            if (isset($headers['Expires'][0])) {
                $score += 5;
            }
            
            // Check for etag header
            if (isset($headers['ETag'][0])) {
                $score += 5;
            }
            
            return $score;
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function analyzeCompression(string $url): int
    {
        try {
            $client = new Client(['timeout' => 5]);
            $response = $client->get($url, [
                'headers' => ['Accept-Encoding' => 'gzip, deflate']
            ]);
            
            $headers = $response->getHeaders();
            
            if (isset($headers['Content-Encoding'][0])) {
                return 15;
            }
            
            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function analyzeCdn(DOMDocument $dom): int
    {
        $links = $dom->getElementsByTagName('link');
        $scripts = $dom->getElementsByTagName('script');
        
        $cdnDomains = [
            'cdnjs.cloudflare.com',
            'ajax.googleapis.com',
            'unpkg.com',
            'jsdelivr.net',
            'cdn.jsdelivr.net'
        ];
        
        $cdnCount = 0;
        $totalResources = 0;
        
        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            if ($href && strpos($href, 'http') === 0) {
                $totalResources++;
                foreach ($cdnDomains as $domain) {
                    if (strpos($href, $domain) !== false) {
                        $cdnCount++;
                        break;
                    }
                }
            }
        }
        
        foreach ($scripts as $script) {
            $src = $script->getAttribute('src');
            if ($src && strpos($src, 'http') === 0) {
                $totalResources++;
                foreach ($cdnDomains as $domain) {
                    if (strpos($src, $domain) !== false) {
                        $cdnCount++;
                        break;
                    }
                }
            }
        }
        
        if ($totalResources === 0) {
            return 10; // No external resources
        }
        
        $cdnPercentage = ($cdnCount / $totalResources) * 100;
        
        if ($cdnPercentage >= 50) {
            return 10;
        } elseif ($cdnPercentage >= 25) {
            return 5;
        } else {
            return 0;
        }
    }

    public function getLastResults(): array
    {
        return $this->lastResults;
    }
}

