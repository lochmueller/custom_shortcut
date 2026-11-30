<?php

use HDNET\CustomShortcut\Hooks\GetPageHook;
use HDNET\CustomShortcut\Overrides\PageRepository11;
use HDNET\CustomShortcut\Overrides\PageRepository12;
use HDNET\CustomShortcut\Overrides\PageRepository13;
use HDNET\CustomShortcut\Overrides\PageRepository14;
use HDNET\CustomShortcut\Shortcut\Content;
use HDNET\CustomShortcut\Shortcut\Page;
use HDNET\CustomShortcut\ShortcutLinkHandler;
use HDNET\CustomShortcut\Upgrade\ShortcutUpgrade;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\VersionNumberUtility;

$GLOBALS['TYPO3_CONF_VARS']['EXT']['custom_shortcut']['shortcut'] = [
    'tt_content' => Content::class,
    'pages' => Page::class
];

$currentVersion = VersionNumberUtility::convertVersionNumberToInteger(VersionNumberUtility::getNumericTypo3Version());

// Legacy registration of the upgrade wizard, only read by TYPO3 < 13
if ($currentVersion < VersionNumberUtility::convertVersionNumberToInteger('13.0')) {
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['ext/install']['update'][ShortcutUpgrade::class] = ShortcutUpgrade::class;
}

$extendedClassName = PageRepository11::class;
if($currentVersion >= VersionNumberUtility::convertVersionNumberToInteger('14.0')) {
    $extendedClassName = PageRepository14::class;
} else if($currentVersion >= VersionNumberUtility::convertVersionNumberToInteger('13.0')) {
    $extendedClassName = PageRepository13::class;
} else if($currentVersion >= VersionNumberUtility::convertVersionNumberToInteger('12.0')) {
    $extendedClassName = PageRepository12::class;
}

$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][PageRepository::class] = [
    'className' => $extendedClassName,
];

// Hooks of TYPO3 < 13 (not called by the core anymore since 13; the anchor in links is set by
// the event listener PageLinkFragmentListener, TYPO3 >= 12)
if ($currentVersion < VersionNumberUtility::convertVersionNumberToInteger('13.0')) {
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_page.php']['getPage'][] = GetPageHook::class;
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['tslib/class.tslib_content.php']['typolinkLinkHandler']['shortcut'] = ShortcutLinkHandler::class;
}
