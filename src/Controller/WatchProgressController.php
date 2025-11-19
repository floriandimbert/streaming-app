<?php

namespace App\Controller;

use App\Entity\WatchProgress;
use App\Repository\WatchProgressRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/progress')]
class WatchProgressController extends AbstractController
{
    #[Route('/save', name: 'api_progress_save', methods: ['POST'])]
    public function save(
        Request $request,
        WatchProgressRepository $progressRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$this->getUser()) {
            return $this->json(['error' => 'Vous devez être connecté'], 401);
        }

        $data = json_decode($request->getContent(), true);
        $mediaType = $data['mediaType'] ?? null;
        $tmdbId = $data['tmdbId'] ?? null;
        $seasonNumber = $data['seasonNumber'] ?? null;
        $episodeNumber = $data['episodeNumber'] ?? null;
        $progressSeconds = $data['progressSeconds'] ?? 0;
        $totalSeconds = $data['totalSeconds'] ?? 0;

        if (!$mediaType || !$tmdbId) {
            return $this->json(['error' => 'Paramètres invalides'], 400);
        }

        // Find existing or create new
        $progress = $progressRepository->findByUserAndMedia(
            $this->getUser(),
            $mediaType,
            $tmdbId,
            $seasonNumber,
            $episodeNumber
        );

        if (!$progress) {
            $progress = new WatchProgress();
            $progress->setUser($this->getUser());
            $progress->setMediaType($mediaType);
            $progress->setTmdbId($tmdbId);
            $progress->setSeasonNumber($seasonNumber);
            $progress->setEpisodeNumber($episodeNumber);
        }

        $progress->setProgressSeconds($progressSeconds);
        $progress->setTotalSeconds($totalSeconds);
        $progress->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->persist($progress);
        $entityManager->flush();

        return $this->json([
            'status' => 'saved',
            'progressPercentage' => $progress->getProgressPercentage()
        ]);
    }

    #[Route('/get', name: 'api_progress_get', methods: ['GET'])]
    public function get(
        Request $request,
        WatchProgressRepository $progressRepository
    ): JsonResponse {
        if (!$this->getUser()) {
            return $this->json(['progressSeconds' => 0]);
        }

        $mediaType = $request->query->get('mediaType');
        $tmdbId = $request->query->get('tmdbId');
        $seasonNumber = $request->query->get('seasonNumber');
        $episodeNumber = $request->query->get('episodeNumber');

        if (!$mediaType || !$tmdbId) {
            return $this->json(['error' => 'Paramètres invalides'], 400);
        }

        $progress = $progressRepository->findByUserAndMedia(
            $this->getUser(),
            $mediaType,
            $tmdbId,
            $seasonNumber,
            $episodeNumber
        );

        if (!$progress) {
            return $this->json(['progressSeconds' => 0, 'progressPercentage' => 0]);
        }

        return $this->json([
            'progressSeconds' => $progress->getProgressSeconds(),
            'totalSeconds' => $progress->getTotalSeconds(),
            'progressPercentage' => $progress->getProgressPercentage()
        ]);
    }

    #[Route('/continue-watching', name: 'api_continue_watching', methods: ['GET'])]
    public function continueWatching(
        WatchProgressRepository $progressRepository
    ): JsonResponse {
        if (!$this->getUser()) {
            return $this->json([]);
        }

        $progressList = $progressRepository->getContinueWatching($this->getUser(), 10);

        $result = [];
        foreach ($progressList as $progress) {
            $result[] = [
                'mediaType' => $progress->getMediaType(),
                'tmdbId' => $progress->getTmdbId(),
                'seasonNumber' => $progress->getSeasonNumber(),
                'episodeNumber' => $progress->getEpisodeNumber(),
                'progressPercentage' => $progress->getProgressPercentage(),
                'updatedAt' => $progress->getUpdatedAt()->format('Y-m-d H:i:s')
            ];
        }

        return $this->json($result);
    }
}
