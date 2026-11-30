<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\RadioFieldType;

/**
 * Radio buttons: one of the items of the TCA, as in a select.
 */
final readonly class RadioHandler implements FieldHandler
{
    public function __construct(private ScalarConditions $conditions) {}

    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof RadioFieldType;
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        $options = [];
        foreach ($field->getConfiguration()['items'] ?? [] as $item) {
            if (is_array($item) && isset($item['value'])) {
                $options[(string)$item['value']] = $GLOBALS['LANG']->sL((string)($item['label'] ?? '')) ?: (string)$item['value'];
            }
        }
        return new Field($field->getName(), $context->label, $context->system, FieldType::Select, self::class, options: $options, tab: $context->tab);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        return $this->conditions->build($queryBuilder, $field, $operator, $value);
    }
}
