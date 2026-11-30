<?php

declare(strict_types=1);

namespace HDNET\CustomShortcut\Overrides;

use HDNET\CustomShortcut\Utility\HelperUtility;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Error\Http\ShortcutTargetPageNotFoundException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;

class PageRepository13 extends PageRepository
{
    public function getPageShortcut($shortcutFieldValue, $shortcutMode, $thisUid, $iteration = 20, $pageLog = [], $disableGroupCheck = false, bool $resolveRandomPageShortcuts = true)
    {
        // An empty value (or 0) is valid: the modes "first subpage", "random subpage" and "parent page"
        // resolve the target without it, so the core has to handle it.
        if ($shortcutFieldValue) {
            [$recordTable, $recordUid] = BackendUtility::splitTable_Uid((string) $shortcutFieldValue);
            if ('pages' === $recordTable) {
                $shortcutFieldValue = (string) $recordUid;
            } elseif ('tt_content' === $recordTable) {
                $recordPid = BackendUtility::getRecord($recordTable, $recordUid, 'pid');
                $shortcutFieldValue = (string) ($recordPid['pid'] ?? '');
            }
        }

        if (!$shortcutFieldValue || MathUtility::canBeInterpretedAsInteger($shortcutFieldValue)) {
            return parent::getPageShortcut((string) $shortcutFieldValue, $shortcutMode, $thisUid, $iteration, $pageLog, $disableGroupCheck, $resolveRandomPageShortcuts);
        }

        // ---- CHANGE int to trim!!!
        $idArray = GeneralUtility::trimExplode(',', $shortcutFieldValue);
        if (false === $resolveRandomPageShortcuts && self::SHORTCUT_MODE_RANDOM_SUBPAGE === (int) $shortcutMode) {
            return [];
        }

        // Find $page record depending on shortcut mode:
        switch ($shortcutMode) {
            case self::SHORTCUT_MODE_FIRST_SUBPAGE:
            case self::SHORTCUT_MODE_RANDOM_SUBPAGE:
                $excludedDoktypes = [
                    self::DOKTYPE_SPACER,
                    self::DOKTYPE_SYSFOLDER,
                    self::DOKTYPE_BE_USER_SECTION,
                ];
                $savedWhereGroupAccess = '';
                // "getMenu()" does not allow to hand over $disableGroupCheck, for this reason it is manually disabled and re-enabled afterwards.
                if ($disableGroupCheck) {
                    $savedWhereGroupAccess = $this->where_groupAccess;
                    $this->where_groupAccess = '';
                }
                $pageArray = $this->getMenu($idArray[0] ?: $thisUid, '*', 'sorting', 'AND pages.doktype NOT IN ('.implode(', ', $excludedDoktypes).')');
                if ($disableGroupCheck) {
                    $this->where_groupAccess = $savedWhereGroupAccess;
                }
                $pO = 0;
                if (self::SHORTCUT_MODE_RANDOM_SUBPAGE === $shortcutMode && !empty($pageArray)) {
                    $pO = (int) random_int(0, \count($pageArray) - 1);
                }
                $c = 0;
                $page = [];
                foreach ($pageArray as $pV) {
                    if ($c === $pO) {
                        $page = $pV;

                        break;
                    }
                    ++$c;
                }
                if (empty($page)) {
                    $message = 'This page (ID '.$thisUid.') is of type "Shortcut" and configured to redirect to a subpage. However, this page has no accessible subpages.';

                    throw new ShortcutTargetPageNotFoundException($message, 1301648328);
                }

                break;

            case self::SHORTCUT_MODE_PARENT_PAGE:
                $parent = $this->getPage($idArray[0] ?: $thisUid, $disableGroupCheck);
                $page = $this->getPage($parent['pid'], $disableGroupCheck);
                if (empty($page)) {
                    $message = 'This page (ID '.$thisUid.') is of type "Shortcut" and configured to redirect to its parent page. However, the parent page is not accessible.';

                    throw new ShortcutTargetPageNotFoundException($message, 1301648358);
                }

                break;

            default:
                $page = $this->getPage((int) $idArray[0], $disableGroupCheck);
                if (empty($page)) {
                    $message = 'This page (ID '.$thisUid.') is of type "Shortcut" and configured to redirect to a page, which is not accessible (ID '.$idArray[0].').';

                    throw new ShortcutTargetPageNotFoundException($message, 1301648404);
                }
        }
        // Check if short cut page was a shortcut itself, if so look up recursively:
        if (self::DOKTYPE_SHORTCUT === (int) $page['doktype']) {
            if (!\in_array($page['uid'], $pageLog, true) && $iteration > 0) {
                $pageLog[] = $page['uid'];
                $page = $this->getPageShortcut($page['shortcut'], $page['shortcut_mode'], $page['uid'], $iteration - 1, $pageLog, $disableGroupCheck);
            } else {
                $pageLog[] = $page['uid'];
                $this->logger->error('Page shortcuts were looping in uids {uids}', ['uids' => implode(', ', array_values($pageLog))]);

                throw new \RuntimeException('Page shortcuts were looping in uids: '.implode(', ', array_values($pageLog)), 1294587212);
            }
        }

        // Check if a CE anchor is set
        if (str_contains($shortcutFieldValue, 'tt_content')) {
            $page['uid'] .= '#'.preg_replace('/\D/', '', $shortcutFieldValue);
        }

        // Return resulting page:
        return $page;
    }

    public function getMountPointInfo($pageId, $pageRec = false, $prevMountPids = [], $firstPageUid = 0)
    {
        // Cast to int to avoid problems in name scheme for caching
        return parent::getMountPointInfo((int) $pageId, $pageRec, $prevMountPids, $firstPageUid);
    }

    /**
     * If shortcut, look up if the target exists and is currently visible.
     *
     * @param array  $page                  The page to check
     * @param string $additionalWhereClause Optional additional where clauses. Like "AND title like '%some text%'" for instance.
     */
    protected function checkValidShortcutOfPage(array $page, string $additionalWhereClause): array
    {
        if (empty($page)) {
            return [];
        }

        $checkShortcut = (string) $page['shortcut'];
        if ($config = HelperUtility::getTableRecordConfiguration($checkShortcut)) {
            $integration = HelperUtility::getShortcutHandler($config);
            $pageUid = $integration->resolvePageId($config->getId());
            $targetPage = BackendUtility::getRecord('pages', $pageUid);

            $result = parent::checkValidShortcutOfPage($targetPage, $additionalWhereClause);
            if (empty($result)) {
                return $result;
            }

            return $page;
        }

        return parent::checkValidShortcutOfPage($page, $additionalWhereClause);
    }
}
