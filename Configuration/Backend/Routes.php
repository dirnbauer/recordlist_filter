<?php

use GeorgRinger\RecordlistFilter\Controller\SheetController;

return [
    'recordlist_filter_sheet' => [
        'path' => '/recordlist-filter/sheet',
        'target' => SheetController::class . '::mainAction',
    ],
];
