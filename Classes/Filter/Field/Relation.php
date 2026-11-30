<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Field;

use TYPO3\CMS\Core\Schema\ActiveRelation;
use TYPO3\CMS\Core\Schema\RelationshipType;

/**
 * What a relation field points to and how it is stored, as the schema describes it (target, MM table and
 * opposite field in the `ActiveRelation`, the kind of storage in the `RelationshipType`), plus the
 * columns that tell apart the rows of a shared MM table.
 */
final readonly class Relation
{
    /**
     * @param array<string, scalar> $matchFields `MM_match_fields`: column and value a MM row has to have
     * @param string|null $parentField column of the target table that holds the parent, if its records form a tree
     * @param string|null $foreignField for child records: the column of the child table that holds the uid of the parent
     * @param string|null $foreignTableField for child records: the column of the child table that holds the table of the parent
     * @param string|null $symmetricField for child records of a symmetric relation: the column that holds the uid from the other side
     * @param string[] $tables for a group of records from several tables: all of them. The value of a rule is then `table_uid`
     */
    public function __construct(
        public ActiveRelation $target,
        public RelationshipType $type,
        public array $matchFields = [],
        public ?string $parentField = null,
        public ?string $foreignField = null,
        public ?string $foreignTableField = null,
        public ?string $symmetricField = null,
        public array $tables = [],
    ) {}

    /**
     * The kinds of storage a filter can compare against.
     */
    public static function isSupported(RelationshipType $type): bool
    {
        return in_array($type, [RelationshipType::ManyToMany, RelationshipType::List, RelationshipType::ManyToOne, RelationshipType::OneToOne], true);
    }

    public function table(): string
    {
        return $this->target->toTable();
    }

    /**
     * Whether the field is the foreign side of a MM table: its records are in `uid_foreign`.
     */
    public function isOppositeUsage(): bool
    {
        return $this->target->isManyToMany() && $this->target->toField() !== null;
    }
}
