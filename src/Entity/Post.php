<?php

namespace ZumikaSocialWall\Entity;

use Doctrine\ORM\Mapping as ORM;
use ClassKit\Entity\Core\UpdatedGuidEntity;

/**
 * An approved Zumika post, copied from the API by the sync task.
 *
 * @ORM\Entity
 * @ORM\Table(
 *      name="zumika_posts",
 *      indexes={
 *          @ORM\Index(name="idx_feed_network", columns={"feedId", "network"}),
 *          @ORM\Index(name="idx_posted_at", columns={"postedAt"}),
 *      }
 * )
 */
class Post extends UpdatedGuidEntity
{
    public const MEDIA_TYPES = ['none', 'image', 'video', 'embed'];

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
     * @ORM\ManyToOne(targetEntity="Source")
     * @ORM\JoinColumn(name="sourceId", referencedColumnName="id", nullable=true, onDelete="SET NULL")
     */
    protected ?Source $source = null;

    /**
     * The network key, e.g. instagram.
     *
     * @ORM\Column(type="string", length=32, nullable=false)
     */
    protected string $network;

    /**
     * @ORM\Column(type="string", length=1024, nullable=false)
     */
    protected string $url;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    protected ?string $text = null;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     */
    protected string $authorName;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     */
    protected string $authorHandle;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    protected ?string $authorAvatar = null;

    /**
     * @ORM\Column(type="string", length=1024, nullable=true)
     */
    protected ?string $authorUrl = null;

    /**
     * none, image, video (playable file in `video`) or embed (player URL in `video`).
     *
     * @ORM\Column(type="string", length=10, nullable=false)
     */
    protected string $mediaType;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    protected ?string $image = null;

    /**
     * @ORM\Column(type="integer", nullable=true)
     */
    protected ?int $imageWidth = null;

    /**
     * @ORM\Column(type="integer", nullable=true)
     */
    protected ?int $imageHeight = null;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    protected ?string $video = null;

    /**
     * @ORM\Column(type="integer", nullable=false, options={"default": 0})
     */
    protected int $likes = 0;

    /**
     * @ORM\Column(type="integer", nullable=false, options={"default": 0})
     */
    protected int $comments = 0;

    /**
     * @ORM\Column(type="integer", nullable=false, options={"default": 0})
     */
    protected int $views = 0;

    /**
     * @ORM\Column(type="datetime_immutable", nullable=false)
     */
    protected \DateTimeImmutable $postedAt;

    /**
     * @ORM\Column(type="boolean", nullable=false, options={"default": false})
     */
    protected bool $pinned = false;

    /**
     * Zumika doesn't send tags yet; the sync stores them as soon as it does.
     * shortcut: tags are a JSON array filtered with LIKE. Move to a Tag entity (ManyToMany) if tag lists get large.
     *
     * @ORM\Column(type="json", nullable=false)
     *
     * @var list<string>
     */
    protected array $tags = [];

    /**
     * Turn an API post into createOrUpdate() data, or null when it lacks an id or link.
     *
     * @param array<string, mixed> $post
     *
     * @return array<string, mixed>|null Keys match this entity's setters, plus `sourceId`
     */
    public static function fromApi(array $post): ?array
    {
        if (!isset($post['id'], $post['url']) || !is_scalar($post['id']) || !is_string($post['url'])) {
            return null;
        }
        $author = is_array($post['author'] ?? null) ? $post['author'] : [];
        $str = static fn($v): ?string => is_string($v) && trim($v) !== '' ? $v : null;
        $int = static fn($v): ?int => is_numeric($v) ? (int) $v : null;
        $postedAt = $str($post['posted_at'] ?? null);
        $mediaType = $post['media_type'] ?? 'none';

        return [
            'zumikaId' => (string) $post['id'],
            'sourceId' => isset($post['source_id']) && is_scalar($post['source_id']) ? (string) $post['source_id'] : null,
            'network' => strtolower($str($post['network'] ?? null) ?? 'other'),
            'url' => $post['url'],
            'text' => $str($post['text'] ?? null),
            'authorName' => $str($author['name'] ?? null) ?? '',
            'authorHandle' => $str($author['handle'] ?? null) ?? '',
            'authorAvatar' => $str($author['avatar'] ?? null),
            'authorUrl' => $str($author['url'] ?? null),
            'mediaType' => in_array($mediaType, self::MEDIA_TYPES, true) ? $mediaType : 'none',
            'image' => $str($post['image'] ?? null),
            'imageWidth' => $int($post['image_width'] ?? null),
            'imageHeight' => $int($post['image_height'] ?? null),
            'video' => $str($post['video'] ?? null),
            'likes' => $int($post['likes'] ?? null) ?? 0,
            'comments' => $int($post['comments'] ?? null) ?? 0,
            'views' => $int($post['views'] ?? null) ?? 0,
            'postedAt' => $postedAt !== null && strtotime($postedAt) !== false ? new \DateTimeImmutable($postedAt) : new \DateTimeImmutable(),
            'pinned' => !empty($post['pinned']),
            'tags' => array_values(array_filter(array_map(static fn($t) => is_scalar($t) ? trim((string) $t) : '', is_array($post['tags'] ?? null) ? $post['tags'] : []))),
        ];
    }

