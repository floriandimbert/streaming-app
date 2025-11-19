<?php

namespace App\Controller;

use App\Entity\Favorite;
use App\Repository\FavoriteRepository;
use App\Service\TMDBService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FavoriteController extends AbstractController
{
    #[Route('/favorites', name: 'app_favorites')]
    public function list(FavoriteRepository $favoriteRepository, TMDBService $tmdbService): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        $favorites = $favoriteRepository->findBy(['user' => $this->getUser()], ['createdAt' => 'DESC']);

        $favoriteItems = [];
        foreach ($favorites as $favorite) {
            $tmdbData = null;

            if ($favorite->getMediaType() === 'movie') {
                $tmdbData = $tmdbService->getMovieDetails($favorite->getTmdbId());
            } else {
                $tmdbData = $tmdbService->getTVShowDetails($favorite->getTmdbId());
            }

            if ($tmdbData) {
                $favoriteItems[] = [
                    'item' => $tmdbData,
                    'mediaType' => $favorite->getMediaType(),
                ];
            }
        }

        return $this->render('favorite/list.html.twig', [
            'favorites' => $favoriteItems,
        ]);
    }

    #[Route('/api/favorite/toggle', name: 'api_favorite_toggle', methods: ['POST'])]
    public function toggle(
        Request $request,
        FavoriteRepository $favoriteRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$this->getUser()) {
            return $this->json(['error' => 'Vous devez être connecté'], 401);
        }

        $data = json_decode($request->getContent(), true);
        $mediaType = $data['mediaType'] ?? null;
        $tmdbId = $data['tmdbId'] ?? null;

        if (!$mediaType || !$tmdbId) {
            return $this->json(['error' => 'Paramètres invalides'], 400);
        }

        $existing = $favoriteRepository->findByUserAndMedia($this->getUser(), $mediaType, $tmdbId);

        if ($existing) {
            // Remove from favorites
            $entityManager->remove($existing);
            $entityManager->flush();

            return $this->json(['status' => 'removed', 'isFavorite' => false]);
        } else {
            // Add to favorites
            $favorite = new Favorite();
            $favorite->setUser($this->getUser());
            $favorite->setMediaType($mediaType);
            $favorite->setTmdbId($tmdbId);

            $entityManager->persist($favorite);
            $entityManager->flush();

            return $this->json(['status' => 'added', 'isFavorite' => true]);
        }
    }

    #[Route('/api/favorite/check', name: 'api_favorite_check', methods: ['GET'])]
    public function check(
        Request $request,
        FavoriteRepository $favoriteRepository
    ): JsonResponse {
        if (!$this->getUser()) {
            return $this->json(['isFavorite' => false]);
        }

        $mediaType = $request->query->get('mediaType');
        $tmdbId = $request->query->get('tmdbId');

        if (!$mediaType || !$tmdbId) {
            return $this->json(['error' => 'Paramètres invalides'], 400);
        }

        $favorite = $favoriteRepository->findByUserAndMedia($this->getUser(), $mediaType, $tmdbId);

        return $this->json(['isFavorite' => $favorite !== null]);
    }
}
