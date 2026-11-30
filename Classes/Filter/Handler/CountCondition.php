<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * Compares the number of related items with a whole number: the operators `count_equal`, `count_less` and
 * `count_greater`. The number comes as the value of the rule, anything but digits makes the rule void.
 */
final readonly class CountCondition
{
    public const OPERATORS = ['count_equal', 'count_less', 'count_greater'];

    public static function isCountOperator(string $operator): bool
    {
        return in_array($operator, self::OPERATORS, true);
    }

    /**
     * @param string $countExpression an expression that returns the number, for example a `SELECT COUNT(*)` subquery
     */
    public function build(QueryBuilder $queryBuilder, string $countExpression, string $operator, string $value): ?string
    {
        if (!ctype_digit($value) || strlen($value) > 9) {
            return null;
        }
        $comparison = match ($operator) {
            'count_equal' => '=',
            'count_less' => '<',
            'count_greater' => '>',
            default => null,
        };
        if ($comparison === null) {
            return null;
        }
        return $queryBuilder->expr()->comparison('(' . $countExpression . ')', $comparison, $queryBuilder->createNamedParameter((int)$value, ParameterType::INTEGER));
    }
}
