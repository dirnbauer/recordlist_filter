<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\EmailFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\Field\InputFieldType;
use TYPO3\CMS\Core\Schema\Field\LinkFieldType;
use TYPO3\CMS\Core\Schema\Field\SlugFieldType;
use TYPO3\CMS\Core\Schema\Field\TextFieldType;
/**
 * Text-like fields: the value is compared as text.
 */
final readonly class StringHandler implements FieldHandler
{
    public function __construct(private ScalarConditions $conditions) {}

    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof InputFieldType
            || $field instanceof TextFieldType
            || $field instanceof EmailFieldType
            || $field instanceof SlugFieldType
            || $field instanceof LinkFieldType;
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        return new Field($field->getName(), $context->label, $context->system, FieldType::String, self::class, tab: $context->tab);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        return $this->conditions->build($queryBuilder, $field, $operator, $value);
    }
}
