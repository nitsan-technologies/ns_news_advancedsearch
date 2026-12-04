<?php

namespace NITSAN\NsNewsAdvancedsearch\Hooks;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

class Repository
{
    public function modify(array $params)
    {
        $this->updateConstraints($params['query'], $params['constraints']);
    }

    /**
     * @param QueryInterface $query
     * @param array $constraints
     */
    protected function updateConstraints(QueryInterface $query, array &$constraints)
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if ($request === null) {
            return;
        }

        $actionRequest = $request->getQueryParams()['tx_news_pi1']['search'] ?? null;
        if (!isset($actionRequest)) {
            return;
        }

        $actionRequest['category'] ??= '0';
        $actionRequest['teaser'] ??= '';
        $actionRequest['title'] ??= '';
        $categoryLogic = $request->getQueryParams()['tx_news_pi1']['categoryFilter'] ?? 'and';

        if ($actionRequest['category'] || $actionRequest['teaser'] || $actionRequest['title']) {
            if ($actionRequest['category'] && is_array($actionRequest['category'])) {
                $searchCategories = $actionRequest['category'];
                if ($categoryLogic === 'or') {
                    $groupByParent = [];
                    foreach ($searchCategories as $catUid) {
                        $catUid = (int)$catUid;
                        if ($catUid === 0) {
                            continue;
                        }
                        $parentId = $this->getParentCategoryId($catUid);
                        $groupByParent[$parentId][] = $query->contains('categories', $catUid);
                    }

                    foreach ($groupByParent as $groupConstrain) {
                        $constraints[] = count($groupConstrain) > 1
                            ? $query->logicalOr(...$groupConstrain)
                            : $groupConstrain[0];
                    }
                } else {
                    $constCategory = [];
                    foreach ($searchCategories as $categories) {
                        $categories = (int)$categories;
                        if ($categories === 0) {
                            $constCategory[] = $query->greaterThan('categories', 0);
                        } else {
                            $constCategory[] = $query->contains('categories', $categories);
                        }
                    }
                    if ($constCategory !== []) {
                        $constraints[] = $query->logicalOr(...array_values($constCategory));
                    }
                }
            }

            if ($actionRequest['teaser']) {
                $constraints[] = $query->like(
                    'teaser',
                    '%' . $this->escapeLikeWildcards((string)$actionRequest['teaser']) . '%'
                );
            }
            if ($actionRequest['title']) {
                $constraints[] = $query->like(
                    'title',
                    '%' . $this->escapeLikeWildcards((string)$actionRequest['title']) . '%'
                );
            }
        }
    }

    protected function getParentCategoryId(int $uid): int
    {
        $connection = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getConnectionForTable('sys_category');

        $row = $connection->select(
            ['parent'],
            'sys_category',
            ['uid' => $uid]
        )->fetchAssociative();

        return (int)($row['parent'] ?? 0);
    }

    protected function escapeLikeWildcards(string $value): string
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('tx_news_domain_model_news');

        return $queryBuilder->escapeLikeWildcards($value);
    }
}
