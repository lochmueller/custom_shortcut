<?php

declare(strict_types=1);

namespace HDNET\CustomShortcut\Shortcut;

/**
 * Optional for shortcut handlers whose target is a part of a page (e.g. a content element).
 * The fragment is added to links to the shortcut page (menus, typolink), see PageLinkFragmentListener.
 */
interface FragmentAwareShortcutInterface
{
    /**
     * @return string fragment without "#", empty string for none
     */
    public function resolveFragment(int $recordId): string;
}
