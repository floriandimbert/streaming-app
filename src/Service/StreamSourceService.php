<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class StreamSourceService
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private VFSpecializedService $vfSpecializedService
    ) {}

    /**
     * Get streaming sources for a movie (VF preferred)
     * VERSION SIMPLIFIÉE - Uniquement les meilleures sources
     */
    public function getMovieSources(int $tmdbId): array
    {
        // Utiliser UNIQUEMENT les sources VF optimisées
        // Plus de doublons, plus de sources qui ne marchent pas
        return $this->vfSpecializedService->getMovieVFSources($tmdbId);
    }

    /**
     * Get streaming sources for a TV episode (VF preferred)
     * VERSION SIMPLIFIÉE - Uniquement les meilleures sources
     */
    public function getEpisodeSources(int $tmdbId, int $season, int $episode): array
    {
        // Utiliser UNIQUEMENT les sources VF optimisées
        // Plus de doublons, plus de sources qui ne marchent pas
        return $this->vfSpecializedService->getEpisodeVFSources($tmdbId, $season, $episode);
    }

    /**
     * Test if a source URL is accessible
     */
    public function testSource(string $url): bool
    {
        try {
            $response = $this->httpClient->request('GET', $url, [
                'max_redirects' => 0,
                'timeout' => 5
            ]);
            
            // If we get a response (even if redirected), the source exists
            return $response->getStatusCode() < 500;
        } catch (\Exception $e) {
            // Source not accessible
            return false;
        }
    }
}

