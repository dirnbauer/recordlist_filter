<?php

return [
    'ctrl' => [
        'title' => 'Date fields',
        'label' => 'uid',
    ],
    'types' => [
        '1' => ['showitem' => '--div--;Main, title, restricted, groups_mm, categories, --div--;Dates, inputdatetime_1, inputdatetime_2, inputdatetime_3, inputdatetime_4, inputdatetime_5, inputdatetime_6, inputdatetime_12, inputdatetime_13, --div--;Access, --palette--;;access'],
    ],
    'palettes' => [
        'access' => ['showitem' => 'in_palette'],
    ],
    'columns' => [
        'title' => ['label' => 'Title', 'config' => ['type' => 'input']],
        'restricted' => ['label' => 'Restricted', 'exclude' => true, 'config' => ['type' => 'input']],
        'groups_mm' => [
            'label' => 'Groups (MM)',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectMultipleSideBySide',
                'foreign_table' => 'fe_groups',
                'MM' => 'tx_testdatefields_record_groups_mm',
                'MM_match_fields' => ['fieldname' => 'groups_mm'],
                'size' => 5,
            ],
        ],
        'categories' => ['config' => ['type' => 'category']],
        'in_palette' => ['label' => 'In palette', 'config' => ['type' => 'input']],
        'not_in_type' => ['label' => 'Not in any type', 'config' => ['type' => 'input']],
        'inputdatetime_1' => [
            'label' => 'inputdatetime_1',
            'config' => [
                'type' => 'datetime',
                'format' => 'date',
            ],
        ],
        'inputdatetime_2' => [
            'label' => 'inputdatetime_2',
            'config' => [
                'type' => 'datetime',
                'dbType' => 'date',
                'format' => 'date',
            ],
        ],
        'inputdatetime_3' => [
            'label' => 'inputdatetime_3',
            'config' => [
                'type' => 'datetime',
            ],
        ],
        'inputdatetime_4' => [
            'label' => 'inputdatetime_4',
            'config' => [
                'type' => 'datetime',
                'dbType' => 'datetime',
                'format' => 'datetime',
            ],
        ],
        'inputdatetime_5' => [
            'label' => 'inputdatetime_5',
            'config' => [
                'type' => 'datetime',
                'format' => 'time',
            ],
        ],
        'inputdatetime_6' => [
            'label' => 'inputdatetime_6',
            'config' => [
                'type' => 'datetime',
                'format' => 'timesec',
            ],
        ],
        'inputdatetime_12' => [
            'label' => 'inputdatetime_12',
            'config' => [
                'type' => 'datetime',
                'dbType' => 'time',
                'format' => 'time',
            ],
        ],
        'inputdatetime_13' => [
            'label' => 'inputdatetime_13',
            'config' => [
                'type' => 'datetime',
                'dbType' => 'time',
                'format' => 'timesec',
            ],
        ],
    ],
];
