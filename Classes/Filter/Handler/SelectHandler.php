<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\StaticSelectFieldType;
/**
 * A select with the items of the TCA. The value has to be one of them.
 */
final readonly class SelectHandler implements FieldHandler
{
    public function __construct(private ScalarConditions $conditions) {}

    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof StaticSelectFieldType && !MultiSelectHandler::isMultiValue($field) && !ProcessedSelectHandler::hasProcessedItems($field);
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        $options = [];
        foreach ($field instanceof StaticSelectFieldType ? $field->getItems() : [] as $item) {
            if (!$item->isDivider()) {
                $options[(string)$item->getValue()] = $GLOBALS['LANG']->sL($item->getLabel());
            }
        }
        return new Field($field->getName(), $context->label, $context->system, FieldType::Select, self::class, options: $options, tab: $context->tab);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        return $this->conditions->build($queryBuilder, $field, $operator, $value);
    }
}
