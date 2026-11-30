<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\NumberFieldType;
/**
 * Numbers are compared as numbers. A number is empty if it is NULL, or 0 if the field cannot be NULL: there 0 is what
 * an unset field holds. In a field that can be NULL, 0 is a value.
 */
final readonly class NumberHandler implements FieldHandler
{
    public function __construct(private ScalarConditions $conditions) {}

    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof NumberFieldType;
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        return new Field($field->getName(), $context->label, $context->system, FieldType::Number, self::class, tab: $context->tab, nullable: $field->isNullable());
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        if (in_array($operator, ['is_empty', 'is_not_empty'], true)) {
            return $this->buildEmptyCheck($queryBuilder, $field, $operator === 'is_empty');
        }
        return $this->conditions->build($queryBuilder, $field, $operator, $value);
    }

    private function buildEmptyCheck(QueryBuilder $queryBuilder, Field $field, bool $empty): string
    {
        $expr = $queryBuilder->expr();
        $name = $field->id;
        if ($field->nullable) {
            return $empty ? $expr->isNull($name) : $expr->isNotNull($name);
        }
        return $empty
            ? (string)$expr->or($expr->isNull($name), $expr->eq($name, 0))
            : (string)$expr->and($expr->isNotNull($name), $expr->neq($name, 0));
    }
}
