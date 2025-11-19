<?php

namespace App\Repository;

use App\Entity\WatchProgress;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WatchProgress>
 */
class WatchProgressRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WatchProgress::class);
    }

    public function findByUserAndMedia(User $user, string $mediaType, int $tmdbId, ?int $season = null, ?int $episode = null): ?WatchProgress
    {
        $criteria = [
            'user' => $user,
            'mediaType' => $mediaType,
            'tmdbId' => $tmdbId,
        ];

        if ($mediaType === 'tv') {
            $criteria['seasonNumber'] = $season;
            $criteria['episodeNumber'] = $episode;
        }

        return $this->findOneBy($criteria);
    }

    public function getContinueWatching(User $user, int $limit = 10): array
    {
        return $this->createQueryBuilder('wp')
            ->where('wp.user = :user')
            ->andWhere('wp.progressSeconds > 0')
            ->andWhere('wp.progressSeconds < wp.totalSeconds') // Not finished
            ->setParameter('user', $user)
            ->orderBy('wp.updatedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
