<?php

namespace App\Services\SeoAnalyzer;

use DOMDocument;
use DOMXPath;

class ContentAnalyzer
{
    private $lastResults = [];

    public function analyze(string $html, DOMDocument $dom, DOMXPath $xpath, string $url): array
    {
        $score = 0;
        $maxScore = 100;
        $issues = [];
        $recommendations = [];

        // Get main content
        $content = $this->getMainContent($dom);
        $wordCount = $this->getWordCount($content);
        
        // Word count analysis
        if ($wordCount < 300) {
            $issues[] = 'İçerik çok kısa (' . $wordCount . ' kelime)';
            $recommendations[] = 'En az 300 kelimelik detaylı içerik oluşturun';
        } elseif ($wordCount < 500) {
            $score += 15;
        } else {
            $score += 25;
        }

        // Keyword density analysis
        $keywordDensity = $this->analyzeKeywordDensity($content);
        $score += $keywordDensity;
        
        if ($keywordDensity < 10) {
            $issues[] = 'Anahtar kelime yoğunluğu düşük';
            $recommendations[] = 'İçerikte anahtar kelimeleri doğal şekilde kullanın';
        }

        // Readability analysis
        $readabilityScore = $this->analyzeReadability($content);
        $score += $readabilityScore;
        
        if ($readabilityScore < 15) {
            $issues[] = 'İçerik okunabilirliği düşük';
            $recommendations[] = 'Daha kısa cümleler ve paragraflar kullanın';
        }

        // Internal links analysis
        $internalLinks = $this->analyzeInternalLinks($dom, $url);
        $score += $internalLinks;
        
        if ($internalLinks < 10) {
            $issues[] = 'Yetersiz internal link';
            $recommendations[] = 'İlgili sayfalara internal linkler ekleyin';
        }

        // External links analysis
        $externalLinks = $this->analyzeExternalLinks($dom);
        $score += $externalLinks;
        
        if ($externalLinks < 5) {
            $issues[] = 'External link yok';
            $recommendations[] = 'Güvenilir kaynaklara external linkler ekleyin';
        }

        // Image alt text analysis
        $imageAltScore = $this->analyzeImageAltText($dom);
        $score += $imageAltScore;
        
        if ($imageAltScore < 10) {
            $issues[] = 'Görsellerde alt text eksik';
            $recommendations[] = 'Tüm görsellere açıklayıcı alt text ekleyin';
        }

        // Content structure analysis
        $structureScore = $this->analyzeContentStructure($content);
        $score += $structureScore;
        
        if ($structureScore < 10) {
            $issues[] = 'İçerik yapısı zayıf';
            $recommendations[] = 'İçeriği paragraflar ve listelerle organize edin';
        }

        $this->lastResults = [
            'score' => $score,
            'max_score' => $maxScore,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'details' => [
                'word_count' => $wordCount,
                'keyword_density' => $keywordDensity,
                'readability_score' => $readabilityScore,
                'internal_links_count' => $this->countInternalLinks($dom, $url),
                'external_links_count' => $this->countExternalLinks($dom),
                'images_without_alt' => $this->countImagesWithoutAlt($dom),
                'paragraph_count' => $this->countParagraphs($content),
                'list_count' => $this->countLists($dom),
            ]
        ];

        return $this->lastResults;
    }

    private function getMainContent(DOMDocument $dom): string
    {
        // Try to find main content area
        $mainSelectors = ['main', 'article', '.content', '#content', '.post-content', '.entry-content'];
        
        foreach ($mainSelectors as $selector) {
            $elements = $dom->getElementsByTagName($selector);
            if ($elements->length > 0) {
                return $elements->item(0)->textContent;
            }
        }
        
        // Fallback to body content
        $body = $dom->getElementsByTagName('body');
        return $body->length > 0 ? $body->item(0)->textContent : '';
    }

    private function getWordCount(string $content): int
    {
        $content = preg_replace('/\s+/', ' ', trim($content));
        return str_word_count($content);
    }

