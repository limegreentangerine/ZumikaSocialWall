<?php

namespace ZumikaSocialWall\Tests\Command;

use Monolog\Logger;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Doctrine\DBAL\DriverManager;
use Monolog\Handler\TestHandler;
use Doctrine\ORM\EntityManagerInterface;
use ZumikaSocialWall\Command\SyncFeedsCommandHandler;

/**
 * Runs prune() and pruneFeed() against in-memory SQLite tables with the columns it touches.
 */
class PruneTest extends TestCase
{
    private Connection $conn;

    private SyncFeedsCommandHandler $handler;

    /**
     * One feed per key, each with one source and the given number of posts. Row ids are derived from the feed's zumikaId.
     *
     * @param array<string, int> $postsPerFeed
     */
    private function seed(array $postsPerFeed): void
    {
        foreach ($postsPerFeed as $zumikaId => $count) {
            $feedId = "{$zumikaId}-f";
            $this->conn->insert('zumika_feeds', ['id' => $feedId, 'zumikaId' => $zumikaId]);
            $this->conn->insert('zumika_sources', ['id' => "{$zumikaId}-s", 'zumikaId' => "{$zumikaId}-s", 'feedId' => $feedId]);
            for ($i = 0; $i < $count; $i++) {
                $this->conn->insert('zumika_posts', ['id' => "{$zumikaId}-p{$i}", 'zumikaId' => "{$zumikaId}-p{$i}", 'feedId' => $feedId]);
            }
        }
    }

    /**
     * @param list<string> $feedIds
     */
    private function prune(array $feedIds): int
    {
        return (fn() => $this->prune($feedIds))->call($this->handler);
    }

    /**
     * @param list<string>      $sourceIds
     * @param list<string>|null $postIds
     */
    private function pruneFeed(string $feedId, array $sourceIds, ?array $postIds): int
    {
        return (fn() => $this->pruneFeed($feedId, $sourceIds, $postIds))->call($this->handler);
    }

    /**
     * @return list<string>
     */
    private function column(string $sql): array
    {
        return $this->conn->executeQuery($sql)->fetchFirstColumn();
    }

    public function testRemovesOnlyFeedsThatNoLongerExistWithTheirPostsAndSources(): void
    {
        $this->seed(['kept' => 2, 'gone' => 3, 'also-gone' => 1]);

        $removed = $this->prune(['kept']);

        $this->assertSame(4, $removed);
        $this->assertSame(['kept'], $this->column('SELECT zumikaId FROM zumika_feeds'));
        $this->assertSame(['kept-p0', 'kept-p1'], $this->column('SELECT id FROM zumika_posts ORDER BY id'));
        $this->assertSame(['kept-s'], $this->column('SELECT id FROM zumika_sources'));
    }

    public function testKeepsEverythingWhenEveryFeedStillExists(): void
    {
        $this->seed(['a' => 2, 'b' => 1]);

        $this->assertSame(0, $this->prune(['a', 'b', 'new-feed-not-stored-yet']));
        $this->assertCount(3, $this->column('SELECT id FROM zumika_posts'));
    }

    public function testWorkspaceWithNoFeedsClearsEverything(): void
    {
        $this->seed(['a' => 2, 'b' => 1]);

        $this->assertSame(3, $this->prune([]));
        $this->assertSame([], $this->column('SELECT id FROM zumika_feeds'));
        $this->assertSame([], $this->column('SELECT id FROM zumika_sources'));
    }

    public function testPruneFeedRemovesUnseenPostsAndSourcesOfThatFeedOnly(): void
    {
        $this->seed(['a' => 3, 'b' => 2]);
        $this->conn->insert('zumika_sources', ['id' => 'a-s2', 'zumikaId' => 'a-s2', 'feedId' => 'a-f']);

        $this->assertSame(2, $this->pruneFeed('a', ['a-s2'], ['a-p1']));
        $this->assertSame(['a-p1', 'b-p0', 'b-p1'], $this->column('SELECT id FROM zumika_posts ORDER BY id'));
        $this->assertSame(['a-s2', 'b-s'], $this->column('SELECT id FROM zumika_sources ORDER BY id'));
    }

    public function testPruneFeedLeavesPostsAloneWhenThePostListIsIncomplete(): void
    {
        $this->seed(['a' => 2]);

        $this->assertSame(0, $this->pruneFeed('a', [], null));
        $this->assertCount(2, $this->column('SELECT id FROM zumika_posts'));
        $this->assertSame([], $this->column('SELECT id FROM zumika_sources'));
    }

    public function testPruneFeedWithNoApprovedPostsClearsThatFeedsPosts(): void
    {
        $this->seed(['a' => 2, 'b' => 1]);

        $this->assertSame(2, $this->pruneFeed('a', ['a-s'], []));
        $this->assertSame(['b-p0'], $this->column('SELECT id FROM zumika_posts'));
    }

    public function testRollsBackAndLogsWhenADeleteFails(): void
    {
        $this->seed(['kept' => 1, 'gone' => 1]);
        $this->conn->executeStatement('DROP TABLE zumika_sources');
        $log = new TestHandler();
        (fn() => $this->logger = new Logger('zumika', [$log]))->call($this->handler);

        try {
            $this->prune(['kept']);
            $this->fail('Expected the failed delete to be rethrown.');
        } catch (\Throwable) {
        }

        // The posts delete ran before the failure, so the rollback must have restored it
        $this->assertCount(2, $this->column('SELECT id FROM zumika_posts'));
        $this->assertTrue($log->hasErrorThatContains('Zumika prune of deleted feeds failed'));
    }

    protected function setUp(): void
    {
        $this->conn = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->conn->executeStatement('CREATE TABLE zumika_feeds (id TEXT PRIMARY KEY, zumikaId TEXT NOT NULL)');
        $this->conn->executeStatement('CREATE TABLE zumika_sources (id TEXT PRIMARY KEY, zumikaId TEXT NOT NULL, feedId TEXT NOT NULL)');
        $this->conn->executeStatement('CREATE TABLE zumika_posts (id TEXT PRIMARY KEY, zumikaId TEXT NOT NULL, feedId TEXT NOT NULL)');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getConnection')->willReturn($this->conn);
        $this->handler = new SyncFeedsCommandHandler($em);
        (fn() => $this->logger = new Logger('zumika', [new TestHandler()]))->call($this->handler);
    }
}
