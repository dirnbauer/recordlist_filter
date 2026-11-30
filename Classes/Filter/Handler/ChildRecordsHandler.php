<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use GeorgRinger\RecordlistFilter\Filter\Field\Relation;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\RelationalFieldTypeInterface;
use TYPO3\CMS\Core\Schema\RelationshipType;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

/**
 * Inline records and files: the records of another table point to this record (`foreign_field`). The column of this
 * record only counts them, so a rule asks whether there are any, or how many. Only children that exist and belong to this
 * field count: not deleted ones, not those of another table or another field that share the child table.
 */
final readonly class ChildRecordsHandler implements FieldHandler
{
    private const EMPTY_OPERATORS = ['is_empty', 'is_not_empty'];

    public function __construct(
        private TcaSchemaFactory $schemaFactory,
        private CountCondition $count,
    ) {}

    public static function isChildRelation(FieldTypeInterface $field): bool
    {
        return $field instanceof RelationalFieldTypeInterface && ($field->getConfiguration()['foreign_field'] ?? '') !== '';
    }

    public function supports(FieldTypeInterface $field): bool
    {
        return self::isChildRelation($field);
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        if (!$field instanceof RelationalFieldTypeInterface) {
            return null;
        }
        $relations = $field->getRelations();
        if (count($relations) !== 1 || !$this->schemaFactory->has($relations[0]->toTable())) {
            return null;
        }
        $configuration = $field->getConfiguration();
        $matchFields = array_filter((array)($configuration['foreign_match_fields'] ?? []), is_scalar(...));
        $foreignTableField = $configuration['foreign_table_field'] ?? null;
        $symmetricField = $configuration['symmetric_field'] ?? null;
        $relation = new Relation(
            $relations[0],
            RelationshipType::OneToMany,
            $matchFields,
            null,
            (string)$configuration['foreign_field'],
            is_string($foreignTableField) && $foreignTableField !== '' ? $foreignTableField : null,
            is_string($symmetricField) && $symmetricField !== '' ? $symmetricField : null,
        );
        return new Field($field->getName(), $context->label, $context->system, FieldType::Relation, self::class, relation: $relation, tab: $context->tab, operators: [...self::EMPTY_OPERATORS, ...CountCondition::OPERATORS]);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        $relation = $field->relation;
        if ($relation === null || $relation->foreignField === null || !in_array($operator, [...self::EMPTY_OPERATORS, ...CountCondition::OPERATORS], true)) {
            return null;
        }
        $childTable = $relation->table();
        $child = $queryBuilder->quoteIdentifier($childTable);
        $parentUid = $queryBuilder->quoteIdentifier($table . '.uid');
        $pointsToParent = $queryBuilder->quoteIdentifier($childTable . '.' . $relation->foreignField) . ' = ' . $parentUid;
        if ($relation->symmetricField !== null) {
            $pointsToParent = '(' . $pointsToParent . ' OR ' . $queryBuilder->quoteIdentifier($childTable . '.' . $relation->symmetricField) . ' = ' . $parentUid . ')';
        }
        $conditions = [$pointsToParent];
        if ($relation->foreignTableField !== null) {
            $conditions[] = $queryBuilder->quoteIdentifier($childTable . '.' . $relation->foreignTableField) . ' = ' . $queryBuilder->createNamedParameter($table);
        }
        foreach ($relation->matchFields as $column => $matchValue) {
            $conditions[] = $queryBuilder->quoteIdentifier($childTable . '.' . $column) . ' = ' . $queryBuilder->createNamedParameter($matchValue);
        }
        // The children are restricted like the core does when it reads them: not deleted, and only those of the live workspace
        foreach ([new DeletedRestriction(), new WorkspaceRestriction((int)($GLOBALS['BE_USER']->workspace ?? 0))] as $restriction) {
            $restrictionExpression = $restriction->buildExpression([$childTable => $childTable], $queryBuilder->expr());
            if ($restrictionExpression->count() > 0) {
                $conditions[] = (string)$restrictionExpression;
            }
        }
        $from = ' FROM ' . $child . ' WHERE ' . implode(' AND ', $conditions);
        if (CountCondition::isCountOperator($operator)) {
            return $this->count->build($queryBuilder, 'SELECT COUNT(*)' . $from, $operator, $value);
        }
        $exists = 'EXISTS (SELECT 1' . $from . ')';
        return $operator === 'is_not_empty' ? $exists : 'NOT ' . $exists;
    }
}
