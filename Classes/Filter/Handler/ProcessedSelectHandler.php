<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\StaticSelectFieldType;

/**
 * A select whose items are added by a function (`itemsProcFunc`, `itemsProcessors`) when the form is built. The items are not
 * known without running it, so there is nothing to choose from: the value is typed in. If the items of the TCA are all whole
 * numbers the column holds a number and is compared as one, otherwise it is searched like text.
 */
final readonly class ProcessedSelectHandler implements FieldHandler
{
    private const NUMBER_OPERATORS = ['equal', 'not_equal', 'less', 'greater'];
    private const LIST_OPERATORS = ['contains', 'not_contains', 'is_empty', 'is_not_empty'];

    public function __construct(private ScalarConditions $conditions) {}

    public static function hasProcessedItems(FieldTypeInterface $field): bool
    {
        if (!$field instanceof StaticSelectFieldType) {
            return false;
        }
        $configuration = $field->getConfiguration();
        return !empty($configuration['itemsProcFunc']) || !empty($configuration['itemsProcessors']);
    }

    public function supports(FieldTypeInterface $field): bool
    {
        return self::hasProcessedItems($field);
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        if ($this->hasOnlyWholeNumbers($field) && !MultiSelectHandler::isMultiValue($field)) {
            return new Field($field->getName(), $context->label, $context->system, FieldType::Number, self::class, tab: $context->tab, operators: self::NUMBER_OPERATORS);
        }
        $operators = MultiSelectHandler::isMultiValue($field) ? self::LIST_OPERATORS : null;
        return new Field($field->getName(), $context->label, $context->system, FieldType::String, self::class, tab: $context->tab, operators: $operators);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        return $this->conditions->build($queryBuilder, $field, $operator, $value);
    }

    private function hasOnlyWholeNumbers(FieldTypeInterface $field): bool
    {
        $values = [];
        foreach ($field instanceof StaticSelectFieldType ? $field->getItems() : [] as $item) {
            if (!$item->isDivider()) {
                $values[] = $item->getValue();
            }
        }
        return $values !== [] && array_filter($values, static fn(mixed $value): bool => !is_int($value) && !(is_string($value) && preg_match('/^-?\d+$/', $value) === 1)) === [];
    }
}
