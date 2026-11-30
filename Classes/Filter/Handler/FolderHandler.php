<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\FolderFieldType;

/**
 * Folders are stored by their combined identifier (`1:/path/`). A field for one folder is compared as text, a field for
 * several folders holds a comma separated list and can only be searched in.
 */
final readonly class FolderHandler implements FieldHandler
{
    public function __construct(private ScalarConditions $conditions) {}

    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof FolderFieldType;
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        $single = (int)($field->getConfiguration()['maxitems'] ?? 0) === 1;
        $operators = $single
            ? ['equal', 'not_equal', 'contains', 'not_contains', 'begins_with', 'is_empty', 'is_not_empty']
            : ['contains', 'not_contains', 'is_empty', 'is_not_empty'];
        return new Field($field->getName(), $context->label, $context->system, FieldType::String, self::class, tab: $context->tab, operators: $operators);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        return $this->conditions->build($queryBuilder, $field, $operator, $value);
    }
}
