<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class TMDBService
{
    private string $apiKey;
    private string $baseUrl;
    private string $imageBaseUrl;

    public function __construct(
        private HttpClientInterface $httpClient,
        string $tmdbApiKey,
        string $tmdbBaseUrl,
        string $tmdbImageBaseUrl
    ) {
        $this->apiKey = $tmdbApiKey;
        $this->baseUrl = $tmdbBaseUrl;
        $this->imageBaseUrl = $tmdbImageBaseUrl;
    }

    /**
     * Get trending movies/shows
     */
    public function getTrending(string $mediaType = 'all', string $timeWindow = 'week'): array
    {
        return $this->makeRequest("/trending/{$mediaType}/{$timeWindow}");
    }

    /**
     * Get popular movies
     */
    public function getPopularMovies(int $page = 1): array
    {
        return $this->makeRequest('/movie/popular', ['page' => $page]);
    }

    /**
     * Get popular TV shows
     */
    public function getPopularTVShows(int $page = 1): array
    {
        return $this->makeRequest('/tv/popular', ['page' => $page]);
    }

    /**
     * Get movies by genre
     */
    public function getMoviesByGenre(int $genreId, int $page = 1): array
    {
        return $this->makeRequest('/discover/movie', [
            'with_genres' => $genreId,
            'page' => $page
        ]);
    }

    /**
     * Get TV shows by genre
     */
    public function getTVShowsByGenre(int $genreId, int $page = 1): array
    {
        return $this->makeRequest('/discover/tv', [
            'with_genres' => $genreId,
            'page' => $page
        ]);
    }

    /**
     * Search movies and TV shows
     */
    public function search(string $query, int $page = 1): array
    {
        return $this->makeRequest('/search/multi', [
            'query' => $query,
            'page' => $page
        ]);
    }

    /**
     * Get movie details
     */
    public function getMovieDetails(int $movieId): array
    {
        return $this->makeRequest("/movie/{$movieId}", [
            'append_to_response' => 'credits,videos,similar'
        ]);
    }

    /**
     * Get TV show details
     */
    public function getTVShowDetails(int $tvId): array
    {
        return $this->makeRequest("/tv/{$tvId}", [
            'append_to_response' => 'credits,videos,similar'
        ]);
    }

    /**
     * Get TV season details
     */
    public function getSeasonDetails(int $tvId, int $seasonNumber): array
    {
        return $this->makeRequest("/tv/{$tvId}/season/{$seasonNumber}");
    }

    /**
     * Get movie genres
     */
    public function getMovieGenres(): array
    {
        return $this->makeRequest('/genre/movie/list');
    }

    /**
     * Get TV genres
     */
    public function getTVGenres(): array
    {
        return $this->makeRequest('/genre/tv/list');
    }

    /**
     * Get top rated movies
     */
    public function getTopRatedMovies(int $page = 1): array
    {
        return $this->makeRequest('/movie/top_rated', ['page' => $page]);
    }

    /**
     * Get top rated TV shows
     */
    public function getTopRatedTVShows(int $page = 1): array
    {
        return $this->makeRequest('/tv/top_rated', ['page' => $page]);
    }

    /**
     * Discover movies with filters
     */
    public function discoverMovies(array $filters = [], int $page = 1): array
    {
        $params = array_merge($filters, ['page' => $page]);
        return $this->makeRequest('/discover/movie', $params);
    }

    /**
     * Discover TV shows with filters
     */
    public function discoverTVShows(array $filters = [], int $page = 1): array
    {
        $params = array_merge($filters, ['page' => $page]);
        return $this->makeRequest('/discover/tv', $params);
    }

    /**
     * Get image URL
     */
    public function getImageUrl(string $path, string $size = 'original'): string
    {
        if (!$path) {
            return '';
        }
        return $this->imageBaseUrl . '/' . $size . $path;
    }

    /**
     * Get poster URL
     */
    public function getPosterUrl(?string $path, string $size = 'w500'): string
    {
        if (!$path) {
            return '/images/no-poster.png'; // Placeholder
        }
        return $this->getImageUrl($path, $size);
    }

    /**
     * Get backdrop URL
     */
    public function getBackdropUrl(?string $path, string $size = 'original'): string
    {
        if (!$path) {
            return '/images/no-backdrop.png'; // Placeholder
        }
        return $this->getImageUrl($path, $size);
    }

    /**
     * Make API request
     */
    private function makeRequest(string $endpoint, array $params = []): array
    {
        $params['api_key'] = $this->apiKey;
        $params['language'] = 'fr-FR'; // Tout en français

        try {
            $response = $this->httpClient->request('GET', $this->baseUrl . $endpoint, [
                'query' => $params
            ]);

            return $response->toArray();
        } catch (\Exception $e) {
            // Log error and return empty array
            return [];
        }
    }
}
