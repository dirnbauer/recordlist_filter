<?php

return [
    'ctrl' => [
        'title' => 'Reference',
        'label' => 'uid',
        'delete' => 'deleted',
    ],
    'types' => [
        '1' => ['showitem' => 'uid_foreign'],
    ],
    'columns' => [
        'uid_foreign' => ['config' => ['type' => 'passthrough']],
        'tablenames' => ['config' => ['type' => 'passthrough']],
        'fieldname' => ['config' => ['type' => 'passthrough']],
    ],
];
