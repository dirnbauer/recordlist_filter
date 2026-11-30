<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\UuidFieldType;

/**
 * A UUID is a string without any meaning inside: it is compared as a whole or by its start, not searched in.
 */
final readonly class UuidHandler implements FieldHandler
{
    private const OPERATORS = ['equal', 'not_equal', 'begins_with', 'is_empty', 'is_not_empty'];

    public function __construct(private ScalarConditions $conditions) {}

    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof UuidFieldType;
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        return new Field($field->getName(), $context->label, $context->system, FieldType::String, self::class, tab: $context->tab, operators: self::OPERATORS);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        return $this->conditions->build($queryBuilder, $field, $operator, $value);
    }
}
