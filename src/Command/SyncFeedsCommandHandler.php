<?php

namespace ZumikaSocialWall\Command;

use Core;
use Monolog\Logger;
use Doctrine\DBAL\Connection;
use ZumikaSocialWall\Api\Zumika;
use ZumikaSocialWall\Log\ZumikaLogger;
use Doctrine\ORM\EntityManagerInterface;
use ZumikaSocialWall\Entity\{Feed, Post, Source};
use Concrete\Core\Command\Task\Output\{OutputAwareInterface, OutputAwareTrait};

class SyncFeedsCommandHandler implements OutputAwareInterface
{
    use OutputAwareTrait;

    /**
     * Posts requested per API call (the API's maximum).
     */
    private const PAGE_SIZE = 100;

    /**
     * Stops the paging loop if the API keeps reporting has_more (5,000 posts per feed).
     */
    private const MAX_PAGES = 50;

    private Logger $logger;

    public function __construct(private EntityManagerInterface $entityManager) {}

    /**
     * Copy every feed in the workspace, with its sources and approved posts, into the database.
     * A feed whose sources or posts fail to load keeps what was stored for it last time.
     * Sources and posts Zumika no longer returns (removed, or rejected after approval) are deleted (see pruneFeed()),
     * and feeds deleted in Zumika are removed with everything in them (see prune()).
     *
     * @throws \Throwable Rethrown after rollback when a database write fails
     */
    public function __invoke(SyncFeedsCommand $command): void
    {
        $this->logger = Core::make(ZumikaLogger::class)->getLogger();
        $api = Core::make(Zumika::class);

        $feeds = $api->getFeeds();
        if ($feeds['error'] !== '') {
            $this->report(sprintf('Feeds did not sync: %s', $feeds['error']), true);

            return;
        }

        foreach ($feeds['feeds'] as $data) {
            $this->syncFeed($api, $data);
        }

        $pruned = $this->prune(array_column($feeds['feeds'], 'id'));

        $this->report(sprintf('Zumika sync complete. Feeds: %d, posts pruned from deleted feeds: %d', count($feeds['feeds']), $pruned));
    }

    /**
     * @param array{id: string, key: string, name: string} $data
     */
    private function syncFeed(Zumika $api, array $data): void
    {
        $sources = $api->getSources($data['id']);
        if ($sources['error'] !== '') {
            $this->report(sprintf('Feed "%s" skipped, sources did not load: %s', $data['name'], $sources['error']), true);

            return;
        }

        $this->entityManager->beginTransaction();
        try {
            $feed = Feed::createOrUpdate($data);
            $this->entityManager->persist($feed);

            $sourceMap = [];
            foreach ($sources['items'] as $item) {
                $sourceData = Source::fromApi($item);
                if ($sourceData !== null) {
                    $sourceMap[$sourceData['zumikaId']] = Source::createOrUpdate($feed, $sourceData);
                    $this->entityManager->persist($sourceMap[$sourceData['zumikaId']]);
                }
            }

            $seen = [];
            $complete = false;
            for ($page = 0; $page < self::MAX_PAGES; $page++) {
                $posts = $api->getPosts($data['id'], $page * self::PAGE_SIZE, self::PAGE_SIZE);
                if ($posts['error'] !== '') {
                    $this->report(sprintf('Feed "%s": posts stopped loading at offset %d: %s', $data['name'], $page * self::PAGE_SIZE, $posts['error']), true);
                    break;
                }
                foreach ($posts['items'] as $item) {
                    $postData = Post::fromApi($item);
                    if ($postData === null) {
                        continue;
                    }
                    $source = $postData['sourceId'] !== null ? ($sourceMap[$postData['sourceId']] ?? null) : null;
                    unset($postData['sourceId']);
                    $this->entityManager->persist(Post::createOrUpdate($feed, $source, $postData));
                    $seen[] = $postData['zumikaId'];
                }
                if (!$posts['hasMore']) {
                    $complete = true;
                    break;
                }
            }

            $this->entityManager->flush();
            // Only prune posts against a full list, so an API error or the page cap can't empty the wall
            $removed = $this->pruneFeed($data['id'], array_keys($sourceMap), $complete ? $seen : null);
            $this->entityManager->commit();
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            $this->logger->error(sprintf('Zumika sync of feed "%s" failed: %s', $data['name'], $e->getMessage()));

            throw $e;
        }

        $this->entityManager->clear();
        $this->report(sprintf('Feed "%s": %d sources, %d posts, %d removed', $data['name'], count($sourceMap), count($seen), $removed));
    }

    /**
     * Delete a feed's stored sources and posts that Zumika no longer returns.
     * Runs inside syncFeed()'s transaction.
     *
     * @param string            $feedId    The feed's zumikaId
     * @param list<string>      $sourceIds zumikaIds of every source the feed has now
     * @param list<string>|null $postIds   zumikaIds of every approved post, or null when the list is incomplete (posts are then left alone)
     *
     * @return int Posts removed
     */
    private function pruneFeed(string $feedId, array $sourceIds, ?array $postIds): int
    {
        $conn = $this->entityManager->getConnection();
        $removed = 0;
        foreach (['zumika_posts' => $postIds, 'zumika_sources' => $sourceIds] as $table => $keep) {
            if ($keep === null) {
                continue;
            }
            $sql = "DELETE FROM `{$table}` WHERE `feedId` = (SELECT `id` FROM `zumika_feeds` WHERE `zumikaId` = :feed)";
            $count = $keep
                ? $conn->executeStatement("{$sql} AND `zumikaId` NOT IN (:keep)", ['feed' => $feedId, 'keep' => $keep], ['keep' => Connection::PARAM_STR_ARRAY])
                : $conn->executeStatement($sql, ['feed' => $feedId]);
            if ($table === 'zumika_posts') {
                $removed = $count;
            }
        }

        return $removed;
    }

    /**
     * Remove feeds that no longer exist in Zumika, with their posts and sources.
     *
     * @param list<string> $feedIds zumikaIds of every feed in the workspace now
     *
     * @return int Posts removed
     *
     * @throws \Throwable Rethrown after rollback when a delete fails
     */
    private function prune(array $feedIds): int
    {
        $conn = $this->entityManager->getConnection();
        // Children first, so this doesn't depend on ON DELETE CASCADE being in the schema
        $where = $feedIds ? 'WHERE `zumikaId` NOT IN (:ids)' : '';
        $gone = "SELECT `id` FROM `zumika_feeds` {$where}";
        $params = $feedIds ? ['ids' => $feedIds] : [];
        $types = $feedIds ? ['ids' => Connection::PARAM_STR_ARRAY] : [];

        $conn->beginTransaction();
        try {
            $posts = $conn->executeStatement("DELETE FROM `zumika_posts` WHERE `feedId` IN ({$gone})", $params, $types);
            $conn->executeStatement("DELETE FROM `zumika_sources` WHERE `feedId` IN ({$gone})", $params, $types);
            $conn->executeStatement("DELETE FROM `zumika_feeds` {$where}", $params, $types);
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            $this->logger->error(sprintf('Zumika prune of deleted feeds failed: %s', $e->getMessage()));

            throw $e;
        }

        return $posts;
    }

    private function report(string $message, bool $isError = false): void
    {
        $this->output->write($message);
        $isError ? $this->logger->error($message) : $this->logger->info($message);
    }
}
