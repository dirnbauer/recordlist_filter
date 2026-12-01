<?php

return [
    'ctrl' => [
        'title' => 'Field kinds',
        'label' => 'title',
    ],
    'types' => [
        '1' => ['showitem' => 'title, single_flag, inverted_flag, labelled_flag, flags, colors, size, category_list, tint, layout, nation, ident, folder_single, folder_list, amount, amount_nullable, children, refs, other_refs, images, image_single, linked, tree_list, code_single, code_multi, code_mixed, code_number, owners, owners_mm, any_table'],
    ],
    'columns' => [
        'title' => ['label' => 'Title', 'config' => ['type' => 'input']],
        'single_flag' => ['label' => 'Single flag', 'config' => ['type' => 'check', 'renderType' => 'checkboxToggle']],
        'inverted_flag' => ['label' => 'Enabled', 'config' => ['type' => 'check', 'renderType' => 'checkboxToggle', 'items' => [['label' => '', 'invertStateDisplay' => true]]]],
        'labelled_flag' => ['label' => 'Status', 'config' => ['type' => 'check', 'renderType' => 'checkboxToggle', 'items' => [['label' => '', 'labelChecked' => 'Published', 'labelUnchecked' => 'Draft']]]],
        'flags' => [
            'label' => 'Flags',
            'config' => [
                'type' => 'check',
                'items' => [
                    ['label' => 'One'],
                    ['label' => 'Two'],
                    ['label' => 'Three'],
                ],
            ],
        ],
        'colors' => [
            'label' => 'Colors',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectCheckBox',
                'maxitems' => 4,
                'items' => [
                    ['label' => 'Warm', 'value' => '--div--'],
                    ['label' => 'Red', 'value' => 'red'],
                    ['label' => 'Green', 'value' => 'green'],
                    ['label' => 'Blue', 'value' => 'blue'],
                    ['label' => 'Dark red', 'value' => 'dark_red'],
                ],
            ],
        ],
        'size' => [
            'label' => 'Size',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Sizes', 'value' => '--div--'],
                    ['label' => 'Small', 'value' => 'small'],
                    ['label' => 'Large', 'value' => 'large'],
                ],
            ],
        ],
        'category_list' => ['label' => 'Category list', 'config' => ['type' => 'category', 'relationship' => 'oneToMany']],
        'tint' => ['label' => 'Tint', 'config' => ['type' => 'color']],
        'layout' => [
            'label' => 'Layout',
            'config' => [
                'type' => 'radio',
                'items' => [
                    ['label' => 'Narrow', 'value' => 1],
                    ['label' => 'Wide', 'value' => 2],
                ],
            ],
        ],
        'nation' => [
            'label' => 'Nation',
            'config' => [
                'type' => 'country',
                'filter' => ['onlyCountries' => ['DE', 'AT', 'CH']],
            ],
        ],
        'ident' => ['label' => 'Ident', 'config' => ['type' => 'uuid']],
        'folder_single' => ['label' => 'Folder', 'config' => ['type' => 'folder', 'relationship' => 'manyToOne', 'maxitems' => 1]],
        'folder_list' => ['label' => 'Folders', 'config' => ['type' => 'folder']],
        'amount' => ['label' => 'Amount', 'config' => ['type' => 'number']],
        'children' => [
            'label' => 'Children',
            'config' => ['type' => 'inline', 'foreign_table' => 'tx_testfieldkinds_child', 'foreign_field' => 'parent'],
        ],
        'tree_list' => [
            'label' => 'Tree',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectTree',
                'foreign_table' => 'sys_category',
                'treeConfig' => ['parentField' => 'parent'],
            ],
        ],
        'code_single' => [
            'label' => 'Code',
            'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => [], 'itemsProcFunc' => \TYPO3\CMS\Core\Hooks\TcaItemsProcessorFunctions::class . '->populateAvailableUserModules'],
        ],
        'code_multi' => [
            'label' => 'Codes',
            'config' => ['type' => 'select', 'renderType' => 'selectCheckBox', 'items' => [], 'maxitems' => 10, 'itemsProcFunc' => \TYPO3\CMS\Core\Hooks\TcaItemsProcessorFunctions::class . '->populateAvailableUserModules'],
        ],
        'code_mixed' => [
            'label' => 'Code with items',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => 'Alpha', 'value' => 'alpha'], ['label' => 'Beta', 'value' => 'beta']],
                'itemsProcFunc' => \TYPO3\CMS\Core\Hooks\TcaItemsProcessorFunctions::class . '->populateAvailableUserModules',
            ],
        ],
        'code_number' => [
            'label' => 'Column',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => 'Left', 'value' => 0], ['label' => 'Right', 'value' => 1]],
                'itemsProcFunc' => \TYPO3\CMS\Core\Hooks\TcaItemsProcessorFunctions::class . '->populateAvailableUserModules',
            ],
        ],
        'owners' => ['label' => 'Owners', 'config' => ['type' => 'group', 'allowed' => 'fe_users,fe_groups']],
        'owners_mm' => [
            'label' => 'Owners (MM)',
            'config' => [
                'type' => 'group',
                'allowed' => 'fe_users,fe_groups',
                'MM' => 'tx_testfieldkinds_owners_mm',
                'MM_match_fields' => ['fieldname' => 'owners_mm'],
            ],
        ],
        'any_table' => ['label' => 'Any table', 'config' => ['type' => 'group', 'allowed' => '*']],
        'linked' => [
            'label' => 'Linked',
            'config' => ['type' => 'inline', 'foreign_table' => 'tx_testfieldkinds_child', 'foreign_field' => 'parent', 'symmetric_field' => 'partner'],
        ],
        'refs' => [
            'label' => 'Refs',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_testfieldkinds_ref',
                'foreign_field' => 'uid_foreign',
                'foreign_table_field' => 'tablenames',
                'foreign_match_fields' => ['fieldname' => 'refs'],
            ],
        ],
        'other_refs' => [
            'label' => 'Other refs',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_testfieldkinds_ref',
                'foreign_field' => 'uid_foreign',
                'foreign_table_field' => 'tablenames',
                'foreign_match_fields' => ['fieldname' => 'other_refs'],
            ],
        ],
        'images' => ['label' => 'Images', 'config' => ['type' => 'file']],
        'image_single' => ['label' => 'Image', 'config' => ['type' => 'file', 'maxitems' => 1]],
        'amount_nullable' => ['label' => 'Amount (nullable)', 'config' => ['type' => 'number', 'nullable' => true]],
    ],
];
