<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Query;

/**
 * One page of the records a query found.
 */
final readonly class QueryResult
{
    /**
     * @param array<string, string> $columns label of each column by field name, in the order to show them
     * @param list<array<string, string>> $rows the cells of each record by field name, as shortened text
     */
    public function __construct(
        public array $columns,
        public array $rows,
        public int $total,
        public int $page,
        public int $pages,
    ) {}
}
