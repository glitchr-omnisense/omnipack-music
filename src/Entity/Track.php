<?php

namespace Base\Music\Entity;

use Base\Database\Attribute\Uploader;
use Base\Music\Repository\TrackRepository;
use Base\Mapping as ORM;
use Base\Video\Entity\Video;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\HttpFoundation\File\File;

/**
 * One recording of a release: its disc and its place, its title - or the
 * work it is (Work) and which movement - its length, the ISRC that names it
 * everywhere, and what the site's player plays for it: the site's own
 * file (sample) first - an excerpt, or the whole track (whole) - else a
 * catalogue's 30 seconds (previewUrl). plays counts the times the site's
 * player played it (TrackRepository::countPlay()).
 * The peaks are the excerpt's waveform, computed once (Service\Peaks,
 * `music:peaks`) and drawn by player.js with no decoding in the browser.
 */
#[ORM\Entity(repositoryClass: TrackRepository::class)]
#[ORM\Table(name: 'music_track')]
#[ORM\Index(columns: ['isrc'], name: 'music_track_isrc_idx')]
class Track
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected $id;

    #[ORM\ManyToOne(targetEntity: Release::class, inversedBy: 'tracks')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    protected ?Release $release = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    protected ?int $position = null;

    #[ORM\Column(type: 'integer')]
    protected int $disc = 1;

    #[ORM\Column(length: 255, nullable: true)]
    protected ?string $title = null;

    /** The work of the repertoire this track is (a movement of). */
    #[ORM\ManyToOne(targetEntity: Work::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    protected ?Work $work = null;

    /** "II. Andante con moto". */
    #[ORM\Column(length: 255, nullable: true)]
    protected ?string $movement = null;

    /** Seconds. */
    #[ORM\Column(type: 'integer', nullable: true)]
    protected ?int $duration = null;

    #[ORM\Column(length: 12, nullable: true)]
    protected ?string $isrc = null;

    /** A catalogue's 30 s preview (iTunes'), filled by Service\Importer. */
    #[ORM\Column(length: 500, nullable: true)]
    protected ?string $previewUrl = null;

    /** The site's own file: an upload, played before any preview. */
    #[ORM\Column(type: 'text', nullable: true)]
    #[Uploader(max_size: '64MB', mime_types: ['audio/*'])]
    protected $sample = null;

    /** The file is the whole track, not an excerpt of it. */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    protected bool $whole = false;

    /** How many times the site's player played it. */
    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    protected int $plays = 0;

    /** @var list<float>|null ~200 values in 0..1: the static waveform of the excerpt */
    #[ORM\Column(type: 'json', nullable: true)]
    protected ?array $peaks = null;

    /** Who plays on this track alone, when it is not the release's performers. */
    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $performers = null;

    /**
     * The day it can be heard: a single out before its album (that day or
     * earlier), or a track kept for the album's day (later). Empty: when its
     * release is out.
     */
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    protected ?\DateTimeImmutable $availableFrom = null;

    /** @var list<string>|null ISO 3166 countries ("DE", "JP") where it is not played: the rights stop there. */
    #[ORM\Column(type: 'json', nullable: true)]
    protected ?array $blockedIn = null;

    // Its films (omnipack/video's, suggested): mapped only where that package is installed.
    use TrackVideos;

    public function __construct()
    {
        $this->videos = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->getDisplayTitle();
    }

    public function getId(): ?int { return $this->id; }

    public function getRelease(): ?Release { return $this->release; }
    public function setRelease(?Release $release): self { $this->release = $release; return $this; }

    public function getPosition(): ?int { return $this->position; }
    public function setPosition(?int $position): self { $this->position = $position; return $this; }

    public function getDisc(): int { return $this->disc; }
    public function setDisc(?int $disc): self { $this->disc = max(1, (int) $disc); return $this; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(?string $title): self { $this->title = $title ?: null; return $this; }

    public function getWork(): ?Work { return $this->work; }
    public function setWork(?Work $work): self { $this->work = $work; return $this; }

    public function getMovement(): ?string { return $this->movement; }
    public function setMovement(?string $movement): self { $this->movement = $movement ?: null; return $this; }

    /** What the list shows: the title typed, else the work and its movement. */
    public function getDisplayTitle(): string
    {
        if (null !== $this->title && '' !== $this->title) {
            return $this->title;
        }
        $parts = array_filter([$this->work ? (string) $this->work : null, $this->movement]);

        return $parts ? implode(' – ', $parts) : '';
    }

    public function getDuration(): ?int { return $this->duration; }
    public function setDuration(?int $duration): self { $this->duration = null !== $duration && $duration > 0 ? $duration : null; return $this; }

    /** "4:07", "1:02:45"; "" without a duration. */
    public function getDurationText(): string
    {
        return self::formatDuration($this->duration);
    }

    /** Seconds as a sleeve prints them: m:ss, h:mm:ss from an hour on. */
    public static function formatDuration(null|int|float $seconds): string
    {
        if (null === $seconds || $seconds < 0) {
            return '';
        }
        $seconds = (int) round($seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $seconds % 60)
            : sprintf('%d:%02d', $minutes, $seconds % 60);
    }

    public function getIsrc(): ?string { return $this->isrc; }
    public function setIsrc(?string $isrc): self
    {
        $isrc = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $isrc) ?? '');
        $this->isrc = '' !== $isrc ? substr($isrc, 0, 12) : null;

        return $this;
    }

    public function getPreviewUrl(): ?string { return $this->previewUrl; }
    public function setPreviewUrl(?string $previewUrl): self { $this->previewUrl = $previewUrl ?: null; return $this; }

    public function getSample(): ?string { return Uploader::getPublic($this, 'sample'); }
    public function getSampleFile(): ?File { return Uploader::get($this, 'sample'); }
    /**
     * The file's address on the site ("/uploads/..."), what the player loads: the upload's own path is the file's
     * on disk (/srv/app/public/uploads/...), which no browser can load.
     */
    public function getSampleUrl(): ?string
    {
        $path = $this->hasSample() ? $this->getSample() : null;
        if (null === $path || '' === $path) {
            return null;
        }
        $public = strpos($path, '/public/');

        return false !== $public ? substr($path, $public + \strlen('/public')) : $path;
    }
    public function setSample($sample): self
    {
        // Another excerpt (a new upload) or none any more: the waveform goes with it.
        if ($sample instanceof File || null === $sample || '' === $sample || [] === $sample) {
            $this->peaks = null;
        }
        $this->sample = $sample;

        return $this;
    }

    public function hasSample(): bool { return null !== $this->sample && '' !== $this->sample && [] !== $this->sample; }

    /** The site plays the track from its first note to its last: a file of its own, said to be whole. */
    public function isWhole(): bool { return $this->whole && $this->hasSample(); }
    public function setWhole(?bool $whole): self { $this->whole = (bool) $whole; return $this; }

    public function getPlays(): int { return $this->plays; }

    /** Something an <audio> can play: the site's excerpt or a catalogue's preview. */
    public function hasAudio(): bool
    {
        return $this->hasSample() || null !== $this->previewUrl;
    }

    /** @return list<float>|null */
    public function getPeaks(): ?array { return $this->peaks; }

    /** @param list<float>|null $peaks */
    public function setPeaks(?array $peaks): self
    {
        $this->peaks = $peaks ? array_values(array_map(static fn ($peak) => round(max(0.0, min(1.0, (float) $peak)), 3), $peaks)) : null;

        return $this;
    }

    public function getPerformers(): ?string { return $this->performers; }

    /** @return Collection<int, Video> */
    public function getVideos(): Collection { return $this->videos; }

    public function addVideo(Video $video): self
    {
        if (!$this->videos->contains($video)) {
            $this->videos->add($video);
        }

        return $this;
    }

    public function removeVideo(Video $video): self
    {
        $this->videos->removeElement($video);

        return $this;
    }
    public function setPerformers(?string $performers): self { $this->performers = $performers ?: null; return $this; }

    public function getAvailableFrom(): ?\DateTimeImmutable { return $this->availableFrom; }
    public function setAvailableFrom(?\DateTimeInterface $availableFrom): self
    {
        $this->availableFrom = null !== $availableFrom ? \DateTimeImmutable::createFromInterface($availableFrom)->setTime(0, 0) : null;

        return $this;
    }

    /**
     * Whether it can be heard on $day: from its own date when it has one (a
     * single before its album), else once its release is out.
     */
    public function isOutOn(\DateTimeInterface $day): bool
    {
        if (null !== $this->availableFrom) {
            return $this->availableFrom <= $day;
        }

        return null === $this->release || $this->release->isOut();
    }

    /** The day it will be heard, when that is not yet: its own, else its release's. */
    public function getOutDate(): ?\DateTimeInterface
    {
        return $this->availableFrom ?? $this->release?->getReleasedAt();
    }

    /** @return list<string> */
    public function getBlockedIn(): array { return $this->blockedIn ?? []; }

    /** @param iterable<string>|null $countries */
    public function setBlockedIn(?iterable $countries): self
    {
        $codes = [];
        foreach ($countries ?? [] as $country) {
            $code = strtoupper(trim((string) $country));
            if (preg_match('/^[A-Z]{2}$/', $code)) {
                $codes[$code] = $code;
            }
        }
        sort($codes);
        $this->blockedIn = $codes ? array_values($codes) : null;

        return $this;
    }

    public function isBlockedIn(?string $country): bool
    {
        return null !== $country && \in_array(strtoupper($country), $this->getBlockedIn(), true);
    }
}
