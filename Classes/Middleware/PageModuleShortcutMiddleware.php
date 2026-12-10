<?php

declare(strict_types=1);

namespace HDNET\CustomShortcut\Middleware;

use HDNET\CustomShortcut\Utility\HelperUtility;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Backend\Context\PageContext;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;

/**
 * TYPO3 v14: the page module casts the shortcut field to int before it checks the target, so every
 * "<table>_<uid>" value (e.g. "pages_42", "tt_content_123") is reported as "no target defined".
 * There is no event between loading the page record and this check, and BeforePageIsRetrievedEvent
 * only receives the 0.
 *
 * For the page module, the "pageContext" request attribute is replaced by a copy whose shortcut
 * field holds the resolved target page id. The page record of all other modules stays untouched.
 * Without PageContext (TYPO3 < 14) the middleware does nothing.
 *
 * Note: PageContext is marked @internal in the core, its constructor may change.
 */
class PageModuleShortcutMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $pageContext = $request->getAttribute('pageContext');
        $route = $request->getAttribute('route');

        // Not the page module of TYPO3 v14: SKIP
        if (!$pageContext instanceof PageContext || !$route instanceof Route || 'web_layout' !== $route->getOption('_identifier')) {
            return $handler->handle($request);
        }

        // No shortcut page: SKIP
        if (PageRepository::DOKTYPE_SHORTCUT !== (int) ($pageContext->pageRecord['doktype'] ?? 0)) {
            return $handler->handle($request);
        }

        $targetPageId = $this->resolveTargetPageId((string) ($pageContext->pageRecord['shortcut'] ?? ''));

        // Plain page id, empty value or unknown table: leave it to the core
        if (null === $targetPageId) {
            return $handler->handle($request);
        }

        $pageRecord = $pageContext->pageRecord;
        $pageRecord['shortcut'] = $targetPageId;

        return $handler->handle($request->withAttribute('pageContext', new PageContext(
            pageId: $pageContext->pageId,
            pageRecord: $pageRecord,
            site: $pageContext->site,
            rootLine: $pageContext->rootLine,
            pageTsConfig: $pageContext->pageTsConfig,
            selectedLanguageIds: $pageContext->selectedLanguageIds,
            languageInformation: $pageContext->languageInformation,
            pagePermissions: $pageContext->pagePermissions,
        )));
    }

    protected function resolveTargetPageId(string $shortcutFieldValue): ?int
    {
        $config = HelperUtility::getTableRecordConfiguration($shortcutFieldValue);
        if (null === $config) {
            return null;
        }
        $integration = HelperUtility::getShortcutHandler($config);
        if (null === $integration) {
            return null;
        }

        try {
            // the target record may have been deleted meanwhile
            $pageId = $integration->resolvePageId($config->getId());
        } catch (\Throwable) {
            return null;
        }

        return $pageId > 0 ? $pageId : null;
    }
}
