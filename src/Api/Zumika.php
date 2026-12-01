<?php

namespace ZumikaSocialWall\Api;

use Core;
use Monolog\Logger;
use ClassKit\Api\Enum\RequestMethod;
use ClassKit\Api\ConnectionController;
use ZumikaSocialWall\Config\ZumikaEnv;
use ZumikaSocialWall\Log\ZumikaLogger;

/**
 * Talks to the Zumika API with the key from the site's .env file.
 */
class Zumika extends ConnectionController
{
    /**
     * @var Logger
     */
    protected $logger;

    public function __construct()
    {
        $this->logger = Core::make(ZumikaLogger::class)->getLogger();

        parent::__construct(
            ZumikaEnv::urlOrDefault(),
            'json',
            ['Authorization' => 'Bearer ' . ZumikaEnv::apiKey(), 'Accept' => 'application/json'],
        );
    }

    /**
     * GET a path and decode it. Failures are logged and returned as a message for the editor or task output.
     *
     * @return array{0: array<string, mixed>, 1: string} The body, and an error message ('' on success)
     */
    private function get(string $path, string $logPrefix): array
    {
        if (ZumikaEnv::apiKey() === null) {
            return [[], t('Add %s to the site\'s .env file.', ZumikaEnv::API_KEY)];
        }

        $response = $this->makeRequest(RequestMethod::GET->value, $path);
        $body = json_decode($response->getBody(), true);

        if ($response->getStatusCode() !== 200 || !is_array($body) || empty($body['success'])) {
            $message = is_array($body) ? ($body['error'] ?? $body['message'] ?? null) : null;
            $message = is_string($message) && $message !== '' ? $message : t('Zumika did not accept the API key.');
            $this->logger->error(sprintf('%s: [%d] %s', $logPrefix, $response->getStatusCode(), $message));

            return [[], $message];
        }

        return [$body, ''];
    }

    /**
     * The workspace's feeds, or an error message to show the editor.
     *
     * @return array{feeds: array<int, array{id: string, key: string, name: string}>, error: string}
     */
    public function getFeeds(): array
    {
        [$body, $error] = $this->get('/api/v1/feeds', 'Unable to list Zumika feeds');
        if ($error !== '') {
            return ['feeds' => [], 'error' => $error];
        }

        $feeds = [];
        foreach ($body['feeds'] ?? [] as $feed) {
            if (is_array($feed) && isset($feed['public_key'], $feed['name'])) {
                // The API accepts the public key wherever a feed id is expected, so it stands in when id is missing
                $feeds[] = ['id' => (string) ($feed['id'] ?? $feed['public_key']), 'key' => (string) $feed['public_key'], 'name' => (string) $feed['name']];
            }
        }

        return ['feeds' => $feeds, 'error' => ''];
    }

    /**
     * A feed's sources (the accounts and hashtags it collects from).
     *
     * @return array{items: array<int, array<string, mixed>>, error: string}
     */
    public function getSources(string $feedId): array
    {
        [$body, $error] = $this->get(sprintf('/api/v1/feeds/%s/sources', rawurlencode($feedId)), 'Unable to list Zumika sources');

        return ['items' => $error === '' ? array_values(array_filter($body['sources'] ?? $body['data'] ?? [], 'is_array')) : [], 'error' => $error];
    }

    /**
     * One page of a feed's approved posts, pinned first then newest first.
     *
     * @return array{items: array<int, array<string, mixed>>, hasMore: bool, error: string}
     */
    public function getPosts(string $feedId, int $offset = 0, int $limit = 100): array
    {
        $path = sprintf('/api/v1/feeds/%s/posts?', rawurlencode($feedId)) . http_build_query(['status' => 'approved', 'limit' => $limit, 'offset' => $offset]);
        [$body, $error] = $this->get($path, 'Unable to list Zumika posts');
        if ($error !== '') {
            return ['items' => [], 'hasMore' => false, 'error' => $error];
        }

        return ['items' => array_values(array_filter($body['posts'] ?? [], 'is_array')), 'hasMore' => !empty($body['has_more']), 'error' => ''];
    }
}
