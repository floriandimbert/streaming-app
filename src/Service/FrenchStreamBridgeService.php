<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Bridge service to communicate with French Stream API (Python/FastAPI running on port 8092)
 * This API scrapes french-streaming.tv to find UQLOAD video sources (VF content)
 */
class FrenchStreamBridgeService
{
    private const API_BASE_URL = 'http://localhost:8092';
    private const SEARCH_TIMEOUT = 10;
    private const GET_VIDEOS_TIMEOUT = 30;

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger
    ) {}

    /**
     * Search for media (movies/series) on french-streaming.tv
     *
     * @param string $query Search term (e.g. "Deadpool", "Tulsa King")
     * @return array Array of search results: [['title' => '...', 'url' => '...', 'image_url' => '...'], ...]
     */
    public function search(string $query): array
    {
        try {
            $this->logger->info("🔍 Searching French Stream for: {$query}");

            $response = $this->httpClient->request('GET', self::API_BASE_URL . '/search', [
                'query' => ['query' => $query],
                'timeout' => self::SEARCH_TIMEOUT
            ]);

            $data = $response->toArray();
            $results = $data['results'] ?? [];

            $this->logger->info("✅ French Stream search returned " . count($results) . " results");

            return $results;

        } catch (\Exception $e) {
            $this->logger->error("❌ French Stream search failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get UQLOAD video links from a French Stream media page URL
     *
     * @param string $mediaUrl URL from search results (e.g. https://www.french-streaming.tv/film/...)
     * @return array Array of video sources: [['title' => '...', 'url' => '...', 'html_url' => '...', 'duration' => '...'], ...]
     */
    public function getVideoLinks(string $mediaUrl): array
    {
        try {
            $this->logger->info("🎬 Getting video links from: {$mediaUrl}");

            $response = $this->httpClient->request('POST', self::API_BASE_URL . '/get-videos', [
                'json' => ['media_url' => $mediaUrl],
                'timeout' => self::GET_VIDEOS_TIMEOUT
            ]);

            $data = $response->toArray();
            $results = $data['results'] ?? [];

            $this->logger->info("✅ Found " . count($results) . " UQLOAD sources");

            return $results;

        } catch (\Exception $e) {
            $this->logger->error("❌ Failed to get video links: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Search and get video links in one call (convenience method)
     * Returns the first search result's video links
     *
     * @param string $query Search term
     * @return array Array of video sources from the first search result
     */
    public function searchAndGetVideos(string $query): array
    {
        // Clean query for better search results
        // Remove & and special characters that might break search
        $cleanQuery = str_replace(['&', '  '], [' ', ' '], $query);
        $cleanQuery = trim($cleanQuery);

        $this->logger->info("🔍 Original query: {$query}, Clean query: {$cleanQuery}");

        $searchResults = $this->search($cleanQuery);

        if (empty($searchResults)) {
            $this->logger->warning("⚠️ No search results for: {$cleanQuery}");

            // Try with just first word(s) if full title fails
            $words = explode(' ', $cleanQuery);
            if (count($words) > 1) {
                $shortQuery = $words[0]; // Just first word
                $this->logger->info("🔄 Retrying with short query: {$shortQuery}");
                $searchResults = $this->search($shortQuery);
            }

            if (empty($searchResults)) {
                return [];
            }
        }

        // Get videos from first result
        $firstResult = $searchResults[0];
        $mediaUrl = $firstResult['url'] ?? null;

        if (!$mediaUrl) {
            $this->logger->error("❌ First search result has no URL");
            return [];
        }

        $this->logger->info("📺 Using first result: " . ($firstResult['title'] ?? 'Unknown'));

        return $this->getVideoLinks($mediaUrl);
    }

    /**
     * Check if the French Stream API is available
     *
     * @return bool True if API is responsive
     */
    public function isApiAvailable(): bool
    {
        try {
            $response = $this->httpClient->request('GET', self::API_BASE_URL . '/docs', [
                'timeout' => 2
            ]);

            return $response->getStatusCode() === 200;

        } catch (\Exception $e) {
            $this->logger->warning("⚠️ French Stream API not available: " . $e->getMessage());
            return false;
        }
    }
}