    /**
     * Find the post by `zumikaId` (or create one) and overwrite its fields. The caller persists and flushes.
     *
     * @param array<string, mixed> $data From fromApi(), without `sourceId`
     */
    public static function createOrUpdate(Feed $feed, ?Source $source, array $data): self
    {
        $post = self::getByColumnAndValue('zumikaId', $data['zumikaId']);
        if (!$post instanceof self) {
            $post = new self();
        }
        $post->setFeed($feed)->setSource($source);
        foreach ($data as $field => $value) {
            $post->{'set' . ucfirst($field)}($value);
        }

        return $post;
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

    public function getSource(): ?Source
    {
        return $this->source;
    }

    public function setSource(?Source $source): self
    {
        $this->source = $source;

        return $this;
    }

    public function getNetwork(): string
    {
        return $this->network;
    }

    public function setNetwork(string $network): self
    {
        $this->network = $network;

        return $this;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function setText(?string $text): self
    {
        $this->text = $text;

        return $this;
    }

    public function getAuthorName(): string
    {
        return $this->authorName;
    }

    public function setAuthorName(string $authorName): self
    {
        $this->authorName = $authorName;

        return $this;
    }

    public function getAuthorHandle(): string
    {
        return $this->authorHandle;
    }

    public function setAuthorHandle(string $authorHandle): self
    {
        $this->authorHandle = $authorHandle;

        return $this;
    }

    public function getAuthorAvatar(): ?string
    {
        return $this->authorAvatar;
    }

    public function setAuthorAvatar(?string $authorAvatar): self
    {
        $this->authorAvatar = $authorAvatar;

        return $this;
    }

    public function getAuthorUrl(): ?string
    {
        return $this->authorUrl;
    }

    public function setAuthorUrl(?string $authorUrl): self
    {
        $this->authorUrl = $authorUrl;

        return $this;
    }

    public function getMediaType(): string
    {
        return $this->mediaType;
    }

    public function setMediaType(string $mediaType): self
    {
        $this->mediaType = $mediaType;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;

        return $this;
    }

    public function getImageWidth(): ?int
    {
        return $this->imageWidth;
    }

    public function setImageWidth(?int $imageWidth): self
    {
        $this->imageWidth = $imageWidth;

        return $this;
    }

    public function getImageHeight(): ?int
    {
        return $this->imageHeight;
    }

    public function setImageHeight(?int $imageHeight): self
    {
        $this->imageHeight = $imageHeight;

        return $this;
    }

    public function getVideo(): ?string
    {
        return $this->video;
    }

    public function setVideo(?string $video): self
    {
        $this->video = $video;

        return $this;
    }

    public function getLikes(): int
    {
        return $this->likes;
    }

    public function setLikes(int $likes): self
    {
        $this->likes = $likes;

        return $this;
    }

    public function getComments(): int
    {
        return $this->comments;
    }

    public function setComments(int $comments): self
    {
        $this->comments = $comments;

        return $this;
    }

    public function getViews(): int
    {
        return $this->views;
    }

    public function setViews(int $views): self
    {
        $this->views = $views;

        return $this;
    }

    public function getPostedAt(): \DateTimeImmutable
    {
        return $this->postedAt;
    }

    public function setPostedAt(\DateTimeImmutable $postedAt): self
    {
        $this->postedAt = $postedAt;

        return $this;
    }

    public function getPinned(): bool
    {
        return $this->pinned;
    }

    public function setPinned(bool $pinned): self
    {
        $this->pinned = $pinned;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * @param list<string> $tags
     */
    public function setTags(array $tags): self
    {
        $this->tags = $tags;

        return $this;
    }
}
