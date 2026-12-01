<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use Doctrine\DBAL\ParameterType;
use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\CheckboxFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
final readonly class BooleanHandler implements FieldHandler
{
    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof CheckboxFieldType && !BitmaskHandler::isBitmask($field);
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        $item = $field->getConfiguration()['items'][0] ?? [];
        $options = [];
        foreach (['1' => 'labelChecked', '0' => 'labelUnchecked'] as $value => $key) {
            if (($item[$key] ?? '') !== '') {
                $options[$value] = $GLOBALS['LANG']->sL($item[$key]);
            }
        }
        return new Field($field->getName(), $context->label, $context->system, FieldType::Boolean, self::class, options: $options, tab: $context->tab, inverted: (bool)($item['invertStateDisplay'] ?? false));
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        return $queryBuilder->expr()->eq($field->id, $queryBuilder->createNamedParameter((int)(bool)$value, ParameterType::INTEGER));
    }
}
