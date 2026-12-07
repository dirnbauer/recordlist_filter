<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Versioning\VersionState;

/**
 * The other tests of this folder rely on what the DataHandler made of the records in the workspaces. This is what
 * they rely on, see the parent class for the story of each record.
 */
final class ScenarioTest extends AbstractWorkspaceTestCase
{
    #[Test]
    public function theWorkspacesHoldTheTopicsInTheExpectedStates(): void
    {
        self::assertSame([
            'Renamed (workspace title): changed in workspace 1',
            'New in the workspace: new in workspace 1',
            'Deleted in the workspace: deleted in workspace 1',
            'Renamed elsewhere (other title): changed in workspace 2',
            'New elsewhere: new in workspace 2',
        ], $this->describeRowsOfWorkspaces('tx_testworkspaces_topic', 'title'));
    }

    /**
     * @return string[] the rows of a table that belong to a workspace, in the order they were created
     */
    private function describeRowsOfWorkspaces(string $table, string $labelColumn): array
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder->select('*')->from($table)->where($queryBuilder->expr()->gt('t3ver_wsid', 0))->orderBy('uid')->executeQuery()->fetchAllAssociative();

        return array_map(static fn(array $row): string => sprintf(
            '%s: %s in workspace %d',
            $row[$labelColumn],
            match (VersionState::from((int)$row['t3ver_state'])) {
                VersionState::DEFAULT_STATE => 'changed',
                VersionState::NEW_PLACEHOLDER => 'new',
                VersionState::DELETE_PLACEHOLDER => 'deleted',
                VersionState::MOVE_POINTER => 'moved',
            },
            $row['t3ver_wsid']
        ), $rows);
    }
}
