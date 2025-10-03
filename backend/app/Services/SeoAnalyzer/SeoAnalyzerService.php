<?php

namespace App\Services\SeoAnalyzer;

use App\Models\Project;
use App\Models\SeoReport;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class SeoAnalyzerService
{
    private $client;
    private $analyzers = [];

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 30,
            'verify' => false,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
            ]
        ]);

        $this->initializeAnalyzers();
    }

    private function initializeAnalyzers()
    {
        $this->analyzers = [
            'meta' => new MetaAnalyzer(),
            'heading' => new HeadingAnalyzer(),
            'content' => new ContentAnalyzer(),
            'url' => new UrlAnalyzer(),
            'image' => new ImageAnalyzer(),
            'technical' => new TechnicalAnalyzer(),
            'schema' => new SchemaAnalyzer(),
            'performance' => new PerformanceAnalyzer(),
            'mobile' => new MobileAnalyzer(),
        ];
    }

    public function analyzeUrl(Project $project, string $url): SeoReport
    {
        try {
            // Fetch the webpage content
            $response = $this->client->get($url);
            $html = $response->getBody()->getContents();
            $statusCode = $response->getStatusCode();

            if ($statusCode !== 200) {
                throw new \Exception("HTTP Error: {$statusCode}");
            }

            // Parse HTML
            $dom = new \DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new \DOMXPath($dom);

            // Run all analyzers
            $results = [];
            $totalScore = 0;
            $maxScore = 0;

            foreach ($this->analyzers as $name => $analyzer) {
                $result = $analyzer->analyze($html, $dom, $xpath, $url);
                $results[$name . '_analysis'] = $result;
                
                $totalScore += $result['score'];
                $maxScore += $result['max_score'];
            }

            // Calculate overall SEO score
            $seoScore = $maxScore > 0 ? round(($totalScore / $maxScore) * 100) : 0;

            // Create SEO report
            $report = SeoReport::create([
                'project_id' => $project->id,
                'url' => $url,
                'seo_score' => $seoScore,
                'meta_analysis' => $results['meta_analysis'],
                'heading_analysis' => $results['heading_analysis'],
                'content_analysis' => $results['content_analysis'],
                'technical_analysis' => $results['technical_analysis'],
                'image_analysis' => $results['image_analysis'],
                'url_analysis' => $results['url_analysis'],
                'schema_analysis' => $results['schema_analysis'],
                'performance_analysis' => $results['performance_analysis'],
                'mobile_analysis' => $results['mobile_analysis'],
            ]);

            Log::info("SEO analysis completed for URL: {$url}, Score: {$seoScore}");

            return $report;

        } catch (RequestException $e) {
            Log::error("Failed to fetch URL {$url}: " . $e->getMessage());
            throw new \Exception("Failed to fetch URL: " . $e->getMessage());
        } catch (\Exception $e) {
            Log::error("SEO analysis failed for URL {$url}: " . $e->getMessage());
            throw $e;
        }
    }

    public function getAnalyzerResults(string $analyzerName): array
    {
        if (!isset($this->analyzers[$analyzerName])) {
            throw new \Exception("Analyzer {$analyzerName} not found");
        }

        return $this->analyzers[$analyzerName]->getLastResults();
    }

    public function getAvailableAnalyzers(): array
    {
        return array_keys($this->analyzers);
    }
}

