<?php

namespace App\Controller;

use App\Service\TMDBService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AnimeController extends AbstractController
{
    public function __construct(
        private TMDBService $tmdbService
    ) {}

    #[Route('/anime', name: 'app_anime')]
    public function index(): Response
    {
        // Anime genre ID in TMDB is usually 16
        $animeGenreId = 16;
        
        // Get anime movies and TV shows
        $animeMovies = $this->tmdbService->getMoviesByGenre($animeGenreId);
        $animeTVShows = $this->tmdbService->getTVShowsByGenre($animeGenreId);
        
        // Get top rated anime
        $topRatedMovies = $this->tmdbService->getTopRatedMovies();
        $topRatedTVShows = $this->tmdbService->getTopRatedTVShows();
        
        // Filter top rated to get anime (genre 16)
        $topRatedAnime = [];
        foreach (array_merge($topRatedMovies['results'] ?? [], $topRatedTVShows['results'] ?? []) as $item) {
            $genres = $item['genre_ids'] ?? [];
            if (in_array($animeGenreId, $genres)) {
                $topRatedAnime[] = $item;
            }
        }
        
        // Get first anime for hero banner
        $heroItem = $animeMovies['results'][0] ?? $animeTVShows['results'][0] ?? null;

        return $this->render('anime/index.html.twig', [
            'hero' => $heroItem,
            'animeMovies' => $animeMovies['results'] ?? [],
            'animeTVShows' => $animeTVShows['results'] ?? [],
            'topRated' => array_slice($topRatedAnime, 0, 20),
        ]);
    }
}

