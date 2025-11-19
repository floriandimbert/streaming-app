<?php

namespace App\Controller;

use App\Service\TMDBService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MoviesController extends AbstractController
{
    public function __construct(
        private TMDBService $tmdbService
    ) {}

    #[Route('/films', name: 'app_movies')]
    public function index(): Response
    {
        // Get movies data
        $trending = $this->tmdbService->getTrending('movie', 'week');
        $popular = $this->tmdbService->getPopularMovies();
        $topRated = $this->tmdbService->getTopRatedMovies();
        
        // Get first trending movie for hero banner
        $heroItem = $trending['results'][0] ?? null;

        return $this->render('movies/index.html.twig', [
            'hero' => $heroItem,
            'trending' => $trending['results'] ?? [],
            'popular' => $popular['results'] ?? [],
            'topRated' => $topRated['results'] ?? [],
        ]);
    }
}

