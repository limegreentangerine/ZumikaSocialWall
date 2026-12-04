<?php

namespace Concrete\Package\ZumikaSocialWall\Block\ZumikaSocialWall;

use Concrete\Core\Page\Page;
use Concrete\Core\View\View;
use ZumikaSocialWall\Api\Zumika;
use ZumikaSocialWall\Entity\Feed;
use ZumikaSocialWall\Config\ZumikaEnv;
use Concrete\Core\Block\BlockController;
use Symfony\Component\HttpFoundation\JsonResponse;
use ZumikaSocialWall\Search\ItemList\Post as PostList;

defined('C5_EXECUTE') or die('Access Denied.');

class Controller extends BlockController
{
    /**
     * Query string parameter for the network filter tabs.
     */
    public const NETWORK_PARAM = 'zsw_network';

    /**
     * Posts per page in stored mode when postLimit is 0.
     */
    public const DEFAULT_PER_PAGE = 12;

    public const TAG_PARAM = 'zsw_tag';

    protected $btTable = 'btZumikaSocialWall';
    protected $btInterfaceWidth = 480;
    protected $btInterfaceHeight = 480;
    protected $btCacheBlockRecord = true;
    protected $btCacheBlockOutput = true;
    protected $btCacheBlockOutputOnPost = true;
    protected $btCacheBlockOutputForRegisteredUsers = true;
    protected $btDefaultSet = 'zumika_social_wall';

    public $feedKey = '';
    public $layout = '';
    public $postLimit = 0;

    /**
     * embed: Zumika's embed.js draws the wall. stored: rendered here from posts the sync task stored.
     */
    public $mode = 'embed';
    public $lazyLoad = 0;
    public $title = '';
    public $linkCID = 0;
    public $linkText = '';

    private function makeList(string $network = '', string $tag = ''): PostList
    {
        $list = new PostList();
        $list->filterByFeedKey($this->feedKey);
        if ($network !== '') {
            $list->filterByNetwork($network);
        }
        if ($tag !== '') {
            $list->filterByTag($tag);
        }
        $list->setItemsPerPage((int) $this->postLimit > 0 ? (int) $this->postLimit : self::DEFAULT_PER_PAGE);

        return $list;
    }

    /**
     * The network in the query string, if the feed has posts from it; '' (all networks) otherwise.
     *
     * @param list<string> $networks
     */
    private function requestedNetwork(array $networks): string
    {
        $network = (string) $this->getRequest()->query->get(self::NETWORK_PARAM, '');

        return in_array($network, $networks, true) ? $network : '';
    }

    /**
     * The tag in the query string, if the feed has posts with it; '' (all tags) otherwise.
     *
     * @param list<string> $tags
     */
    private function requestedTag(array $tags): string
    {
        $tag = (string) $this->getRequest()->query->get(self::TAG_PARAM, '');

        return in_array($tag, $tags, true) ? $tag : '';
    }

    public function getBlockTypeName()
    {
        return t('Zumika Social Wall');
    }

    public function getBlockTypeDescription()
    {
        return t('Show a feed of social posts collected by Zumika.');
    }

    public function add()
    {
        $this->loadHelpers();
    }

    public function edit()
    {
        $this->loadHelpers();
    }

    public function loadHelpers()
    {
        $result = $this->app->make(Zumika::class)->getFeeds();
        // Fall back to the feeds the sync task stored, so stored-mode walls stay editable while the API is down
        if ($result['error'] !== '') {
            foreach ($this->app->make('database/orm')->entityManager()->getRepository(Feed::class)->findBy([], ['name' => 'ASC']) as $feed) {
                $result['feeds'][] = ['id' => $feed->getZumikaId(), 'key' => $feed->getPublicKey(), 'name' => $feed->getName()];
            }
        }
        $this->set('result', $result);
        $this->set('modes', [
            'embed' => t('Zumika embed (drawn by Zumika in the browser)'),
            'stored' => t('Stored posts (drawn by this site, synced by a task)'),
        ]);
        $this->set('layouts', [
            '' => t('As designed in Zumika'),
            'waterfall' => t('Waterfall'),
            'colony' => t('Colony'),
            'migration' => t('Migration'),
            'canopy' => t('Canopy'),
            'savannah' => t('Savannah'),
            'trail' => t('Trail'),
        ]);
    }

