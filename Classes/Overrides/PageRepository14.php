<?php

declare(strict_types=1);

namespace HDNET\CustomShortcut\Overrides;

use HDNET\CustomShortcut\Utility\HelperUtility;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;

/**
 * TYPO3 v14: the shortcut field may contain "<table>_<uid>" (e.g. "tt_content_123", "pages_42").
 * The value is turned into the target page id via the registered shortcut handler; everything else
 * (shortcut modes, access checks, recursion) is left to the core.
 */
class PageRepository14 extends PageRepository
{
    protected function getPageShortcut($shortcutFieldValue, $shortcutMode, $thisUid, $iteration = 20, $pageLog = [], $disableGroupCheck = false)
    {
        return parent::getPageShortcut(
            $this->resolveShortcutTarget((string) $shortcutFieldValue),
            $shortcutMode,
            $thisUid,
            $iteration,
            $pageLog,
            $disableGroupCheck
        );
    }

    /**
     * Menus: the core casts the shortcut field to int to check the target, "tt_content_123" would
     * remove the page from the menu. The check runs with the resolved target page id; the page record
     * itself is returned unchanged (links resolve the original value).
     */
    protected function checkValidShortcutOfPage(array $page, string $additionalWhereClause, bool $disableGroupAccessCheck = false): array
    {
        if ([] === $page || self::DOKTYPE_SHORTCUT !== (int) ($page['doktype'] ?? 0)) {
            return parent::checkValidShortcutOfPage($page, $additionalWhereClause, $disableGroupAccessCheck);
        }
        $resolved = $page;
        $resolved['shortcut'] = $this->resolveShortcutTarget((string) ($page['shortcut'] ?? ''));
        if ([] === parent::checkValidShortcutOfPage($resolved, $additionalWhereClause, $disableGroupAccessCheck)) {
            return [];
        }

        return $page;
    }

    protected function resolveShortcutTarget(string $shortcutFieldValue): string
    {
        $config = HelperUtility::getTableRecordConfiguration($shortcutFieldValue);
        if (null === $config) {
            return $shortcutFieldValue;
        }
        $handler = HelperUtility::getShortcutHandler($config);
        if (null === $handler) {
            return $shortcutFieldValue;
        }

        return (string) $handler->resolvePageId($config->getId());
    }
}
