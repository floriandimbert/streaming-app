<?php

namespace App\Controller;

use App\Service\TMDBService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MovieController extends AbstractController
{
    public function __construct(
        private TMDBService $tmdbService
    ) {}

    #[Route('/movie/{id}', name: 'app_movie_details')]
    public function details(int $id): Response
    {
        $movie = $this->tmdbService->getMovieDetails($id);

        if (empty($movie)) {
            throw $this->createNotFoundException('Movie not found');
        }

        return $this->render('movie/details.html.twig', [
            'movie' => $movie,
            'cast' => array_slice($movie['credits']['cast'] ?? [], 0, 10),
            'similar' => array_slice($movie['similar']['results'] ?? [], 0, 6),
        ]);
    }
}
