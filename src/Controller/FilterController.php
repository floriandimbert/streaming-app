<?php

namespace App\Controller;

use App\Service\TMDBService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FilterController extends AbstractController
{
    public function __construct(
        private TMDBService $tmdbService
    ) {}

    #[Route('/filtres', name: 'app_filters')]
    public function filters(Request $request): Response
    {
        $movieGenres = $this->tmdbService->getMovieGenres();
        $tvGenres = $this->tmdbService->getTVGenres();
        
        // Get filter parameters
        $mediaType = $request->query->get('type', 'movie'); // 'movie' or 'tv'
        
        // Safely get genre ID
        $genreValue = $request->query->get('genre', '0');
        $genreId = is_numeric($genreValue) ? (int) $genreValue : 0;
        
        // Safely get year
        $yearValue = $request->query->get('year', '');
        $year = !empty($yearValue) && is_numeric($yearValue) ? (int) $yearValue : 0;
        
        $minRating = $request->query->get('rating', '');
        $sortBy = $request->query->get('sort', 'popularity.desc');
        
        // Get current page (default to 1)
        $pageValue = $request->query->get('page', '1');
        $currentPage = is_numeric($pageValue) && $pageValue > 0 ? (int) $pageValue : 1;
        
        $results = [];
        $filters = [];
        $hasApplied = $request->query->has('apply') || $currentPage > 1;
        
        if ($hasApplied) {
            // Build filters array
            if ($genreId > 0) {
                $filters['with_genres'] = $genreId;
            }
            
            if ($year > 0) {
                if ($mediaType === 'movie') {
                    $filters['primary_release_year'] = $year;
                } else {
                    $filters['first_air_date_year'] = $year;
                }
            }
            
            if ($minRating !== '') {
                $filters['vote_average.gte'] = (float)$minRating;
            }
            
            // Apply sort
            $filters['sort_by'] = $sortBy;
            
            // Get results with pagination
            if ($mediaType === 'movie') {
                $results = $this->tmdbService->discoverMovies($filters, $currentPage);
            } else {
                $results = $this->tmdbService->discoverTVShows($filters, $currentPage);
            }
        }
        
        $totalPages = $results['total_pages'] ?? 1;
        $totalResults = $results['total_results'] ?? 0;
        
        return $this->render('filters/index.html.twig', [
            'movieGenres' => $movieGenres['genres'] ?? [],
            'tvGenres' => $tvGenres['genres'] ?? [],
            'mediaType' => $mediaType,
            'selectedGenre' => $genreId,
            'selectedYear' => $year,
            'selectedRating' => $minRating,
            'selectedSort' => $sortBy,
            'results' => $results['results'] ?? [],
            'totalResults' => $totalResults,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'hasApplied' => $hasApplied,
        ]);
    }
}

