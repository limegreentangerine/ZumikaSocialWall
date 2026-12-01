<?php

namespace ZumikaSocialWall\Search\ItemList;

use ClassKit\Search\ItemList\ListTrait;
use Concrete\Core\Search\Pagination\Pagination;
use ZumikaSocialWall\Entity\Post as PostEntity;
use Concrete\Core\Search\ItemList\Database\ItemList;
use Pagerfanta\Doctrine\DBAL\QueryAdapter as DoctrineDbalAdapter;

/**
 * Stored Zumika posts, pinned first then newest first.
 */
class Post extends ItemList
{
    use ListTrait;

    protected $prefix = 'zp';

    protected function createPaginationObject()
    {
        $adapter = new DoctrineDbalAdapter(
            $this->deliverQueryObject(),
            function (\Doctrine\DBAL\Query\QueryBuilder $query) {
                $query
                    ->resetQueryParts(['groupBy', 'orderBy', 'having'])
                    ->select(sprintf('COUNT(DISTINCT %s.id)', $this->prefix))
                    ->setMaxResults(1);
            },
        );

        return new Pagination($this, $adapter);
    }

    public function createQuery()
    {
        $this->query->select(sprintf('%s.id', $this->prefix))
            ->from('zumika_posts', $this->prefix)
            ->innerJoin($this->prefix, 'zumika_feeds', 'zf', sprintf('zf.id = %s.feedId', $this->prefix))
            ->orderBy(sprintf('%s.pinned', $this->prefix), 'DESC')
            ->addOrderBy(sprintf('%s.postedAt', $this->prefix), 'DESC');
    }

    /**
     * Only posts from the feed with this public key (what the block stores).
     */
    public function filterByFeedKey(string $publicKey): void
    {
        $this->filterBy('zf.publicKey', $publicKey);
    }

    public function filterByNetwork(string $network): void
    {
        $this->filterBy(sprintf('%s.network', $this->prefix), $network);
    }

    /**
     * Only posts carrying this tag. Nothing calls it until Zumika sends tags.
     */
    public function filterByTag(string $tag): void
    {
        // tags is a JSON array, so match the quoted value
        $this->filterBy(sprintf('%s.tags', $this->prefix), json_encode($tag), 'like');
    }

    /**
     * The networks among the posts matching the current filters, for the filter tabs.
     *
     * @return list<string>
     */
    public function getNetworks(): array
    {
        $query = $this->deliverQueryObject()->resetQueryParts(['select', 'orderBy'])
            ->select(sprintf('DISTINCT %s.network', $this->prefix))
            ->orderBy(sprintf('%s.network', $this->prefix));

        return $query->execute()->fetchFirstColumn();
    }

    /**
     * The tags among the posts matching the current filters, for the tag dropdown.
     *
     * @return list<string>
     */
    public function getTags(): array
    {
        $query = $this->deliverQueryObject()->resetQueryParts(['select', 'orderBy'])
            ->select(sprintf('DISTINCT %s.tags', $this->prefix))
            ->andWhere(sprintf("%s.tags <> '[]'", $this->prefix));

        $tags = [];
        foreach ($query->execute()->fetchFirstColumn() as $json) {
            $tags = array_merge($tags, (array) json_decode((string) $json, true));
        }
        $tags = array_values(array_unique(array_filter($tags, 'is_string')));
        sort($tags);

        return $tags;
    }

    public function getTotalResults()
    {
        $query = $this->deliverQueryObject()->resetQueryParts(['select', 'orderBy', 'groupBy', 'having'])
            ->select(sprintf('COUNT(DISTINCT %s.id)', $this->prefix));

        return (int) $query->execute()->fetchOne();
    }

    /**
     * @param array{id: string} $row
     */
    public function getResult($row)
    {
        $post = PostEntity::getByID($row['id']);

        return $post instanceof PostEntity ? $post : null;
    }
}
