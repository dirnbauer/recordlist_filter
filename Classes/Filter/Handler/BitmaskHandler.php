<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\CheckboxFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;

/**
 * A checkbox field with several items: the column holds a bitmask, the first item is bit 1, the second bit 2, the
 * third bit 4 and so on. A rule asks for one item, the value is the bit.
 */
final readonly class BitmaskHandler implements FieldHandler
{
    private const OPERATORS = ['has', 'has_not', 'is_empty', 'is_not_empty'];

    public static function isBitmask(FieldTypeInterface $field): bool
    {
        return $field instanceof CheckboxFieldType && count($field->getConfiguration()['items'] ?? []) > 1;
    }

    public function supports(FieldTypeInterface $field): bool
    {
        return self::isBitmask($field);
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        $options = [];
        foreach (array_values($field->getConfiguration()['items'] ?? []) as $index => $item) {
            $options[(string)(2 ** $index)] = $GLOBALS['LANG']->sL((string)($item['label'] ?? '')) ?: 'Bit ' . ($index + 1);
        }
        return new Field($field->getName(), $context->label, $context->system, FieldType::Select, self::class, options: $options, tab: $context->tab, operators: self::OPERATORS);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        $expr = $queryBuilder->expr();
        $name = $field->id;
        if (in_array($operator, ['is_empty', 'is_not_empty'], true)) {
            return $operator === 'is_empty'
                ? (string)$expr->or($expr->isNull($name), $expr->eq($name, 0))
                : (string)$expr->and($expr->isNotNull($name), $expr->neq($name, 0));
        }
        if (!isset($field->options[$value])) {
            return null;
        }
        $bit = (int)$value;
        $hasBit = $expr->comparison('(' . $expr->bitAnd($name, $bit) . ')', '=', $bit);
        return match ($operator) {
            'has' => $hasBit,
            'has_not' => 'NOT (' . $hasBit . ')',
            default => null,
        };
    }
}
