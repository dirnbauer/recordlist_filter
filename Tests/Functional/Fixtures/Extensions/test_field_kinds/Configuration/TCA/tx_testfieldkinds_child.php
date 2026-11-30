<?php

return [
    'ctrl' => [
        'title' => 'Child',
        'label' => 'title',
        'delete' => 'deleted',
    ],
    'types' => [
        '1' => ['showitem' => 'title'],
    ],
    'columns' => [
        'title' => ['label' => 'Title', 'config' => ['type' => 'input']],
        'parent' => ['config' => ['type' => 'passthrough']],
        'partner' => ['config' => ['type' => 'passthrough']],
    ],
];
