<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use Doctrine\DBAL\ParameterType;
use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldAccess;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use GeorgRinger\RecordlistFilter\Filter\Field\Relation;
use GeorgRinger\RecordlistFilter\Filter\Field\RelationOptionsLoader;
use GeorgRinger\RecordlistFilter\Filter\TableInfo;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\CategoryFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\GroupFieldType;
use TYPO3\CMS\Core\Schema\Field\RelationalFieldTypeInterface;
use TYPO3\CMS\Core\Schema\RelationshipType;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

/**
 * Relations stored as a comma separated list, as one uid or in a MM table. The value has to be one of
 * the records offered to the current user. A group for records of several tables stores `table_uid` in the list
 * and the table in the MM table (`tablenames`), its options are the records of all those tables.
 */
final readonly class RelationHandler implements FieldHandler
{
    public function __construct(
        private TcaSchemaFactory $schemaFactory,
        private FieldAccess $access,
        private RelationOptionsLoader $relationOptions,
        private CountCondition $count,
        private TableInfo $tableInfo,
    ) {}

    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof RelationalFieldTypeInterface && !ChildRecordsHandler::isChildRelation($field);
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        if (!$field instanceof RelationalFieldTypeInterface) {
            return null;
        }
        $relation = $this->resolveRelation($field);
        if ($relation === null) {
            return null;
        }
        $options = [];
        $levels = [];
        if ($relation->tables !== []) {
            foreach ($relation->tables as $targetTable) {
                $tableLabel = $this->tableInfo->getLabel($targetTable);
                foreach ($this->relationOptions->load($targetTable) as $uid => $option) {
                    $options[$targetTable . '_' . $uid] = $tableLabel . ': ' . $option['label'];
                }
            }
        } else {
            foreach ($this->relationOptions->load($relation->table(), $relation->parentField) as $uid => $option) {
                $options[(string)$uid] = $option['label'];
                $levels[(string)$uid] = $option['level'];
            }
        }
        $operators = in_array($relation->type, [RelationshipType::List, RelationshipType::ManyToMany], true)
            ? [...FieldType::Relation->operators(), ...CountCondition::OPERATORS]
            : null;
        return new Field($field->getName(), $context->label, $context->system, FieldType::Relation, self::class, options: $options, relation: $relation, levels: $levels, tab: $context->tab, operators: $operators);
    }

    /**
     * The schema calls a category field without MM `1:n`, but without `foreign_field` it holds a list of uids.
     */
    private function getStorageType(RelationalFieldTypeInterface&FieldTypeInterface $field): RelationshipType
    {
        $type = $field->getRelationshipType();
        if ($type === RelationshipType::OneToMany && $field instanceof CategoryFieldType && !isset($field->getConfiguration()['foreign_field'])) {
            return RelationshipType::List;
        }
        return $type;
    }

    private function resolveRelation(RelationalFieldTypeInterface&FieldTypeInterface $field): ?Relation
    {
        $relations = $field->getRelations();
        $type = $this->getStorageType($field);
        if (count($relations) > 1 && $field instanceof GroupFieldType) {
            return $this->resolveGroupOfSeveralTables($field, $relations, $type);
        }
        if (count($relations) !== 1 || !Relation::isSupported($type)) {
            return null;
        }
        $toTable = $relations[0]->toTable();
        if (!$this->schemaFactory->has($toTable) || !$this->access->canReadTable($toTable)) {
            return null;
        }
        $configuration = $field->getConfiguration();
        $matchFields = array_filter((array)($configuration['MM_match_fields'] ?? []), is_scalar(...));
        // The category tree is always built over the `parent` column, the form engine sets it the same way.
        $parentField = $configuration['treeConfig']['parentField'] ?? ($field instanceof CategoryFieldType ? 'parent' : null);
        return new Relation($relations[0], $type, $matchFields, is_string($parentField) ? $parentField : null);
    }

    /**
     * @param \TYPO3\CMS\Core\Schema\ActiveRelation[] $relations
     */
    private function resolveGroupOfSeveralTables(GroupFieldType $field, array $relations, RelationshipType $type): ?Relation
    {
        if (!in_array($type, [RelationshipType::List, RelationshipType::ManyToMany], true)) {
            return null;
        }
        $tables = [];
        foreach ($relations as $relation) {
            $toTable = $relation->toTable();
            if ($toTable === '*') {
                return null;
            }
            // A table the user may not read is left out, like a relation to it as a whole
            if ($this->schemaFactory->has($toTable) && $this->access->canReadTable($toTable)) {
                $tables[] = $toTable;
            }
        }
        if ($tables === []) {
            return null;
        }
        $matchFields = array_filter((array)($field->getConfiguration()['MM_match_fields'] ?? []), is_scalar(...));
        return new Relation($relations[0], $type, $matchFields, null, null, null, null, $tables);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        $relation = $field->relation;
        if ($relation === null) {
            return null;
        }
        $expr = $queryBuilder->expr();
        $name = $field->id;
        if (CountCondition::isCountOperator($operator)) {
            return $this->buildCount($queryBuilder, $table, $field, $relation, $operator, $value);
        }
        $isEmptyCheck = in_array($operator, ['is_empty', 'is_not_empty'], true);
        if (!$isEmptyCheck && !isset($field->options[$value])) {
            return null;
        }
        // For records of several tables the value is `table_uid`: the table is what is in front of the last underscore
        $targetTable = null;
        $uid = (int)$value;
        $listValue = (string)$uid;
        if ($relation->tables !== [] && !$isEmptyCheck) {
            $separator = (int)strrpos($value, '_');
            $targetTable = substr($value, 0, $separator);
            $uid = (int)substr($value, $separator + 1);
            $listValue = $value;
        }
        $exists = '';
        if ($relation->type === RelationshipType::ManyToMany) {
            $exists = $this->buildMmExists($queryBuilder, $table, $relation, $isEmptyCheck ? null : $uid, $targetTable);
        }
        $has = match ($relation->type) {
            RelationshipType::ManyToMany => $exists,
            RelationshipType::OneToOne, RelationshipType::ManyToOne => $expr->eq($name, $queryBuilder->createNamedParameter($uid, ParameterType::INTEGER)),
            default => $expr->inSet($name, $queryBuilder->quote($listValue)),
        };
        $empty = match ($relation->type) {
            RelationshipType::ManyToMany => 'NOT ' . $exists,
            RelationshipType::OneToOne, RelationshipType::ManyToOne => (string)$expr->or($expr->isNull($name), $expr->eq($name, 0)),
            default => (string)$expr->or($expr->isNull($name), $expr->eq($name, $queryBuilder->quote(''))),
        };
        return match ($operator) {
            'has' => $has,
            'has_not' => 'NOT (' . $has . ')',
            'is_empty' => $empty,
            'is_not_empty' => 'NOT (' . $empty . ')',
            default => null,
        };
    }

    /**
     * A row in the MM table for this record (and for the given uid), restricted to the rows of this field
     * if the MM table is shared (`MM_match_fields`).
     */
    /**
     * The number of related items: the rows of the MM table that belong to this field, or the items of the list.
     */
    private function buildCount(QueryBuilder $queryBuilder, string $table, Field $field, Relation $relation, string $operator, string $value): ?string
    {
        if ($relation->type === RelationshipType::ManyToMany) {
            $count = 'SELECT COUNT(*) FROM ' . $queryBuilder->quoteIdentifier((string)$relation->target->manyToManyTable())
                . ' WHERE ' . implode(' AND ', $this->buildMmConditions($queryBuilder, $table, $relation, null));
        } elseif ($relation->type === RelationshipType::List) {
            $column = $queryBuilder->quoteIdentifier($field->id);
            $count = 'CASE WHEN ' . $column . ' IS NULL OR ' . $column . ' = ' . $queryBuilder->quote('')
                . ' THEN 0 ELSE LENGTH(' . $column . ') - LENGTH(REPLACE(' . $column . ', ' . $queryBuilder->quote(',') . ', ' . $queryBuilder->quote('') . ')) + 1 END';
        } else {
            return null;
        }
        return $this->count->build($queryBuilder, $count, $operator, $value);
    }

    private function buildMmExists(QueryBuilder $queryBuilder, string $table, Relation $relation, ?int $uid, ?string $targetTable = null): string
    {
        $mm = $queryBuilder->quoteIdentifier((string)$relation->target->manyToManyTable());
        return 'EXISTS (SELECT 1 FROM ' . $mm . ' WHERE ' . implode(' AND ', $this->buildMmConditions($queryBuilder, $table, $relation, $uid, $targetTable)) . ')';
    }

    /**
     * @return string[]
     */
    private function buildMmConditions(QueryBuilder $queryBuilder, string $table, Relation $relation, ?int $uid, ?string $targetTable = null): array
    {
        [$local, $foreign] = $relation->isOppositeUsage() ? ['uid_foreign', 'uid_local'] : ['uid_local', 'uid_foreign'];
        $mmTable = (string)$relation->target->manyToManyTable();
        $mm = $queryBuilder->quoteIdentifier($mmTable);
        $conditions = [$mm . '.' . $local . ' = ' . $queryBuilder->quoteIdentifier($table . '.uid')];
        if ($uid !== null) {
            $conditions[] = $mm . '.' . $foreign . ' = ' . $queryBuilder->createNamedParameter($uid, ParameterType::INTEGER);
        }
        if ($targetTable !== null) {
            $conditions[] = $mm . '.tablenames = ' . $queryBuilder->createNamedParameter($targetTable);
        }
        foreach ($relation->matchFields as $column => $matchValue) {
            $conditions[] = $queryBuilder->quoteIdentifier($mmTable . '.' . $column) . ' = ' . $queryBuilder->createNamedParameter($matchValue);
        }
        return $conditions;
    }
}
