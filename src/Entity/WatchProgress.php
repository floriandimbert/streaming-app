<?php

namespace App\Entity;

use App\Repository\WatchProgressRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WatchProgressRepository::class)]
#[ORM\UniqueConstraint(name: 'user_media_episode_unique', columns: ['user_id', 'media_type', 'tmdb_id', 'season_number', 'episode_number'])]
class WatchProgress
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'watchProgresses')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 10)]
    private ?string $mediaType = null; // 'movie' or 'tv'

    #[ORM\Column]
    private ?int $tmdbId = null;

    #[ORM\Column(nullable: true)]
    private ?int $seasonNumber = null; // For TV shows only

    #[ORM\Column(nullable: true)]
    private ?int $episodeNumber = null; // For TV shows only

    #[ORM\Column]
    private ?int $progressSeconds = null; // Current position in seconds

    #[ORM\Column]
    private ?int $totalSeconds = null; // Total duration in seconds

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getMediaType(): ?string
    {
        return $this->mediaType;
    }

    public function setMediaType(string $mediaType): static
    {
        $this->mediaType = $mediaType;

        return $this;
    }

    public function getTmdbId(): ?int
    {
        return $this->tmdbId;
    }

    public function setTmdbId(int $tmdbId): static
    {
        $this->tmdbId = $tmdbId;

        return $this;
    }

    public function getSeasonNumber(): ?int
    {
        return $this->seasonNumber;
    }

    public function setSeasonNumber(?int $seasonNumber): static
    {
        $this->seasonNumber = $seasonNumber;

        return $this;
    }

    public function getEpisodeNumber(): ?int
    {
        return $this->episodeNumber;
    }

    public function setEpisodeNumber(?int $episodeNumber): static
    {
        $this->episodeNumber = $episodeNumber;

        return $this;
    }

    public function getProgressSeconds(): ?int
    {
        return $this->progressSeconds;
    }

    public function setProgressSeconds(int $progressSeconds): static
    {
        $this->progressSeconds = $progressSeconds;

        return $this;
    }

    public function getTotalSeconds(): ?int
    {
        return $this->totalSeconds;
    }

    public function setTotalSeconds(int $totalSeconds): static
    {
        $this->totalSeconds = $totalSeconds;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /**
     * Get progress percentage (0-100)
     */
    public function getProgressPercentage(): int
    {
        if ($this->totalSeconds === 0) {
            return 0;
        }

        return (int) (($this->progressSeconds / $this->totalSeconds) * 100);
    }
}
