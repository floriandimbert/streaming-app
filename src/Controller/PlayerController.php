<?php

namespace App\Controller;

use App\Service\TMDBService;
use App\Service\StreamSourceService;
use App\Service\LanguageDetectionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PlayerController extends AbstractController
{
    public function __construct(
        private TMDBService $tmdbService,
        private StreamSourceService $streamSourceService,
        private LanguageDetectionService $languageDetectionService
    ) {}

    #[Route('/play/movie/{id}', name: 'app_play_movie')]
    public function playMovie(int $id): Response
    {
        $movie = $this->tmdbService->getMovieDetails($id);

        if (empty($movie)) {
            throw $this->createNotFoundException('Movie not found');
        }

        // Get streaming sources
        $sources = $this->streamSourceService->getMovieSources($id);
        
        // Detect VF sources and prioritize them
        $sources = $this->languageDetectionService->detectVFSources($sources, 'movie');

        return $this->render('player/movie.html.twig', [
            'movie' => $movie,
            'tmdbId' => $id,
            'sources' => $sources,
        ]);
    }

    #[Route('/play/tv/{tvId}/{season}/{episode}', name: 'app_play_episode')]
    public function playEpisode(int $tvId, int $season, int $episode): Response
    {
        $tvShow = $this->tmdbService->getTVShowDetails($tvId);
        $seasonData = $this->tmdbService->getSeasonDetails($tvId, $season);

        if (empty($tvShow) || empty($seasonData)) {
            throw $this->createNotFoundException('TV Show or episode not found');
        }

        // Find specific episode
        $episodeData = null;
        $nextEpisode = null;
        $nextSeason = $season;
        
        foreach ($seasonData['episodes'] ?? [] as $ep) {
            if ($ep['episode_number'] == $episode) {
                $episodeData = $ep;
                // Find next episode in same season
                $currentIndex = array_search($ep, $seasonData['episodes']);
                if ($currentIndex !== false && isset($seasonData['episodes'][$currentIndex + 1])) {
                    $nextEpisode = $seasonData['episodes'][$currentIndex + 1];
                }
                break;
            }
        }
        
        // If no next episode in current season, check next season
        if (!$nextEpisode && isset($tvShow['number_of_seasons']) && $season < $tvShow['number_of_seasons']) {
            $nextSeasonData = $this->tmdbService->getSeasonDetails($tvId, $season + 1);
            if (!empty($nextSeasonData['episodes'])) {
                $nextEpisode = $nextSeasonData['episodes'][0];
                $nextSeason = $season + 1;
            }
        }

        // Get streaming sources
        $sources = $this->streamSourceService->getEpisodeSources($tvId, $season, $episode);
        
        // Detect VF sources and prioritize them
        $sources = $this->languageDetectionService->detectVFSources($sources, 'tv', $season, $episode);

        return $this->render('player/episode.html.twig', [
            'tvShow' => $tvShow,
            'episode' => $episodeData,
            'nextEpisode' => $nextEpisode,
            'nextSeason' => $nextSeason,
            'tmdbId' => $tvId,
            'season' => $season,
            'episodeNumber' => $episode,
            'sources' => $sources,
        ]);
    }
}
