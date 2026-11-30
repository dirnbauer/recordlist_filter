<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;

/**
 * One kind of field the filter can handle: which schema fields it is responsible for, how the field is offered to
 * the editor, and how a rule on it becomes SQL. What the user may see at all is decided before (FieldAccess).
 */
#[AutoconfigureTag('recordlist_filter.field_handler')]
interface FieldHandler
{
    public function supports(FieldTypeInterface $field): bool;

    /**
     * @return Field|null null if this field cannot be filtered after all (for example a relation to a table the user may not read)
     */
    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field;

    /**
     * @param string $table the table that is queried
     * @return string|null the expression, or null if the rule has to be ignored (for example without a usable value)
     */
    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string;
}
