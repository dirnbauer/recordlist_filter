<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter;

use TYPO3\CMS\Core\Database\Query\Expression\CompositeExpression;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Versioning\VersionState;

/**
 * The SQL that makes the queries of this extension follow the workspace of the backend user.
 *
 * The core does not read the records of a workspace with one query: it reads the live rows and the new and moved
 * rows of the workspace, then it swaps each live row for its version. Where this extension decides in SQL, it has
 * to look at the version of a record wherever there is one. In the live workspace and for a table without versions
 * there is none to look at, the SQL is the plain one.
 */
final readonly class WorkspaceOverlay
{
    private const VERSION_ALIAS = 'recordlist_filter_version';

    public function __construct(
        private TcaSchemaFactory $schemaFactory,
    ) {}

    /**
     * Restricts the rows of a table to its records as the workspace has them, one row for each: the live rows
     * without a version, and the rows of the workspace (versions, new and moved records) except those of records
     * that are deleted there. A version and a moved record hold the uid of their live record in `t3ver_oid`.
     * Where no row has a version, this is the workspace restriction of the core.
     */
    public function buildRecordsRestriction(QueryBuilder $queryBuilder, string $table): CompositeExpression
    {
        $expr = $queryBuilder->expr();
        if (!$this->isActive($table)) {
            return (new WorkspaceRestriction($this->getWorkspaceId()))->buildExpression([$table => $table], $expr);
        }
        return $expr->or(
            $expr->and(
                $expr->eq($table . '.t3ver_wsid', 0),
                $expr->eq($table . '.t3ver_oid', 0),
                'NOT ' . $this->hasVersion($queryBuilder, $table),
            ),
            $expr->and(
                $expr->eq($table . '.t3ver_wsid', $this->getWorkspaceId()),
                $expr->neq($table . '.t3ver_state', VersionState::DELETE_PLACEHOLDER->value),
            ),
        );
    }

    /**
     * Whether the rows of the table can have a version that is shown instead of them.
     */
    private function isActive(string $table): bool
    {
        return $this->getWorkspaceId() > 0
            && $this->schemaFactory->has($table)
            && $this->schemaFactory->get($table)->isWorkspaceAware();
    }

    /**
     * A condition that is true for a row that has a version in the workspace. The core does not expect a version
     * that is deleted softly, but leaves it out when it looks for the version of a record. So does this class.
     */
    private function hasVersion(QueryBuilder $queryBuilder, string $table): string
    {
        $expr = $queryBuilder->expr();
        $isVersionOfRow = $expr->and(
            $expr->eq(self::VERSION_ALIAS . '.t3ver_oid', $queryBuilder->quoteIdentifier($table . '.uid')),
            $expr->eq(self::VERSION_ALIAS . '.t3ver_wsid', $this->getWorkspaceId()),
            (new DeletedRestriction())->buildExpression([self::VERSION_ALIAS => $table], $expr),
        );
        return 'EXISTS (SELECT 1 FROM ' . $queryBuilder->quoteIdentifier($table) . ' ' . $queryBuilder->quoteIdentifier(self::VERSION_ALIAS)
            . ' WHERE ' . $isVersionOfRow . ')';
    }

    private function getWorkspaceId(): int
    {
        return (int)($GLOBALS['BE_USER']->workspace ?? 0);
    }
}