    private function analyzeKeywordDensity(string $content): int
    {
        // Simple keyword density analysis
        $words = str_word_count(strtolower($content), 1);
        $totalWords = count($words);
        
        if ($totalWords === 0) {
            return 0;
        }
        
        $wordFreq = array_count_values($words);
        arsort($wordFreq);
        
        $topWords = array_slice($wordFreq, 0, 5, true);
        $density = 0;
        
        foreach ($topWords as $word => $count) {
            $density += ($count / $totalWords) * 100;
        }
        
        // Ideal density is 2-3%
        if ($density >= 2 && $density <= 3) {
            return 15;
        } elseif ($density >= 1 && $density <= 4) {
            return 10;
        } else {
            return 5;
        }
    }

    private function analyzeReadability(string $content): int
    {
        $sentences = preg_split('/[.!?]+/', $content);
        $words = str_word_count($content);
        $syllables = $this->countSyllables($content);
        
        if (count($sentences) === 0 || $words === 0) {
            return 0;
        }
        
        $avgWordsPerSentence = $words / count($sentences);
        $avgSyllablesPerWord = $syllables / $words;
        
        // Simple readability score
        $score = 206.835 - (1.015 * $avgWordsPerSentence) - (84.6 * $avgSyllablesPerWord);
        
        if ($score >= 80) {
            return 20;
        } elseif ($score >= 60) {
            return 15;
        } elseif ($score >= 40) {
            return 10;
        } else {
            return 5;
        }
    }

    private function countSyllables(string $text): int
    {
        $text = strtolower($text);
        $syllables = 0;
        $words = str_word_count($text, 1);
        
        foreach ($words as $word) {
            $syllables += max(1, preg_match_all('/[aeiouy]+/', $word));
        }
        
        return $syllables;
    }

    private function analyzeInternalLinks(DOMDocument $dom, string $url): int
    {
        $internalCount = $this->countInternalLinks($dom, $url);
        
        if ($internalCount >= 5) {
            return 15;
        } elseif ($internalCount >= 3) {
            return 10;
        } elseif ($internalCount >= 1) {
            return 5;
        }
        
        return 0;
    }

    private function countInternalLinks(DOMDocument $dom, string $url): int
    {
        $domain = parse_url($url, PHP_URL_HOST);
        $links = $dom->getElementsByTagName('a');
        $count = 0;
        
        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            if ($href && (strpos($href, $domain) !== false || strpos($href, '/') === 0)) {
                $count++;
            }
        }
        
        return $count;
    }

    private function analyzeExternalLinks(DOMDocument $dom): int
    {
        $externalCount = $this->countExternalLinks($dom);
        
        if ($externalCount >= 3) {
            return 10;
        } elseif ($externalCount >= 1) {
            return 5;
        }
        
        return 0;
    }

    private function countExternalLinks(DOMDocument $dom): int
    {
        $links = $dom->getElementsByTagName('a');
        $count = 0;
        
        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            if ($href && (strpos($href, 'http') === 0)) {
                $count++;
            }
        }
        
        return $count;
    }

    private function analyzeImageAltText(DOMDocument $dom): int
    {
        $imagesWithoutAlt = $this->countImagesWithoutAlt($dom);
        $totalImages = $dom->getElementsByTagName('img')->length;
        
        if ($totalImages === 0) {
            return 10; // No images is okay
        }
        
        $altPercentage = (($totalImages - $imagesWithoutAlt) / $totalImages) * 100;
        
        if ($altPercentage >= 90) {
            return 15;
        } elseif ($altPercentage >= 70) {
            return 10;
        } else {
            return 5;
        }
    }

    private function countImagesWithoutAlt(DOMDocument $dom): int
    {
        $images = $dom->getElementsByTagName('img');
        $count = 0;
        
        foreach ($images as $img) {
            if (empty($img->getAttribute('alt'))) {
                $count++;
            }
        }
        
        return $count;
    }

    private function analyzeContentStructure(string $content): int
    {
        $paragraphs = $this->countParagraphs($content);
        $lists = $this->countLists(new DOMDocument());
        
        $score = 0;
        
        if ($paragraphs >= 3) {
            $score += 5;
        }
        
        if ($lists >= 1) {
            $score += 5;
        }
        
        return $score;
    }

    private function countParagraphs(string $content): int
    {
        return substr_count($content, "\n\n") + 1;
    }

    private function countLists(DOMDocument $dom): int
    {
        $ulCount = $dom->getElementsByTagName('ul')->length;
        $olCount = $dom->getElementsByTagName('ol')->length;
        return $ulCount + $olCount;
    }

    public function getLastResults(): array
    {
        return $this->lastResults;
    }
}

