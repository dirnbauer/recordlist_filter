<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\ColorFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;

/**
 * A color is stored as hex (`#rrggbb`). It can only be compared as a whole, upper or lower case alike, "begins with" or
 * "contains" make no sense for it.
 */
final readonly class ColorHandler implements FieldHandler
{
    public function __construct(private ScalarConditions $conditions) {}

    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof ColorFieldType;
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        return new Field($field->getName(), $context->label, $context->system, FieldType::Color, self::class, tab: $context->tab);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        if (in_array($operator, ['is_empty', 'is_not_empty'], true)) {
            return $this->conditions->build($queryBuilder, $field, $operator, '');
        }
        if (preg_match('/^#[0-9a-f]{3,8}$/i', $value) !== 1) {
            return null;
        }
        $column = 'LOWER(' . $queryBuilder->quoteIdentifier($field->id) . ')';
        return match ($operator) {
            'equal' => $queryBuilder->expr()->comparison($column, '=', $queryBuilder->createNamedParameter(strtolower($value))),
            'not_equal' => $queryBuilder->expr()->comparison($column, '<>', $queryBuilder->createNamedParameter(strtolower($value))),
            default => null,
        };
    }
}
