<?php

declare(strict_types=1);

namespace HDNET\CustomShortcut\Shortcut;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Utility\VersionNumberUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

class Content implements ShortcutInterface, FragmentAwareShortcutInterface
{
    public function getTableName(): string
    {
        return 'tt_content';
    }

    public function resolvePageId(int $recordId): int
    {
        $record = BackendUtility::getRecord('tt_content', $recordId);

        return (int) $record['pid'];
    }

    public function resolveUrl(string $target, ContentObjectRenderer $contentObjectRenderer): string
    {
        $id = (int) str_replace($this->getTableName().'_', '', $target);

        $record = BackendUtility::getRecord($this->getTableName(), $id);

        $versionGreaterEquals13 = VersionNumberUtility::convertVersionNumberToInteger(VersionNumberUtility::getNumericTypo3Version()) >= VersionNumberUtility::convertVersionNumberToInteger('13.0');
        if ($versionGreaterEquals13) {
            return $contentObjectRenderer->typoLink_URL(['parameter' => $record['pid'], 'section' => 'c'.$id]);
        }

        return $contentObjectRenderer->getTypoLink_URL($record['pid']).'#c'.$id;
    }

    public function resolveFragment(int $recordId): string
    {
        return 'c'.$recordId;
    }
}
