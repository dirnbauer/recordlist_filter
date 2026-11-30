<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Query;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldCatalog;
use GeorgRinger\RecordlistFilter\Filter\FilterApplier;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\CsvUtility;

/**
 * Finds the records of a table that match a rule tree, on every page: not deleted ones, and the live ones. The columns
 * are only those the field catalog offers, so what can be asked for is what can be filtered by.
 */
final readonly class QueryService
{
    public const PER_PAGE = 50;
    public const EXPORT_LIMIT = 50000;
    private const MAX_CELL_LENGTH = 100;

    public function __construct(
        private ConnectionPool $connectionPool,
        private FieldCatalog $fieldCatalog,
        private FilterApplier $filterApplier,
        private TcaSchemaFactory $schemaFactory,
    ) {}

    /**
     * @param array<string, mixed> $tree the rule tree, as FilterNormalizer returns it
     * @param string[] $requestedColumns fields to show besides uid, pid and the label
     */
    public function search(string $table, array $tree, array $requestedColumns, int $page, int $perPage = self::PER_PAGE): QueryResult
    {
        $columns = $this->getColumns($table, $requestedColumns);
        if ($columns === []) {
            return new QueryResult([], [], 0, 1, 1);
        }
        $countBuilder = $this->createQueryBuilder($table, $tree);
        $total = (int)$countBuilder->count('*')->executeQuery()->fetchOne();
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));

        $queryBuilder = $this->createQueryBuilder($table, $tree);
        $statement = $queryBuilder->select(...array_keys($columns))
            ->orderBy('uid')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage)
            ->executeQuery();
        $rows = [];
        while (($row = $statement->fetchAssociative()) !== false) {
            $rows[] = array_map($this->shorten(...), $row);
        }
        return new QueryResult($columns, $rows, $total, $page, $pages);
    }

    /**
     * All matching records (up to the export limit) as CSV, the header holds the names of the fields.
     *
     * @param array<string, mixed> $tree
     * @param string[] $requestedColumns
     */
    public function exportCsv(string $table, array $tree, array $requestedColumns): string
    {
        $columns = $this->getColumns($table, $requestedColumns);
        if ($columns === []) {
            return '';
        }
        $statement = $this->createQueryBuilder($table, $tree)
            ->select(...array_keys($columns))
            ->orderBy('uid')
            ->setMaxResults(self::EXPORT_LIMIT)
            ->executeQuery();
        $lines = [CsvUtility::csvValues(array_keys($columns), ',', '"', CsvUtility::TYPE_PREFIX_CONTROLS)];
        while (($row = $statement->fetchAssociative()) !== false) {
            $lines[] = CsvUtility::csvValues(array_map($this->toText(...), $row), ',', '"', CsvUtility::TYPE_PREFIX_CONTROLS);
        }
        return implode("\n", $lines) . "\n";
    }

    /**
     * @param string[] $requested
     * @return array<string, string> label by field name: uid, pid and the label field first, then the requested ones
     */
    public function getColumns(string $table, array $requested): array
    {
        if (!$this->schemaFactory->has($table)) {
            return [];
        }
        $fields = $this->fieldCatalog->getFields($table);
        $schema = $this->schemaFactory->get($table);
        $names = ['uid', 'pid'];
        if ($schema->hasCapability(TcaSchemaCapability::Label)) {
            $names[] = (string)$schema->getCapability(TcaSchemaCapability::Label)->getPrimaryFieldName();
        }
        $columns = [];
        foreach (array_unique([...$names, ...$requested]) as $name) {
            if (isset($fields[$name]) && $fields[$name] instanceof Field) {
                $columns[$name] = $fields[$name]->label;
            }
        }
        return $columns;
    }

    private function createQueryBuilder(string $table, array $tree): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()
            ->add(new DeletedRestriction())
            ->add(new WorkspaceRestriction(0));
        $queryBuilder->from($table);
        $this->filterApplier->apply($queryBuilder, $table, $tree);
        return $queryBuilder;
    }

    private function toText(mixed $value): string
    {
        if (is_resource($value)) {
            return (string)stream_get_contents($value);
        }
        return $value === null ? '' : (string)$value;
    }

    private function shorten(mixed $value): string
    {
        return mb_strimwidth($this->toText($value), 0, self::MAX_CELL_LENGTH, '…');
    }
}
