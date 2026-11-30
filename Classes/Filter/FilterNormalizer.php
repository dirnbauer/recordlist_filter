<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter;

/**
 * Rebuilds a rule tree sent by the browser before it is stored: only known keys, the expected types,
 * bounded strings, depth and number of rules. Whether the user may use a field is decided when the
 * filter is applied, not here.
 */
final readonly class FilterNormalizer
{
    public const MAX_DEPTH = 5;
    public const MAX_RULES = 50;
    private const MAX_FIELD_LENGTH = 64;
    private const MAX_VALUE_LENGTH = 1000;

    public function normalize(array $group, int $depth = 1, int &$count = 0): array
    {
        $normalized = [
            'condition' => ($group['condition'] ?? '') === 'OR' ? 'OR' : 'AND',
            'not' => !empty($group['not']),
            'rules' => [],
        ];
        if ($depth === 1) {
            $normalized['overview'] = !empty($group['overview']);
        }
        foreach (is_array($group['rules'] ?? null) ? $group['rules'] : [] as $child) {
            if (!is_array($child) || ++$count > self::MAX_RULES) {
                continue;
            }
            if (isset($child['rules'])) {
                if ($depth < self::MAX_DEPTH) {
                    $normalized['rules'][] = $this->normalize($child, $depth + 1, $count);
                }
                continue;
            }
            $normalized['rules'][] = [
                'field' => $this->boundedString($child['field'] ?? '', self::MAX_FIELD_LENGTH),
                'operator' => $this->boundedString($child['operator'] ?? '', self::MAX_FIELD_LENGTH),
                'value' => $this->boundedString($child['value'] ?? '', self::MAX_VALUE_LENGTH),
            ];
        }
        return $normalized;
    }

    private function boundedString(mixed $value, int $length): string
    {
        return is_scalar($value) ? mb_substr((string)$value, 0, $length) : '';
    }
}
