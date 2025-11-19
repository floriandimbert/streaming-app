<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Bridge service to communicate with Coflix scraper API (Python/FastAPI on port 8092)
 * This API scrapes coflix.bet to find UQLOAD and LULUSTREAM video sources (VF content)
 */
class CoflixBridgeService
{
    private const API_BASE_URL = 'http://localhost:8092';
    private const SEARCH_TIMEOUT = 15;
    private const GET_VIDEOS_TIMEOUT = 45; // Coflix loads slower than French Stream

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger
    ) {}

    /**
     * Search for media (movies/series) on coflix.bet
     *
     * @param string $query Search term (e.g. "Deadpool", "Tulsa King")
     * @return array Array of search results: [['title' => '...', 'url' => '...', 'type' => 'movie'|'serie', 'image_url' => '...'], ...]
     */
    public function search(string $query): array
    {
        try {
            $this->logger->info("🔍 Searching Coflix for: {$query}");

            $response = $this->httpClient->request('GET', self::API_BASE_URL . '/coflix/search', [
                'query' => ['query' => $query],
                'timeout' => self::SEARCH_TIMEOUT
            ]);

            $data = $response->toArray();
            $results = $data['results'] ?? [];

            $this->logger->info("✅ Coflix search returned " . count($results) . " results");

            return $results;

        } catch (\Exception $e) {
            $this->logger->error("❌ Coflix search failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get video links from a Coflix media page URL
     *
     * @param string $mediaUrl URL from search results (e.g. https://coflix.bet/film/...)
     * @return array Array of video sources: [['title' => '...', 'url' => '...', 'host' => 'uqload'|'lulustream', 'html_url' => '...'], ...]
     */
    public function getVideoLinks(string $mediaUrl): array
    {
        try {
            $this->logger->info("🎬 Getting video links from Coflix: {$mediaUrl}");

            $response = $this->httpClient->request('POST', self::API_BASE_URL . '/coflix/get-videos', [
                'json' => ['media_url' => $mediaUrl],
                'timeout' => self::GET_VIDEOS_TIMEOUT
            ]);

            $data = $response->toArray();
            $results = $data['results'] ?? [];

            $this->logger->info("✅ Found " . count($results) . " Coflix sources (UQLOAD/LULUSTREAM)");

            return $results;

        } catch (\Exception $e) {
            $this->logger->error("❌ Failed to get Coflix video links: " . $e->getMessage());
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
        $cleanQuery = str_replace(['&', '  '], [' ', ' '], $query);
        $cleanQuery = trim($cleanQuery);

        $this->logger->info("🔍 Coflix - Original query: {$query}, Clean query: {$cleanQuery}");

        // Try using the convenience endpoint first
        try {
            $response = $this->httpClient->request('GET', self::API_BASE_URL . '/coflix/search-and-get-videos', [
                'query' => ['query' => $cleanQuery],
                'timeout' => self::GET_VIDEOS_TIMEOUT
            ]);

            $data = $response->toArray();
            $results = $data['results'] ?? [];

            if (!empty($results)) {
                $this->logger->info("✅ Found " . count($results) . " sources via Coflix convenience endpoint");
                return $results;
            }

        } catch (\Exception $e) {
            $this->logger->warning("⚠️ Coflix convenience endpoint failed: " . $e->getMessage());
        }

        // Fallback: search manually
        $searchResults = $this->search($cleanQuery);

        if (empty($searchResults)) {
            $this->logger->warning("⚠️ No Coflix search results for: {$cleanQuery}");

            // Try with just first word(s) if full title fails
            $words = explode(' ', $cleanQuery);
            if (count($words) > 1) {
                $shortQuery = $words[0]; // Just first word
                $this->logger->info("🔄 Retrying Coflix with short query: {$shortQuery}");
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
            $this->logger->error("❌ First Coflix search result has no URL");
            return [];
        }

        $this->logger->info("📺 Using first Coflix result: " . ($firstResult['title'] ?? 'Unknown'));

        return $this->getVideoLinks($mediaUrl);
    }

    /**
     * Check if the Coflix API is available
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
            $this->logger->warning("⚠️ Coflix API not available: " . $e->getMessage());
            return false;
        }
    }
}
