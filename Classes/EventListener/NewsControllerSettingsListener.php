<?php

namespace NITSAN\NsNewsAdvancedsearch\EventListener;

use Doctrine\DBAL\Exception;
use GeorgRinger\News\Event\NewsControllerOverrideSettingsEvent;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class NewsControllerSettingsListener
{
    private const ALLOWED_ORDER_BY = ['sorting', 'parent'];

    public function __invoke(NewsControllerOverrideSettingsEvent $event): void
    {
        $settings = $event->getSettings();
        $settings['advancedSearch'] ??= 0;
        $settings['searchCategory'] ??= '';
        $settings['disableOverrideDemand'] ??= 0;
        $orderByField = $settings['orderByFilter'] ?? 'sorting';
        if (!in_array($orderByField, self::ALLOWED_ORDER_BY, true)) {
            $orderByField = 'sorting';
        }

        if (!empty($settings['advancedSearch'])) {
            $context = GeneralUtility::makeInstance(Context::class);
            $languageId = (int)$context->getPropertyFromAspect('language', 'id');
            $categoryStorage = $settings['advancedSearchCategoryPage'] ?? null;
            try {
                $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
                    ->getQueryBuilderForTable('sys_category');

                $queryBuilder
                    ->select('*')
                    ->from('sys_category');

                if ($settings['searchCategory'] === 'selected' && !empty($categoryStorage)) {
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
                                $queryBuilder->createNamedParameter($languageId, Connection::PARAM_INT)
                            )
                        );
                } else {
                    $queryBuilder
                        ->where(
                            $queryBuilder->expr()->eq(
                                'sys_language_uid',
                                $queryBuilder->createNamedParameter($languageId, Connection::PARAM_INT)
                            )
                        );
                }
                $searchCategories = $queryBuilder
                    ->orderBy($orderByField)
                    ->executeQuery()
                    ->fetchAllAssociative();
            } catch (Exception $e) {
                $event->setSettings($settings);
                return;
            }
            if (!empty($searchCategories)) {
                $settings['searchCategories'] = $searchCategories;
            }
        }
        $event->setSettings($settings);
    }
}
