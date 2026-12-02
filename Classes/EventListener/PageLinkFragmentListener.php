<?php

declare(strict_types=1);

namespace HDNET\CustomShortcut\EventListener;

use HDNET\CustomShortcut\Shortcut\FragmentAwareShortcutInterface;
use HDNET\CustomShortcut\Utility\HelperUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Frontend\Event\ModifyPageLinkConfigurationEvent;

/**
 * Links to a shortcut page whose target is a content element get the anchor of the element
 * (e.g. "/page#c123"). TYPO3 >= 12 – replaces the typolinkLinkHandler / getPage hooks, which no
 * longer exist in the core.
 *
 * The page id of the link is taken from the link details: in TYPO3 14 the event already carries the
 * resolved target page.
 */
final class PageLinkFragmentListener
{
    public function __construct(private readonly ConnectionPool $connectionPool) {}

    public function __invoke(ModifyPageLinkConfigurationEvent $event): void
    {
        if ('' !== $event->getFragment()) {
            return;
        }
        $pageUid = $event->getLinkDetails()['pageuid'] ?? null;
        if (!MathUtility::canBeInterpretedAsInteger($pageUid)) {
            return;
        }
        $shortcut = $this->getShortcutFieldValue((int) $pageUid);
        if (null === $shortcut) {
            return;
        }
        $config = HelperUtility::getTableRecordConfiguration($shortcut);
        if (null === $config) {
            return;
        }
        $handler = HelperUtility::getShortcutHandler($config);
        if (!$handler instanceof FragmentAwareShortcutInterface) {
            return;
        }
        $fragment = $handler->resolveFragment($config->getId());
        if ('' !== $fragment) {
            $event->setFragment($fragment);
        }
    }

    private function getShortcutFieldValue(int $pageUid): ?string
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $row = $queryBuilder
            ->select('doktype', 'shortcut')
            ->from('pages')
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($pageUid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative()
        ;
        if (!\is_array($row) || PageRepository::DOKTYPE_SHORTCUT !== (int) $row['doktype']) {
            return null;
        }

        return (string) $row['shortcut'];
    }
}
