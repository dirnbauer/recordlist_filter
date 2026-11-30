<?php

use GeorgRinger\RecordlistFilter\Query\QueryController;

/**
 * The query module. Removing this file takes the module out of the backend.
 */
return [
    'system_database_recordlist_query' => [
        'parent' => 'system_database',
        'position' => ['after' => 'system_database_query'],
        'access' => 'admin',
        'workspaces' => 'live',
        'path' => '/module/system/database/recordlist-query',
        'iconIdentifier' => 'module-dbint',
        'labels' => 'recordlist_filter.modules.query',
        'routes' => [
            '_default' => [
                'target' => QueryController::class . '::handleRequest',
            ],
        ],
    ],
];
