<?php

use GeorgRinger\RecordlistFilter\Controller\SaveController;

return [
    'recordlist_filter_save' => [
        'path' => '/recordlist-filter/save',
        'methods' => ['POST'],
        'access' => 'authenticated',
        'target' => SaveController::class . '::saveAction',
    ],
];
