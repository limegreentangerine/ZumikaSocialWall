<?php

namespace ZumikaSocialWall\Tests\Entity;

use PHPUnit\Framework\TestCase;
use ZumikaSocialWall\Entity\Post;
use ZumikaSocialWall\Entity\Source;

class FromApiTest extends TestCase
{
    public function testPostMapsEveryField(): void
    {
        $data = Post::fromApi([
            'id' => 42,
            'network' => 'Instagram',
            'url' => 'https://instagram.com/p/x',
            'text' => 'Hello',
            'author' => ['name' => 'Together 28', 'handle' => 'Together28official', 'avatar' => 'https://cdn/a.jpg', 'url' => 'https://instagram.com/t'],
            'media_type' => 'video',
            'image' => 'https://cdn/i.jpg',
            'image_width' => '1080',
            'image_height' => 1350,
            'video' => 'https://cdn/v.mp4',
            'likes' => 32,
            'comments' => 4,
            'views' => '100',
            'posted_at' => '2026-11-30T10:00:00Z',
            'pinned' => true,
            'source_id' => 9,
            'tags' => ['Scotland', ' ', 'Wales'],
        ]);

        $this->assertSame('42', $data['zumikaId']);
        $this->assertSame('9', $data['sourceId']);
        $this->assertSame('instagram', $data['network']);
        $this->assertSame('Together28official', $data['authorHandle']);
        $this->assertSame('video', $data['mediaType']);
        $this->assertSame(1080, $data['imageWidth']);
        $this->assertSame(100, $data['views']);
        $this->assertTrue($data['pinned']);
        $this->assertSame(['Scotland', 'Wales'], $data['tags']);
        $this->assertSame('2026-11-30 10:00', $data['postedAt']->format('Y-m-d H:i'));
    }

    public function testPostDefaultsWhenOptionalFieldsAreMissing(): void
    {
        $data = Post::fromApi(['id' => 'a', 'url' => 'https://x.test', 'media_type' => 'hologram', 'posted_at' => 'not a date']);

        $this->assertSame('', $data['authorName']);
        $this->assertNull($data['authorAvatar']);
        $this->assertNull($data['image']);
        $this->assertSame('none', $data['mediaType']);
        $this->assertSame('other', $data['network']);
        $this->assertSame(0, $data['likes']);
        $this->assertSame([], $data['tags']);
        $this->assertNull($data['sourceId']);
        $this->assertInstanceOf(\DateTimeImmutable::class, $data['postedAt']);
    }

    public function testPostWithoutIdOrUrlIsSkipped(): void
    {
        $this->assertNull(Post::fromApi(['url' => 'https://x.test']));
        $this->assertNull(Post::fromApi(['id' => 1]));
    }

    public function testSourceMapping(): void
    {
        $data = Source::fromApi(['id' => 5, 'type' => 'tiktok_account', 'tag' => '@t28', 'last_fetched_at' => '2026-11-30T09:00:00Z', 'last_error' => '']);

        $this->assertSame('5', $data['zumikaId']);
        $this->assertSame('tiktok_account', $data['type']);
        $this->assertSame('@t28', $data['tag']);
        $this->assertNull($data['error']);
        $this->assertSame('2026-11-30', $data['lastFetchedAt']->format('Y-m-d'));
        $this->assertNull(Source::fromApi(['type' => 'x']));
    }
}
