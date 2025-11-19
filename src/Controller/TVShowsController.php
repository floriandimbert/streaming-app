<?php

namespace App\Controller;

use App\Service\TMDBService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TVShowsController extends AbstractController
{
    public function __construct(
        private TMDBService $tmdbService
    ) {}

    #[Route('/series', name: 'app_tv_shows')]
    public function index(): Response
    {
        // Get TV shows data
        $trending = $this->tmdbService->getTrending('tv', 'week');
        $popular = $this->tmdbService->getPopularTVShows();
        $topRated = $this->tmdbService->getTopRatedTVShows();
        
        // Get first trending TV show for hero banner
        $heroItem = $trending['results'][0] ?? null;

        return $this->render('tv_shows/index.html.twig', [
            'hero' => $heroItem,
            'trending' => $trending['results'] ?? [],
            'popular' => $popular['results'] ?? [],
            'topRated' => $topRated['results'] ?? [],
        ]);
    }
}

