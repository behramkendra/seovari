<?php

namespace App\Services\SeoAnalyzer;

use DOMDocument;
use DOMXPath;

class MobileAnalyzer
{
    private $lastResults = [];

    public function analyze(string $html, DOMDocument $dom, DOMXPath $xpath, string $url): array
    {
        $score = 0;
        $maxScore = 100;
        $issues = [];
        $recommendations = [];

        // Viewport meta tag analysis
        $viewport = $this->checkViewport($dom);
        if ($viewport) {
            $score += 25;
        } else {
            $issues[] = 'Viewport meta tag bulunamadı';
            $recommendations[] = 'Mobil uyumluluk için viewport meta tag ekleyin';
        }

        // Touch elements analysis
        $touchScore = $this->analyzeTouchElements($dom);
        $score += $touchScore;
        
        if ($touchScore < 15) {
            $issues[] = 'Touch elementleri optimize edilmemiş';
            $recommendations[] = 'Mobil cihazlar için touch elementlerini optimize edin';
        }

        // Font size analysis
        $fontScore = $this->analyzeFontSizes($dom);
        $score += $fontScore;
        
        if ($fontScore < 15) {
            $issues[] = 'Font boyutları mobil için uygun değil';
            $recommendations[] = 'Mobil cihazlar için font boyutlarını optimize edin';
        }

        // Image responsiveness analysis
        $imageScore = $this->analyzeImageResponsiveness($dom);
        $score += $imageScore;
        
        if ($imageScore < 15) {
            $issues[] = 'Görseller responsive değil';
            $recommendations[] = 'Görselleri responsive hale getirin';
        }

        // CSS media queries analysis
        $mediaQueryScore = $this->analyzeMediaQueries($html);
        $score += $mediaQueryScore;
        
        if ($mediaQueryScore < 15) {
            $issues[] = 'CSS media queries eksik';
            $recommendations[] = 'Responsive tasarım için media queries ekleyin';
        }

        // Mobile-friendly navigation analysis
        $navScore = $this->analyzeMobileNavigation($dom);
        $score += $navScore;
        
        if ($navScore < 10) {
            $issues[] = 'Mobil navigasyon optimize edilmemiş';
            $recommendations[] = 'Mobil cihazlar için navigasyon menüsünü optimize edin';
        }

        $this->lastResults = [
            'score' => $score,
            'max_score' => $maxScore,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'details' => [
                'has_viewport' => $viewport,
                'touch_score' => $touchScore,
                'font_score' => $fontScore,
                'image_score' => $imageScore,
                'media_query_score' => $mediaQueryScore,
                'navigation_score' => $navScore,
            ]
        ];

        return $this->lastResults;
    }

    private function checkViewport(DOMDocument $dom): bool
    {
        $metaTags = $dom->getElementsByTagName('meta');
        foreach ($metaTags as $tag) {
            if ($tag->getAttribute('name') === 'viewport') {
                $content = $tag->getAttribute('content');
                return strpos($content, 'width=device-width') !== false;
            }
        }
        return false;
    }

    private function analyzeTouchElements(DOMDocument $dom): int
    {
        $score = 0;
        
        // Check for touch-friendly buttons
        $buttons = $dom->getElementsByTagName('button');
        $links = $dom->getElementsByTagName('a');
        
        $totalClickable = $buttons->length + $links->length;
        $touchFriendly = 0;
        
        foreach ($buttons as $button) {
            $class = $button->getAttribute('class');
            if (strpos($class, 'btn') !== false || strpos($class, 'button') !== false) {
                $touchFriendly++;
            }
        }
        
        foreach ($links as $link) {
            $class = $link->getAttribute('class');
            if (strpos($class, 'btn') !== false || strpos($class, 'button') !== false) {
                $touchFriendly++;
            }
        }
        
        if ($totalClickable > 0) {
            $percentage = ($touchFriendly / $totalClickable) * 100;
            if ($percentage >= 80) {
                $score = 20;
            } elseif ($percentage >= 60) {
                $score = 15;
            } elseif ($percentage >= 40) {
                $score = 10;
            } else {
                $score = 5;
            }
        }
        
        return $score;
    }

