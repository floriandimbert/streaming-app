<?php

namespace App\Controller;

use App\Service\TMDBService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class TVShowController extends AbstractController
{
    public function __construct(
        private TMDBService $tmdbService
    ) {}

    #[Route('/tv/{id}', name: 'app_tv_details')]
    public function details(int $id, Request $request): Response
    {
        $tvShow = $this->tmdbService->getTVShowDetails($id);

        if (empty($tvShow)) {
            throw $this->createNotFoundException('TV Show not found');
        }

        // Get selected season (default to season 1)
        $selectedSeason = $request->query->getInt('season', 1);

        // Get season details
        $season = null;
        if ($selectedSeason > 0) {
            $season = $this->tmdbService->getSeasonDetails($id, $selectedSeason);
        }

        return $this->render('tv/details.html.twig', [
            'tvShow' => $tvShow,
            'selectedSeason' => $selectedSeason,
            'season' => $season,
            'cast' => array_slice($tvShow['credits']['cast'] ?? [], 0, 10),
            'similar' => array_slice($tvShow['similar']['results'] ?? [], 0, 6),
        ]);
    }
}
