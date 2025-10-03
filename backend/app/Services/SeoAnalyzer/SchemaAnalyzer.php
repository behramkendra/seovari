<?php

namespace App\Services\SeoAnalyzer;

use DOMDocument;
use DOMXPath;

class SchemaAnalyzer
{
    private $lastResults = [];

    public function analyze(string $html, DOMDocument $dom, DOMXPath $xpath, string $url): array
    {
        $score = 0;
        $maxScore = 100;
        $issues = [];
        $recommendations = [];

        // Check for JSON-LD structured data
        $jsonLdSchemas = $this->getJsonLdSchemas($dom);
        if (!empty($jsonLdSchemas)) {
            $score += 30;
        } else {
            $issues[] = 'JSON-LD structured data bulunamadı';
            $recommendations[] = 'Schema.org markup ekleyin';
        }

        // Check for microdata
        $microdataSchemas = $this->getMicrodataSchemas($dom);
        if (!empty($microdataSchemas)) {
            $score += 20;
        }

        // Check for RDFa
        $rdfaSchemas = $this->getRdfaSchemas($dom);
        if (!empty($rdfaSchemas)) {
            $score += 20;
        }

        // Check for specific schema types
        $schemaTypes = $this->getSchemaTypes($jsonLdSchemas, $microdataSchemas, $rdfaSchemas);
        if (in_array('Organization', $schemaTypes)) {
            $score += 15;
        }
        if (in_array('WebSite', $schemaTypes)) {
            $score += 10;
        }
        if (in_array('BreadcrumbList', $schemaTypes)) {
            $score += 10;
        }

        // Check for breadcrumb navigation
        $breadcrumbs = $this->checkBreadcrumbs($dom);
        if ($breadcrumbs) {
            $score += 15;
        } else {
            $issues[] = 'Breadcrumb navigation bulunamadı';
            $recommendations[] = 'Kullanıcı deneyimi için breadcrumb ekleyin';
        }

        if ($score === 0) {
            $issues[] = 'Hiç structured data bulunamadı';
            $recommendations[] = 'SEO için structured data ekleyin';
        }

        $this->lastResults = [
            'score' => $score,
            'max_score' => $maxScore,
            'issues' => $issues,
            'recommendations' => $recommendations,
            'details' => [
                'json_ld_count' => count($jsonLdSchemas),
                'microdata_count' => count($microdataSchemas),
                'rdfa_count' => count($rdfaSchemas),
                'schema_types' => $schemaTypes,
                'has_breadcrumbs' => $breadcrumbs,
                'json_ld_schemas' => $jsonLdSchemas,
            ]
        ];

        return $this->lastResults;
    }

    private function getJsonLdSchemas(DOMDocument $dom): array
    {
        $schemas = [];
        $scripts = $dom->getElementsByTagName('script');
        
        foreach ($scripts as $script) {
            if ($script->getAttribute('type') === 'application/ld+json') {
                $json = json_decode($script->textContent, true);
                if ($json) {
                    $schemas[] = $json;
                }
            }
        }
        
        return $schemas;
    }

    private function getMicrodataSchemas(DOMDocument $dom): array
    {
        $schemas = [];
        $elements = $dom->getElementsByTagName('*');
        
        foreach ($elements as $element) {
            $itemType = $element->getAttribute('itemtype');
            if ($itemType) {
                $schemas[] = $itemType;
            }
        }
        
        return $schemas;
    }

    private function getRdfaSchemas(DOMDocument $dom): array
    {
        $schemas = [];
        $elements = $dom->getElementsByTagName('*');
        
        foreach ($elements as $element) {
            $vocab = $element->getAttribute('vocab');
            if ($vocab) {
                $schemas[] = $vocab;
            }
        }
        
        return $schemas;
    }

    private function getSchemaTypes(array $jsonLd, array $microdata, array $rdfa): array
    {
        $types = [];
        
        // Extract types from JSON-LD
        foreach ($jsonLd as $schema) {
            if (isset($schema['@type'])) {
                if (is_array($schema['@type'])) {
                    $types = array_merge($types, $schema['@type']);
                } else {
                    $types[] = $schema['@type'];
                }
            }
        }
        
        // Extract types from microdata
        foreach ($microdata as $itemType) {
            $parts = explode('/', $itemType);
            $types[] = end($parts);
        }
        
        return array_unique($types);
    }

    private function checkBreadcrumbs(DOMDocument $dom): bool
    {
        // Check for breadcrumb navigation
        $breadcrumbSelectors = [
            '.breadcrumb',
            '.breadcrumbs',
            '[itemtype*="BreadcrumbList"]',
            'nav[aria-label="breadcrumb"]'
        ];
        
        foreach ($breadcrumbSelectors as $selector) {
            if ($this->hasElementBySelector($dom, $selector)) {
                return true;
            }
        }
        
        return false;
    }

    private function hasElementBySelector(DOMDocument $dom, string $selector): bool
    {
        // Simplified selector check
        // In a real implementation, you would use a CSS selector library
        if (strpos($selector, '.') === 0) {
            $className = substr($selector, 1);
            $elements = $dom->getElementsByTagName('*');
            foreach ($elements as $element) {
                if (strpos($element->getAttribute('class'), $className) !== false) {
                    return true;
                }
            }
        }
        
        return false;
    }

    public function getLastResults(): array
    {
        return $this->lastResults;
    }
}

