<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Field;

/**
 * The kinds of input a filterable field maps to. The value is what the editor receives.
 */
enum FieldType: string
{
    case String = 'string';
    case Number = 'number';
    case Date = 'date';
    case Boolean = 'boolean';
    case Color = 'color';
    case Select = 'select';
    case Relation = 'relation';

    /**
     * @return string[]
     */
    public function operators(): array
    {
        return match ($this) {
            self::String => ['equal', 'not_equal', 'contains', 'not_contains', 'begins_with', 'ends_with', 'is_empty', 'is_not_empty'],
            self::Number => ['equal', 'not_equal', 'less', 'greater', 'is_empty', 'is_not_empty'],
            self::Date => ['equal', 'not_equal', 'less', 'greater', 'is_empty', 'is_not_empty'],
            self::Select => ['equal', 'not_equal'],
            self::Boolean => ['equal'],
            self::Color => ['equal', 'not_equal', 'is_empty', 'is_not_empty'],
            self::Relation => ['has', 'has_not', 'is_empty', 'is_not_empty'],
        };
    }
}
