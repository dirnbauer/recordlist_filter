<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use Doctrine\DBAL\ParameterType;
use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * The comparisons shared by text, number and select fields: the value is compared as it is.
 */
final readonly class ScalarConditions
{
    public function build(QueryBuilder $queryBuilder, Field $field, string $operator, string $value): ?string
    {
        $expr = $queryBuilder->expr();
        $name = $field->id;
        $needsNoValue = in_array($operator, ['is_empty', 'is_not_empty'], true);
        $typed = match (true) {
            $field->type === FieldType::Number => is_numeric($value) ? $value + 0 : null,
            $field->type === FieldType::Select && !isset($field->options[$value]) => null,
            default => $value,
        };
        if (($typed === null || $typed === '') && !$needsNoValue) {
            return null;
        }
        $like = static fn(string $pattern): string => $queryBuilder->createNamedParameter(
            sprintf($pattern, $queryBuilder->escapeLikeWildcards((string)$typed))
        );
        $param = static fn(): string => $queryBuilder->createNamedParameter($typed, is_int($typed) ? ParameterType::INTEGER : ParameterType::STRING);

        return match ($operator) {
            'equal' => $expr->eq($name, $param()),
            'not_equal' => $expr->neq($name, $param()),
            'less' => $expr->lt($name, $param()),
            'greater' => $expr->gt($name, $param()),
            'contains' => $expr->like($name, $like('%%%s%%')),
            'not_contains' => $expr->notLike($name, $like('%%%s%%')),
            'begins_with' => $expr->like($name, $like('%s%%')),
            'ends_with' => $expr->like($name, $like('%%%s')),
            'is_empty' => (string)$expr->or($expr->isNull($name), $expr->eq($name, $queryBuilder->quote(''))),
            'is_not_empty' => (string)$expr->and($expr->isNotNull($name), $expr->neq($name, $queryBuilder->quote(''))),
            default => null,
        };
    }
}
