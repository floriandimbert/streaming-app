<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Service spécialisé pour obtenir des sources VF depuis French Stream (UQLOAD)
 * Utilise l'API Python (port 8092) qui scrape french-streaming.tv
 */
class VFSpecializedService
{
    private const COFLIX_PROXY_BASE = 'http://localhost:8092/coflix/proxy';

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        private FrenchStreamBridgeService $frenchStreamBridge,
        private CoflixBridgeService $coflixBridge,
        private TMDBService $tmdbService
    ) {}

    /**
     * Get VF streaming sources for a movie
     * Uses French Stream + Coflix APIs to find UQLOAD/LULUSTREAM sources
     */
    public function getMovieVFSources(int $tmdbId): array
    {
        $this->logger->info("🎬 Getting VF sources for movie TMDB: {$tmdbId}");

        // Get movie title from TMDB
        $movie = $this->tmdbService->getMovieDetails($tmdbId);

        if (!$movie || !isset($movie['title'])) {
            $this->logger->error("❌ Could not fetch movie title from TMDB for ID: {$tmdbId}");
            return [];
        }

        $movieTitle = $movie['title'];
        $this->logger->info("📺 Movie title: {$movieTitle}");

        $allSources = [];

        // Try French Stream first (UQLOAD)
        $this->logger->info("🔍 Trying French Stream...");
        $frenchStreamSources = $this->frenchStreamBridge->searchAndGetVideos($movieTitle);

        if (!empty($frenchStreamSources)) {
            $converted = $this->convertUQLoadSources($frenchStreamSources, 'french-stream');
            $allSources = array_merge($allSources, $converted);
            $this->logger->info("✅ Found " . count($converted) . " French Stream sources");
        } else {
            $this->logger->warning("⚠️ No sources found on French Stream");
        }

        // Try Coflix (UQLOAD + LULUSTREAM)
        $this->logger->info("🔍 Trying Coflix...");
        $coflixSources = $this->coflixBridge->searchAndGetVideos($movieTitle);

        if (!empty($coflixSources)) {
            $converted = $this->convertCoflixSources($coflixSources);
            $allSources = array_merge($allSources, $converted);
            $this->logger->info("✅ Found " . count($converted) . " Coflix sources");
        } else {
            $this->logger->warning("⚠️ No sources found on Coflix");
        }

        if (empty($allSources)) {
            $this->logger->error("❌ No VF sources found on any platform for: {$movieTitle}");
            return [];
        }

        $this->logger->info("✅ Returning total of " . count($allSources) . " VF sources");

        return $allSources;
    }

    /**
     * Get VF streaming sources for a TV episode
     * Uses French Stream + Coflix APIs to find UQLOAD/LULUSTREAM sources
     */
    public function getEpisodeVFSources(int $tmdbId, int $season, int $episode): array
    {
        $this->logger->info("📺 Getting VF sources for episode TMDB: {$tmdbId} S{$season}E{$episode}");

        // Get TV show title from TMDB
        $tvShow = $this->tmdbService->getTVShowDetails($tmdbId);

        if (!$tvShow || !isset($tvShow['name'])) {
            $this->logger->error("❌ Could not fetch TV show title from TMDB for ID: {$tmdbId}");
            return [];
        }

        $showTitle = $tvShow['name'];
        $searchQuery = "{$showTitle} S{$season}E{$episode}";
        $this->logger->info("📺 Search query: {$searchQuery}");

        $allSources = [];

        // Try French Stream first (UQLOAD)
        $this->logger->info("🔍 Trying French Stream...");
        $frenchStreamSources = $this->frenchStreamBridge->searchAndGetVideos($searchQuery);

        if (!empty($frenchStreamSources)) {
            $converted = $this->convertUQLoadSources($frenchStreamSources, 'french-stream');
            $allSources = array_merge($allSources, $converted);
            $this->logger->info("✅ Found " . count($converted) . " French Stream sources");
        } else {
            $this->logger->warning("⚠️ No sources found on French Stream");
        }

        // Try Coflix (UQLOAD + LULUSTREAM)
        $this->logger->info("🔍 Trying Coflix...");
        $coflixSources = $this->coflixBridge->searchAndGetVideos($searchQuery);

        if (!empty($coflixSources)) {
            $converted = $this->convertCoflixSources($coflixSources);
            $allSources = array_merge($allSources, $converted);
            $this->logger->info("✅ Found " . count($converted) . " Coflix sources");
        } else {
            $this->logger->warning("⚠️ No sources found on Coflix");
        }

        if (empty($allSources)) {
            $this->logger->error("❌ No VF sources found on any platform for: {$searchQuery}");
            return [];
        }

        $this->logger->info("✅ Returning total of " . count($allSources) . " VF sources");

        return $allSources;
    }

    /**
     * Convert UQLOAD sources from French Stream API to FloFlix source format
     */
    private function convertUQLoadSources(array $uqloadSources, string $sourceName = 'french-stream'): array
    {
        $sources = [];
        $index = 1;

        foreach ($uqloadSources as $uqSource) {
            $title = $uqSource['title'] ?? 'UQLOAD Source';

            // Detect if VF based on title keywords
            $isVF = $this->detectVF($title);

            // UQLOAD embed player (only working solution)
            $sources[] = [
                'id' => $sourceName . '_uqload_' . $index,
                'name' => 'UQLOAD ' . ($isVF ? '🇫🇷 VF' : 'Source') . ' ' . $index,
                'url' => $uqSource['html_url'] ?? '',
                'priority' => $isVF ? 1 : 5,
                'lang' => $isVF ? 'fr' : 'unknown',
                'vf_detected' => $isVF,
                'quality' => $this->detectQuality($title),
                'ads' => true,
                'info' => $isVF ? 'Source VF TRUEFRENCH trouvée sur ' . ucfirst(str_replace('-', ' ', $sourceName)) : 'Source trouvée sur ' . ucfirst(str_replace('-', ' ', $sourceName)),
                'duration' => $uqSource['duration'] ?? null,
                'size_bytes' => $uqSource['size_in_bytes'] ?? null,
            ];

            $index++;
        }

        return $sources;
    }

    /**
     * Convert Coflix sources (UQLOAD + LULUSTREAM) to FloFlix source format
     */
    private function convertCoflixSources(array $coflixSources): array
    {
        $sources = [];
        $uqloadIndex = 1;
        $luluIndex = 1;
        $genericIndex = 1;

        foreach ($coflixSources as $source) {
            $title = $source['title'] ?? '';
            $host = $source['host'] ?? 'unknown';
            $originalUrl = $source['url'] ?? $source['html_url'] ?? '';

            // Detect if VF (Coflix is VF-focused, so most are VF)
            $isVF = true; // Coflix is a French site, most content is VF

            if ($host === 'uqload') {
                $sources[] = [
                    'id' => 'coflix_uqload_' . $uqloadIndex,
                    'name' => 'UQLOAD 🇫🇷 VF ' . $uqloadIndex . ' (Coflix)',
                    'url' => $originalUrl,
                    'priority' => 2, // Slightly lower priority than French Stream
                    'lang' => 'fr',
                    'vf_detected' => $isVF,
                    'quality' => 'HD',
                    'ads' => true,
                    'info' => 'Source VF trouvée sur Coflix (UQLOAD)',
                ];
                $uqloadIndex++;
            } elseif ($host === 'lulustream') {
                $sources[] = [
                    'id' => 'coflix_lulustream_' . $luluIndex,
                    'name' => 'LULUSTREAM 🇫🇷 VF ' . $luluIndex . ' (Coflix)',
                    'url' => $originalUrl,
                    'priority' => 2,
                    'lang' => 'fr',
                    'vf_detected' => $isVF,
                    'quality' => 'HD',
                    'ads' => true,
                    'info' => 'Source VF trouvée sur Coflix (LULUSTREAM)',
                ];
                $luluIndex++;
            } else {
                $resolved = $this->resolveCoflixNestedSource($originalUrl);

                if ($resolved && $resolved['host'] === 'uqload') {
                    $sources[] = [
                        'id' => 'coflix_uqload_' . $uqloadIndex,
                        'name' => 'UQLOAD 🇫🇷 VF ' . $uqloadIndex . ' (Coflix)',
                        'url' => $resolved['url'],
                        'priority' => 2,
                        'lang' => 'fr',
                        'vf_detected' => $isVF,
                        'quality' => 'HD',
                        'ads' => true,
                        'info' => 'Lecteur Coflix résolu vers UQLOAD',
                    ];
                    $uqloadIndex++;
                    continue;
                }

                if ($resolved && $resolved['host'] === 'lulustream') {
                    $sources[] = [
                        'id' => 'coflix_lulustream_' . $luluIndex,
                        'name' => 'LULUSTREAM 🇫🇷 VF ' . $luluIndex . ' (Coflix)',
                        'url' => $resolved['url'],
                        'priority' => 2,
                        'lang' => 'fr',
                        'vf_detected' => $isVF,
                        'quality' => 'HD',
                        'ads' => true,
                        'info' => 'Lecteur Coflix résolu vers LULUSTREAM',
                    ];
                    $luluIndex++;
                    continue;
                }

                $sanitizedHost = strtoupper(str_replace(['_', '-'], ' ', $host));

                $sources[] = [
                    'id' => 'coflix_' . ($host ?: 'generic') . '_' . $genericIndex,
                    'name' => ($sanitizedHost ?: 'LECTEUR') . ' 🇫🇷 VF ' . $genericIndex . ' (Coflix)',
                    'url' => $this->buildCoflixProxyUrl($originalUrl) ?? $originalUrl,
                    'priority' => 3,
                    'lang' => 'fr',
                    'vf_detected' => $isVF,
                    'quality' => 'HD',
                    'ads' => true,
                    'info' => 'Source VF proxifiée via Coflix (' . ($sanitizedHost ?: 'inconnu') . ')',
                ];

                $genericIndex++;
            }
        }

        return $sources;
    }

    /**
     * Detect if content is VF based on title
     */
    private function detectVF(string $title): bool
    {
        $vfKeywords = [
            'TRUEFRENCH',
            'VFF',
            'VFI',
            'VFQ',
            'VF2',
            'FRENCH',
            'FR'
        ];

        $titleUpper = strtoupper($title);

        foreach ($vfKeywords as $keyword) {
            if (str_contains($titleUpper, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect quality from title
     */
    private function detectQuality(string $title): string
    {
        $titleUpper = strtoupper($title);

        if (str_contains($titleUpper, '2160P') || str_contains($titleUpper, '4K')) {
            return '4K';
        } elseif (str_contains($titleUpper, '1080P')) {
            return '1080p';
        } elseif (str_contains($titleUpper, '720P')) {
            return '720p';
        } elseif (str_contains($titleUpper, 'HDTV') || str_contains($titleUpper, 'WEBRIP') || str_contains($titleUpper, 'WEB-DL')) {
            return 'HD';
        } else {
            return 'SD';
        }
    }

    private function buildCoflixProxyUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        return self::COFLIX_PROXY_BASE . '?url=' . urlencode($url);
    }

    /**
     * Try to resolve nested players (lecteurvideo, etc.) back to UQLOAD/LULUSTREAM
     */
    private function resolveCoflixNestedSource(?string $url): ?array
    {
        if (!$url) {
            return null;
        }

        try {
            $response = $this->httpClient->request('GET', $url, [
                'headers' => [
                    'Referer' => 'https://coflix.bet/',
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119 Safari/537.36',
                ],
                'timeout' => 15,
            ]);

            $html = $response->getContent();
        } catch (\Throwable $e) {
            $this->logger->warning('⚠️ Impossible de résoudre le lecteur Coflix: ' . $e->getMessage());
            return null;
        }

        if (!preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $html, $matches)) {
            return null;
        }

        $iframeSrc = html_entity_decode($matches[1]);
        $host = $this->detectHostFromUrl($iframeSrc);

        return [
            'url' => $iframeSrc,
            'host' => $host,
        ];
    }

    private function detectHostFromUrl(string $url): string
    {
        $lower = strtolower($url);

        if (str_contains($lower, 'uqload')) {
            return 'uqload';
        }

        if (str_contains($lower, 'lulu') || str_contains($lower, 'lulustream')) {
            return 'lulustream';
        }

        return 'unknown';
    }

}

