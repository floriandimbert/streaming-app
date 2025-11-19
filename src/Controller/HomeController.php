<?php

namespace App\Controller;

use App\Repository\WatchProgressRepository;
use App\Service\TMDBService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    public function __construct(
        private TMDBService $tmdbService
    ) {}

    #[Route('/', name: 'app_home')]
    public function index(WatchProgressRepository $progressRepository): Response
    {
        // Get data for homepage - mix of everything
        $trending = $this->tmdbService->getTrending('all', 'week');
        $popularMovies = $this->tmdbService->getPopularMovies();
        $popularTVShows = $this->tmdbService->getPopularTVShows();
        $topRatedMovies = $this->tmdbService->getTopRatedMovies();
        $topRatedTVShows = $this->tmdbService->getTopRatedTVShows();
        
        // Get some anime (genre 16)
        $animeGenreId = 16;
        $animeMovies = $this->tmdbService->getMoviesByGenre($animeGenreId, 1);
        $animeTVShows = $this->tmdbService->getTVShowsByGenre($animeGenreId, 1);
        
        $movieGenres = $this->tmdbService->getMovieGenres();

        // Get first trending item for hero banner
        $heroItem = $trending['results'][0] ?? null;

        // Get continue watching items for logged in users
        $continueWatching = [];
        if ($this->getUser()) {
            $progressList = $progressRepository->getContinueWatching($this->getUser(), 10);

            foreach ($progressList as $progress) {
                $tmdbData = null;

                if ($progress->getMediaType() === 'movie') {
                    $tmdbData = $this->tmdbService->getMovieDetails($progress->getTmdbId());
                } else {
                    $tmdbData = $this->tmdbService->getTVShowDetails($progress->getTmdbId());
                }

                if ($tmdbData) {
                    $continueWatching[] = [
                        'item' => $tmdbData,
                        'mediaType' => $progress->getMediaType(),
                        'progressPercentage' => $progress->getProgressPercentage(),
                        'seasonNumber' => $progress->getSeasonNumber(),
                        'episodeNumber' => $progress->getEpisodeNumber(),
                    ];
                }
            }
        }

        return $this->render('home/index.html.twig', [
            'hero' => $heroItem,
            'continueWatching' => $continueWatching,
            'trending' => $trending['results'] ?? [],
            'popularMovies' => array_slice($popularMovies['results'] ?? [], 0, 10),
            'popularTVShows' => array_slice($popularTVShows['results'] ?? [], 0, 10),
            'topRatedMovies' => array_slice($topRatedMovies['results'] ?? [], 0, 10),
            'topRatedTVShows' => array_slice($topRatedTVShows['results'] ?? [], 0, 10),
            'animeMovies' => array_slice($animeMovies['results'] ?? [], 0, 10),
            'animeTVShows' => array_slice($animeTVShows['results'] ?? [], 0, 10),
            'genres' => $movieGenres['genres'] ?? [],
        ]);
    }
}