    /**
     * Stored walls change with the filter/page query string and after every sync, so only embed output is cached.
     */
    public function cacheBlockOutput()
    {
        return $this->mode !== 'stored' && parent::cacheBlockOutput();
    }

    /**
     * Runs on every render, including cached block output (view() is skipped when output is cached).
     * String footer items are de-duplicated, so the script loads once however many walls a page has.
     */
    public function registerViewAssets($outputContent = '')
    {
        if ($this->mode !== 'stored') {
            $this->addFooterItem(sprintf('<script async src="%s/embed.js"></script>', h(ZumikaEnv::urlOrDefault())));
        }
    }

    public function view()
    {
        $page = (int) $this->linkCID > 0 ? Page::getByID((int) $this->linkCID) : null;
        $this->set('linkUrl', $page && !$page->isError() && !$page->isInTrash() ? (string) $page->getCollectionLink() : '');

        if ($this->mode !== 'stored' || $this->feedKey === '') {
            return;
        }

        $networks = $this->makeList()->getNetworks();
        $network = $this->requestedNetwork($networks);
        $tags = $this->makeList()->getTags();
        $tag = $this->requestedTag($tags);
        $pagination = $this->makeList($network, $tag)->getPagination();

        // Tab links keep the rest of the query string but start again at page 1
        $query = $this->getRequest()->query->all();
        unset($query['ccm_paging_p'], $query[self::NETWORK_PARAM]);
        $tabs = [];
        foreach (array_merge([''], $networks) as $key) {
            $tabs[$key] = '?' . http_build_query($key === '' ? $query : $query + [self::NETWORK_PARAM => $key]);
        }

        $this->set('tabs', $tabs);
        $this->set('network', $network);
        $this->set('tag', $tag);
        $this->set('tags', $tags);
        $this->set('posts', $pagination->getCurrentPageResults());
        $this->set('pagination', $pagination);
        $this->set('loadMoreUrl', (string) $this->getActionURL('load_more'));
    }

    /**
     * Lazy-load endpoint: the card HTML for one page of posts, for view.js to append.
     */
    public function action_load_more()
    {
        if ($this->mode !== 'stored' || $this->feedKey === '') {
            return new JsonResponse(['html' => '', 'hasMore' => false], 404);
        }

        $all = $this->makeList();
        $pagination = $this->makeList($this->requestedNetwork($all->getNetworks()), $this->requestedTag($all->getTags()))->getPagination();
        $page = max(1, (int) $this->getRequest()->query->get('ccm_paging_p', 1));
        // The pagination factory resets an out-of-range page to 1, which would repeat the first page
        if ($page > $pagination->getNbPages()) {
            return new JsonResponse(['html' => '', 'hasMore' => false]);
        }
        $pagination->setCurrentPage($page);

        ob_start();
        foreach ($pagination->getCurrentPageResults() as $post) {
            View::element('post_card', ['post' => $post], 'zumika_social_wall');
        }

        return new JsonResponse(['html' => ob_get_clean(), 'hasMore' => $pagination->hasNextPage()]);
    }

    public function validate($args)
    {
        $e = $this->app->make('helper/validation/error');
        if (trim((string) ($args['feedKey'] ?? '')) === '') {
            $e->add(t('Choose a feed.'));
        }

        return $e;
    }

    public function save($args)
    {
        $layout = (string) ($args['layout'] ?? '');
        parent::save([
            'feedKey' => preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($args['feedKey'] ?? '')),
            'layout' => in_array($layout, ['waterfall', 'colony', 'migration', 'canopy', 'savannah', 'trail'], true) ? $layout : '',
            'postLimit' => max(0, min(50, (int) ($args['postLimit'] ?? 0))),
            'mode' => ($args['mode'] ?? '') === 'stored' ? 'stored' : 'embed',
            'lazyLoad' => empty($args['lazyLoad']) ? 0 : 1,
            'title' => trim((string) ($args['title'] ?? '')),
            'linkCID' => max(0, (int) ($args['linkCID'] ?? 0)),
            'linkText' => trim((string) ($args['linkText'] ?? '')),
        ]);
    }
}
