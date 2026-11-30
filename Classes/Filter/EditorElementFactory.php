<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldAccess;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldCatalog;
use GeorgRinger\RecordlistFilter\Event\ModifyEditorAttributesEvent;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Builds the `<recordlist-filter-editor>` element of a table, shared by the record list and the sheet.
 */
final readonly class EditorElementFactory
{
    private const PREMIUM_URL = 'https://ringer.it/extensions/recordlist_filter/';

    public function __construct(
        private FieldCatalog $fieldCatalog,
        private FieldAccess $fieldAccess,
        private TableInfo $tableInfo,
        private UriBuilder $uriBuilder,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    /**
     * @param array<string, string> $attributes additional attributes, a value of an empty string is rendered as boolean attribute
     * @return string|null null if the table has no fields to filter by or may not be read
     */
    public function create(string $table, int $pageId, bool $compact = false, array $attributes = []): ?string
    {
        $fields = $this->fieldCatalog->getFields($table);
        if ($fields === [] || !$this->fieldAccess->canReadTable($table)) {
            return null;
        }
        $values = [
            'table' => $table,
            'table-label' => $this->tableInfo->getLabel($table),
            'save-url' => (string)$this->uriBuilder->buildUriFromRoute('ajax_recordlist_filter_save'),
            'fields' => (string)json_encode(array_map(static fn(Field $field): array => $field->toArray(), array_values($fields))),
            'rules' => (string)json_encode($GLOBALS['BE_USER']->uc['recordlist_filter'][$table] ?? null),
        ];
        if ($GLOBALS['BE_USER']->isAdmin()) {
            $values['show-names'] = '';
        }
        if ($GLOBALS['BE_USER']->isAdmin() && !ExtensionManagementUtility::isLoaded('recordlist_filter_presets')) {
            $values['premium-url'] = self::PREMIUM_URL;
        }
        $values = $this->eventDispatcher->dispatch(new ModifyEditorAttributesEvent($table, $pageId, $compact, $values))->getAttributes();
        $flags = $attributes;
        if ($compact) {
            $flags['compact'] = '';
            if ($this->tableInfo->hasRecordsOnPage($table, $pageId)) {
                $flags['has-records'] = '';
            }
        }
        $rendered = '';
        foreach ($values + $flags as $name => $value) {
            $rendered .= ' ' . $name . ($value === '' ? '' : '="' . htmlspecialchars($value) . '"');
        }
        return '<recordlist-filter-editor' . $rendered . '></recordlist-filter-editor>';
    }
}
