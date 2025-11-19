<?php

namespace App\Repository;

use App\Entity\Favorite;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Favorite>
 */
class FavoriteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Favorite::class);
    }

    public function findByUserAndMedia(User $user, string $mediaType, int $tmdbId): ?Favorite
    {
        return $this->findOneBy([
            'user' => $user,
            'mediaType' => $mediaType,
            'tmdbId' => $tmdbId,
        ]);
    }

    public function getFavoriteIds(User $user, string $mediaType): array
    {
        $favorites = $this->findBy([
            'user' => $user,
            'mediaType' => $mediaType,
        ]);

        return array_map(fn($fav) => $fav->getTmdbId(), $favorites);
    }
}
