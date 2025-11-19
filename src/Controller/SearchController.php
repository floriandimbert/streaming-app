<?php

namespace App\Controller;

use App\Service\TMDBService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class SearchController extends AbstractController
{
    public function __construct(
        private TMDBService $tmdbService
    ) {}

    #[Route('/api/search', name: 'app_search_api')]
    public function search(Request $request): JsonResponse
    {
        $query = $request->query->get('q', '');

        if (strlen($query) < 2) {
            return $this->json([
                'results' => []
            ]);
        }

        $results = $this->tmdbService->search($query);

        // Format results for frontend
        $formattedResults = [];
        foreach ($results['results'] ?? [] as $item) {
            $mediaType = $item['media_type'] ?? 'unknown';

            if ($mediaType === 'person') {
                continue; // Skip people in search results
            }

            $formattedResults[] = [
                'id' => $item['id'],
                'title' => $item['title'] ?? $item['name'] ?? 'Unknown',
                'poster' => $this->tmdbService->getPosterUrl($item['poster_path'] ?? null, 'w200'),
                'year' => substr($item['release_date'] ?? $item['first_air_date'] ?? '', 0, 4),
                'mediaType' => $mediaType,
                'rating' => round($item['vote_average'] ?? 0, 1),
            ];
        }

        return $this->json([
            'results' => array_slice($formattedResults, 0, 10)
        ]);
    }
}