    private function analyzeFontSizes(DOMDocument $dom): int
    {
        $score = 0;
        
        // This is a simplified analysis
        // In a real implementation, you would parse CSS and check font sizes
        $elements = $dom->getElementsByTagName('*');
        $totalElements = $elements->length;
        
        if ($totalElements > 0) {
            // Assume good font sizing if there are responsive elements
            $responsiveElements = 0;
            foreach ($elements as $element) {
                $class = $element->getAttribute('class');
                if (strpos($class, 'responsive') !== false || 
                    strpos($class, 'mobile') !== false ||
                    strpos($class, 'sm-') !== false ||
                    strpos($class, 'md-') !== false ||
                    strpos($class, 'lg-') !== false) {
                    $responsiveElements++;
                }
            }
            
            $percentage = ($responsiveElements / $totalElements) * 100;
            if ($percentage >= 10) {
                $score = 20;
            } elseif ($percentage >= 5) {
                $score = 15;
            } else {
                $score = 10;
            }
        }
        
        return $score;
    }

    private function analyzeImageResponsiveness(DOMDocument $dom): int
    {
        $images = $dom->getElementsByTagName('img');
        $totalImages = $images->length;
        
        if ($totalImages === 0) {
            return 20; // No images is perfect
        }
        
        $responsiveImages = 0;
        
        foreach ($images as $img) {
            $class = $img->getAttribute('class');
            $style = $img->getAttribute('style');
            
            // Check for responsive classes
            if (strpos($class, 'responsive') !== false || 
                strpos($class, 'img-fluid') !== false ||
                strpos($class, 'img-responsive') !== false) {
                $responsiveImages++;
            }
            
            // Check for responsive styles
            if (strpos($style, 'max-width: 100%') !== false ||
                strpos($style, 'width: 100%') !== false) {
                $responsiveImages++;
            }
        }
        
        $percentage = ($responsiveImages / $totalImages) * 100;
        
        if ($percentage >= 80) {
            return 20;
        } elseif ($percentage >= 60) {
            return 15;
        } elseif ($percentage >= 40) {
            return 10;
        } else {
            return 5;
        }
    }

    private function analyzeMediaQueries(string $html): int
    {
        $score = 0;
        
        // Check for media queries in style tags
        if (preg_match('/@media\s+\(max-width:\s*\d+px\)/', $html)) {
            $score += 10;
        }
        
        // Check for responsive viewport
        if (preg_match('/width=device-width/', $html)) {
            $score += 5;
        }
        
        // Check for responsive classes (Bootstrap, Tailwind, etc.)
        if (preg_match('/class="[^"]*(sm-|md-|lg-|xl-|mobile|responsive)/', $html)) {
            $score += 10;
        }
        
        return $score;
    }

    private function analyzeMobileNavigation(DOMDocument $dom): int
    {
        $score = 0;
        
        // Check for mobile menu elements
        $mobileMenuSelectors = [
            '.mobile-menu',
            '.navbar-toggle',
            '.hamburger',
            '.menu-toggle',
            '[data-toggle="collapse"]',
            '.offcanvas',
            '.sidebar'
        ];
        
        $elements = $dom->getElementsByTagName('*');
        foreach ($elements as $element) {
            $class = $element->getAttribute('class');
            $id = $element->getAttribute('id');
            $dataToggle = $element->getAttribute('data-toggle');
            
            foreach ($mobileMenuSelectors as $selector) {
                if (strpos($class, $selector) !== false || 
                    strpos($id, $selector) !== false ||
                    $dataToggle === 'collapse') {
                    $score = 15;
                    break 2;
                }
            }
        }
        
        // Check for navigation structure
        $nav = $dom->getElementsByTagName('nav');
        if ($nav->length > 0) {
            $score += 5;
        }
        
        return $score;
    }

    public function getLastResults(): array
    {
        return $this->lastResults;
    }
}

