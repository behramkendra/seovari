<?php

namespace App\Services\SeoAnalyzer;

use DOMDocument;
use DOMXPath;

class MetaAnalyzer
{
    private $lastResults = [];

    public function analyze(string $html, DOMDocument $dom, DOMXPath $xpath, string $url): array
    {
        $score = 0;
        $maxScore = 100;
        $issues = [];
        $recommendations = [];

        // Title analysis
        $title = $this->getTitle($dom);
        $titleLength = mb_strlen($title);
        
        if (empty($title)) {
            $issues[] = 'Sayfa başlığı (title) bulunamadı';
            $recommendations[] = 'Her sayfa için benzersiz ve açıklayıcı bir title ekleyin';
        } elseif ($titleLength < 30) {
            $issues[] = 'Title çok kısa (30 karakterden az)';
            $recommendations[] = 'Title\'ı 30-60 karakter arasında yapın';
        } elseif ($titleLength > 60) {
            $issues[] = 'Title çok uzun (60 karakterden fazla)';
            $recommendations[] = 'Title\'ı 60 karakterden kısa yapın';
        } else {
            $score += 20;
        }

        // Description analysis
        $description = $this->getMetaDescription($dom);
        $descriptionLength = mb_strlen($description);
        
        if (empty($description)) {
            $issues[] = 'Meta description bulunamadı';
            $recommendations[] = 'Her sayfa için açıklayıcı meta description ekleyin';
        } elseif ($descriptionLength < 120) {
            $issues[] = 'Meta description çok kısa (120 karakterden az)';
            $recommendations[] = 'Meta description\'ı 120-160 karakter arasında yapın';
        } elseif ($descriptionLength > 160) {
            $issues[] = 'Meta description çok uzun (160 karakterden fazla)';
            $recommendations[] = 'Meta description\'ı 160 karakterden kısa yapın';
        } else {
            $score += 20;
        }

        // Keywords analysis
        $keywords = $this->getMetaKeywords($dom);
        if (empty($keywords)) {
            $issues[] = 'Meta keywords bulunamadı';
            $recommendations[] = 'İlgili anahtar kelimeleri meta keywords\'e ekleyin';
        } else {
            $score += 10;
        }

        // Open Graph tags
        $ogTitle = $this->getOpenGraphTag($dom, 'og:title');
        $ogDescription = $this->getOpenGraphTag($dom, 'og:description');
        $ogImage = $this->getOpenGraphTag($dom, 'og:image');
        
        if ($ogTitle && $ogDescription && $ogImage) {
            $score += 15;
        } else {
            $issues[] = 'Open Graph etiketleri eksik';
            $recommendations[] = 'Sosyal medya paylaşımları için Open Graph etiketlerini ekleyin';
        }

        // Twitter Card tags
        $twitterCard = $this->getMetaTag($dom, 'twitter:card');
        if ($twitterCard) {
            $score += 10;
        } else {
            $issues[] = 'Twitter Card etiketleri eksik';
            $recommendations[] = 'Twitter paylaşımları için Twitter Card etiketlerini ekleyin';
        }

        // Canonical URL
        $canonical = $this->getCanonicalUrl($dom);
        if ($canonical) {
            $score += 10;
        } else {
            $issues[] = 'Canonical URL bulunamadı';
            $recommendations[] = 'Duplicate content sorunlarını önlemek için canonical URL ekleyin';
        }

        // Viewport meta tag
        $viewport = $this->getMetaTag($dom, 'viewport');
        if ($viewport) {
            $score += 10;
        } else {
            $issues[] = 'Viewport meta tag bulunamadı';
            $recommendations[] = 'Mobil uyumluluk için viewport meta tag ekleyin';
        }

        // Robots meta tag
        $robots = $this->getMetaTag($dom, 'robots');
        if ($robots) {
            $score += 5;
        }

        $this->lastResults = [
            'score' => $score,
            'max_score' => $maxScore,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'details' => [
                'title' => $title,
                'title_length' => $titleLength,
                'description' => $description,
                'description_length' => $descriptionLength,
                'keywords' => $keywords,
                'og_title' => $ogTitle,
                'og_description' => $ogDescription,
                'og_image' => $ogImage,
                'twitter_card' => $twitterCard,
                'canonical' => $canonical,
                'viewport' => $viewport,
                'robots' => $robots,
            ]
        ];

        return $this->lastResults;
    }

    private function getTitle(DOMDocument $dom): string
    {
        $titleTags = $dom->getElementsByTagName('title');
        return $titleTags->length > 0 ? trim($titleTags->item(0)->textContent) : '';
    }

    private function getMetaDescription(DOMDocument $dom): string
    {
        return $this->getMetaTag($dom, 'description');
    }

    private function getMetaKeywords(DOMDocument $dom): string
    {
        return $this->getMetaTag($dom, 'keywords');
    }

    private function getMetaTag(DOMDocument $dom, string $name): string
    {
        $metaTags = $dom->getElementsByTagName('meta');
        foreach ($metaTags as $tag) {
            if ($tag->getAttribute('name') === $name) {
                return trim($tag->getAttribute('content'));
            }
        }
        return '';
    }

    private function getOpenGraphTag(DOMDocument $dom, string $property): string
    {
        $metaTags = $dom->getElementsByTagName('meta');
        foreach ($metaTags as $tag) {
            if ($tag->getAttribute('property') === $property) {
                return trim($tag->getAttribute('content'));
            }
        }
        return '';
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

