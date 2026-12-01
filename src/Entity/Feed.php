<?php

namespace ZumikaSocialWall\Entity;

use Doctrine\ORM\Mapping as ORM;
use ClassKit\Entity\Core\UpdatedGuidEntity;

/**
 * A Zumika feed, copied from the API by the sync task.
 *
 * @ORM\Entity
 * @ORM\Table(name="zumika_feeds")
 */
class Feed extends UpdatedGuidEntity
{
    /**
     * @ORM\Column(type="string", length=64, nullable=false, unique=true)
     */
    protected string $zumikaId;

    /**
     * The key blocks store to pick a feed.
     *
     * @ORM\Column(type="string", length=64, nullable=false, unique=true)
     */
    protected string $publicKey;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     */
    protected string $name;

    /**
     * Find the feed by `zumikaId` (or create one) and overwrite its fields. The caller persists and flushes.
     *
     * @param array{id: string, key: string, name: string} $data A feed from Zumika::getFeeds()
     */
    public static function createOrUpdate(array $data): self
    {
        $feed = self::getByColumnAndValue('zumikaId', $data['id']);
        if (!$feed instanceof self) {
            $feed = new self();
        }

        return $feed->setZumikaId($data['id'])->setPublicKey($data['key'])->setName($data['name']);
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

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }

    public function setPublicKey(string $publicKey): self
    {
        $this->publicKey = $publicKey;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }
}
