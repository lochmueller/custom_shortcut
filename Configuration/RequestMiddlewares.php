<?php

use HDNET\CustomShortcut\Middleware\CustomShortcutMiddleware;
use HDNET\CustomShortcut\Middleware\PageModuleShortcutMiddleware;

return [
    'frontend' => [
        'custom-shortcut/direct-access' => [
            'target' => CustomShortcutMiddleware::class,
            'before' => [
                'typo3/cms-frontend/tsfe',
                'typo3/cms-frontend/shortcut-and-mountpoint-redirect',
                'typo3/cms-adminpanel/sql-logging',
                'typo3/cms-frontend/preview-simulator',
            ],
            'after' => [
                'typo3/cms-frontend/page-resolver',
            ],
        ],
    ],
    'backend' => [
        'custom-shortcut/page-module' => [
            'target' => PageModuleShortcutMiddleware::class,
            'after' => [
                'typo3/cms-backend/page-context',
            ],
        ],
    ],
];
