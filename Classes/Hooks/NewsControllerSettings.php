<?php

namespace NITSAN\NsNewsAdvancedsearch\Hooks;

use Doctrine\DBAL\Exception;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class NewsControllerSettings
{
    private const ALLOWED_ORDER_BY = ['sorting', 'parent'];

    public function modify(array $params)
    {
        $settings = $params['originalSettings'];
        $settings['advancedSearch'] ??= 0;
        $settings['searchCategory'] ??= '';
        $settings['disableOverrideDemand'] ??= 0;
        $orderByField = $settings['orderByFilter'] ?? 'sorting';
        if (!in_array($orderByField, self::ALLOWED_ORDER_BY, true)) {
            $orderByField = 'sorting';
        }

        if (!is_null($settings['advancedSearch']) && $settings['advancedSearch']) {
            $context = GeneralUtility::makeInstance(Context::class);
            $languageid = (int)$context->getPropertyFromAspect('language', 'id');
            $categoryStorage = $settings['advancedSearchCategoryPage'] ?? null;
            try {
                $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
                    ->getQueryBuilderForTable('sys_category');
                $queryBuilder
                    ->select('*')
                    ->from('sys_category');

                if ($settings['searchCategory'] == 'selected' && !empty($categoryStorage)) {
                    $queryBuilder
                        ->where(
                            $queryBuilder->expr()->eq(
                                'pid',
                                $queryBuilder->createNamedParameter((int)$categoryStorage, Connection::PARAM_INT)
                            )
                        )
                        ->andWhere(
                            $queryBuilder->expr()->eq(
                                'sys_language_uid',
                                $queryBuilder->createNamedParameter($languageid, Connection::PARAM_INT)
                            )
                        );
                } else {
                    $queryBuilder
                        ->where(
                            $queryBuilder->expr()->eq(
                                'sys_language_uid',
                                $queryBuilder->createNamedParameter($languageid, Connection::PARAM_INT)
                            )
                        );
                }

                $searchCategories = $queryBuilder->orderBy($orderByField)
                    ->executeQuery()
                    ->fetchAllAssociative();
            } catch (Exception $e) {
                return false;
            }
            if (!empty($searchCategories)) {
                $settings['searchCategories'] = $searchCategories;
            }
        }
        return $settings;
    }
}
