<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use Doctrine\DBAL\ParameterType;
use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\DateTimeFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;

/**
 * Date and time fields are stored either as integers (timestamp, or seconds since midnight for time
 * formats) or in native database columns (`dbType`). The value is compared as the range that its
 * precision covers: a day for `date`, a minute for `datetime`/`time`, a second for the formats with
 * seconds.
 */
final readonly class DateHandler implements FieldHandler
{
    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof DateTimeFieldType;
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        if (!$field instanceof DateTimeFieldType) {
            return null;
        }
        $native = $field->getPersistenceType();
        return new Field($field->getName(), $context->label, $context->system, FieldType::Date, self::class, dateFormat: $native === 'date' ? 'date' : $field->getFormat(), nativeType: $native, tab: $context->tab);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        $expr = $queryBuilder->expr();
        $name = $field->id;
        $format = (string)$field->dateFormat;
        $native = $field->nativeType;
        $isTimeOfDay = in_array($format, ['time', 'timesec'], true);
        if (in_array($operator, ['is_empty', 'is_not_empty'], true)) {
            if ($native !== null) {
                return $operator === 'is_empty' ? $expr->isNull($name) : $expr->isNotNull($name);
            }
            return $operator === 'is_empty'
                ? (string)$expr->or($expr->isNull($name), $expr->eq($name, 0))
                : (string)$expr->and($expr->isNotNull($name), $expr->neq($name, 0));
        }
        $range = $this->parseRange($value, $format);
        if ($range === null) {
            return null;
        }
        [$from, $to] = $range;
        if ($native !== null) {
            $from = $this->formatNative($from, $native);
            $to = $this->formatNative($to, $native);
        } elseif (!$isTimeOfDay) {
            $from = $from->getTimestamp();
            $to = $to->getTimestamp();
        }
        $type = is_int($from) ? ParameterType::INTEGER : ParameterType::STRING;
        $fromParam = $queryBuilder->createNamedParameter($from, $type);
        $toParam = $queryBuilder->createNamedParameter($to, $type);
        // An empty timestamp (0) is "not set" and is not before anything.
        $isSet = $native === null && !$isTimeOfDay ? $expr->gt($name, 0) : null;
        return match ($operator) {
            'equal' => (string)$expr->and($expr->gte($name, $fromParam), $expr->lt($name, $toParam)),
            'not_equal' => (string)$expr->or($expr->lt($name, $fromParam), $expr->gte($name, $toParam)),
            'less' => (string)$expr->and(...array_filter([$expr->lt($name, $fromParam), $isSet])),
            'greater' => $expr->gte($name, $toParam),
            default => null,
        };
    }

    /**
     * Returns the start and the end (exclusive) of the period the value stands for. Time formats use
     * seconds since midnight as integers, everything else DateTimeImmutable objects.
     *
     * @return array{0: \DateTimeImmutable|int, 1: \DateTimeImmutable|int}|null
     */
    private function parseRange(string $value, string $format): ?array
    {
        if (in_array($format, ['time', 'timesec'], true)) {
            if (!preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', $value, $match)) {
                return null;
            }
            $seconds = (int)$match[1] * 3600 + (int)$match[2] * 60 + ($format === 'timesec' ? (int)($match[3] ?? 0) : 0);
            return [$seconds, $seconds + ($format === 'timesec' ? 1 : 60)];
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2}))?)?$/', $value, $match)
            || !checkdate((int)$match[2], (int)$match[3], (int)$match[1])
        ) {
            return null;
        }
        $hour = $format === 'date' ? 0 : (int)($match[4] ?? 0);
        $minute = $format === 'date' ? 0 : (int)($match[5] ?? 0);
        $second = $format === 'datetimesec' ? (int)($match[6] ?? 0) : 0;
        $from = (new \DateTimeImmutable())->setDate((int)$match[1], (int)$match[2], (int)$match[3])->setTime($hour, $minute, $second);
        $step = match ($format) {
            'date' => '+1 day',
            'datetimesec' => '+1 second',
            default => '+1 minute',
        };
        return [$from, $from->modify($step)];
    }

    private function formatNative(\DateTimeImmutable|int $point, string $native): string
    {
        if (is_int($point)) {
            return sprintf('%02d:%02d:%02d', intdiv($point, 3600), intdiv($point % 3600, 60), $point % 60);
        }
        return $point->format($native === 'date' ? 'Y-m-d' : 'Y-m-d H:i:s');
    }
}
