<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\StaticSelectFieldType;

/**
 * A select with the items of the TCA that holds several values: they are stored as a comma separated list.
 * A rule asks for one value of the list.
 */
final readonly class MultiSelectHandler implements FieldHandler
{
    private const OPERATORS = ['has', 'has_not', 'is_empty', 'is_not_empty'];
    private const MULTIPLE_RENDER_TYPES = ['selectCheckBox', 'selectMultipleSideBySide'];

    public static function isMultiValue(FieldTypeInterface $field): bool
    {
        if (!$field instanceof StaticSelectFieldType) {
            return false;
        }
        $configuration = $field->getConfiguration();
        return (int)($configuration['maxitems'] ?? 1) > 1
            || !empty($configuration['multiple'])
            || in_array($configuration['renderType'] ?? '', self::MULTIPLE_RENDER_TYPES, true);
    }

    public function supports(FieldTypeInterface $field): bool
    {
        return self::isMultiValue($field) && !ProcessedSelectHandler::hasProcessedItems($field);
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        $options = [];
        foreach ($field instanceof StaticSelectFieldType ? $field->getItems() : [] as $item) {
            if (!$item->isDivider()) {
                $options[(string)$item->getValue()] = $GLOBALS['LANG']->sL($item->getLabel());
            }
        }
        return new Field($field->getName(), $context->label, $context->system, FieldType::Select, self::class, options: $options, tab: $context->tab, operators: self::OPERATORS);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        $expr = $queryBuilder->expr();
        $name = $field->id;
        $empty = (string)$expr->or($expr->isNull($name), $expr->eq($name, $queryBuilder->quote('')));
        if (in_array($operator, ['has', 'has_not'], true) && !isset($field->options[$value])) {
            return null;
        }
        $has = $expr->inSet($name, $queryBuilder->quote($value));
        return match ($operator) {
            'has' => $has,
            'has_not' => 'NOT (' . $has . ')',
            'is_empty' => $empty,
            'is_not_empty' => 'NOT (' . $empty . ')',
            default => null,
        };
    }
}
