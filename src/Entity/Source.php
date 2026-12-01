<?php

namespace ZumikaSocialWall\Entity;

use Doctrine\ORM\Mapping as ORM;
use ClassKit\Entity\Core\UpdatedGuidEntity;

/**
 * Something a feed collects from (an account, hashtag, page...), copied from the API by the sync task.
 *
 * @ORM\Entity
 * @ORM\Table(name="zumika_sources")
 */
class Source extends UpdatedGuidEntity
{
    /**
     * @ORM\Column(type="string", length=64, nullable=false, unique=true)
     */
    protected string $zumikaId;

    /**
     * @ORM\ManyToOne(targetEntity="Feed")
     * @ORM\JoinColumn(name="feedId", referencedColumnName="id", nullable=false, onDelete="CASCADE")
     */
    protected Feed $feed;

    /**
     * The source type, e.g. instagram_account.
     *
     * @ORM\Column(type="string", length=64, nullable=false)
     */
    protected string $type;

    /**
     * The hashtag, username, URL or ID the source collects.
     *
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    protected ?string $tag = null;

    /**
     * @ORM\Column(type="datetime_immutable", nullable=true)
     */
    protected ?\DateTimeImmutable $lastFetchedAt = null;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    protected ?string $error = null;

    /**
     * Turn an API source into createOrUpdate() data, or null when it has no id.
     * The docs don't give the response shape, so field names are read defensively.
     *
     * @param array<string, mixed> $source
     *
     * @return array{zumikaId: string, type: string, tag: ?string, lastFetchedAt: ?\DateTimeImmutable, error: ?string}|null
     */
    public static function fromApi(array $source): ?array
    {
        if (!isset($source['id']) || !is_scalar($source['id'])) {
            return null;
        }
        $fetched = $source['last_fetched_at'] ?? $source['fetched_at'] ?? null;
        $error = $source['last_error'] ?? $source['error'] ?? null;

        return [
            'zumikaId' => (string) $source['id'],
            'type' => (string) ($source['type'] ?? $source['network'] ?? ''),
            'tag' => isset($source['tag']) && is_scalar($source['tag']) ? (string) $source['tag'] : null,
            'lastFetchedAt' => is_string($fetched) && strtotime($fetched) !== false ? new \DateTimeImmutable($fetched) : null,
            'error' => is_string($error) && $error !== '' ? $error : null,
        ];
    }

    /**
     * Find the source by `zumikaId` (or create one) and overwrite its fields. The caller persists and flushes.
     *
     * @param array{zumikaId: string, type: string, tag: ?string, lastFetchedAt: ?\DateTimeImmutable, error: ?string} $data
     */
    public static function createOrUpdate(Feed $feed, array $data): self
    {
        $source = self::getByColumnAndValue('zumikaId', $data['zumikaId']);
        if (!$source instanceof self) {
            $source = new self();
        }

        return $source->setZumikaId($data['zumikaId'])
            ->setFeed($feed)
            ->setType($data['type'])
            ->setTag($data['tag'])
            ->setLastFetchedAt($data['lastFetchedAt'])
            ->setError($data['error']);
    }

    public function getZumikaId(): string
    {
        return $this->zumikaId;
    }

    public function setZumikaId(string $zumikaId): self
    {
        $this->zumikaId = $zumikaId;

        return $this;
    }

    public function getFeed(): Feed
    {
        return $this->feed;
    }

    public function setFeed(Feed $feed): self
    {
        $this->feed = $feed;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getTag(): ?string
    {
        return $this->tag;
    }

    public function setTag(?string $tag): self
    {
        $this->tag = $tag;

        return $this;
    }

    public function getLastFetchedAt(): ?\DateTimeImmutable
    {
        return $this->lastFetchedAt;
    }

    public function setLastFetchedAt(?\DateTimeImmutable $lastFetchedAt): self
    {
        $this->lastFetchedAt = $lastFetchedAt;

        return $this;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function setError(?string $error): self
    {
        $this->error = $error;

        return $this;
    }
}
