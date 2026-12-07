<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Workspace;

use TYPO3\CMS\Backend\RecordList\DatabaseRecordList;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\WorkspaceAspect;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * The records of the tests in this folder. The live records come from fixtures, everything in a workspace is done by
 * the DataHandler, the way an editor does it.
 *
 * The topics, the records a relation points to:
 *
 * uid  live                            in the workspace
 * 1    Match                           nothing happens
 * 2    Renamed (live title)            is renamed to "Renamed (workspace title)"
 * 3    Deleted in the workspace        is deleted
 * 4    Renamed elsewhere (live title)  nothing happens. In `OTHER_WORKSPACE` it is renamed to "Renamed elsewhere (other title)"
 * -    does not exist                  "New in the workspace" is created
 * -    does not exist                  nothing happens. In `OTHER_WORKSPACE` "New elsewhere" is created, on `EMPTY_PAGE`
 *
 * The page `EMPTY_PAGE` has no live records.
 */
abstract class AbstractWorkspaceTestCase extends FunctionalTestCase
{
    protected const LIVE = 0;
    protected const WORKSPACE = 1;
    protected const OTHER_WORKSPACE = 2;
    protected const ROOT_PAGE = 1;
    protected const EMPTY_PAGE = 2;

    protected array $coreExtensionsToLoad = ['workspaces'];

    protected array $testExtensionsToLoad = [
        'georgringer/recordlist-filter',
        __DIR__ . '/../Fixtures/Extensions/test_workspaces',
    ];

    protected BackendUserAuthentication $backendUser;

    protected function setUp(): void
    {
        parent::setUp();
        // The records are only created for the first test of a test case, the others start from a copy of its database
        $this->withDatabaseSnapshot(function (): void {
            $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
            foreach (['sys_workspace', 'pages', 'tx_testworkspaces_topic'] as $table) {
                $this->importCSVDataSet(__DIR__ . '/../Fixtures/Workspaces/' . $table . '.csv');
            }
            $this->logIn();
            $this->changeRecordsInTheWorkspace();
            $this->changeRecordsInTheOtherWorkspace();
        });
        $this->logIn();
        $this->switchToWorkspace(self::LIVE);
    }

    private function logIn(): void
    {
        $this->backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->backendUser);
    }

    protected function switchToWorkspace(int $workspaceId): void
    {
        $this->backendUser->setWorkspace($workspaceId);
        self::assertSame($workspaceId, $this->backendUser->workspace);
        $this->get(Context::class)->setAspect('workspace', new WorkspaceAspect($workspaceId));
    }

    private function changeRecordsInTheWorkspace(): void
    {
        $this->switchToWorkspace(self::WORKSPACE);

        $this->process(
            ['tx_testworkspaces_topic' => [2 => ['title' => 'Renamed (workspace title)'], 'NEW1' => ['pid' => self::ROOT_PAGE, 'title' => 'New in the workspace']]],
            ['tx_testworkspaces_topic' => [3 => ['delete' => true]]]
        );
    }

    private function changeRecordsInTheOtherWorkspace(): void
    {
        $this->switchToWorkspace(self::OTHER_WORKSPACE);

        $this->process(['tx_testworkspaces_topic' => [
            4 => ['title' => 'Renamed elsewhere (other title)'],
            'NEW1' => ['pid' => self::EMPTY_PAGE, 'title' => 'New elsewhere'],
        ]]);
    }

    /**
     * Runs the DataHandler as the backend user in the current workspace. It must not refuse anything, or the records
     * are not in the state the tests rely on.
     */
    private function process(array $dataMap, array $commandMap = []): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($dataMap, $commandMap);
        $dataHandler->process_datamap();
        $dataHandler->process_cmdmap();
        self::assertSame([], $dataHandler->errorLog);
    }

    /**
     * The number the record list shows in the heading of the table and uses for its pagination.
     */
    protected function countedRows(string $table, int $pageId, ?array $filter = null): int
    {
        return (int)$this->createRecordListQuery($table, $pageId, $filter, false)->count('*')->resetOrderBy()->executeQuery()->fetchOne();
    }

    /**
     * The query of the record list for the single table view of a table, with the listeners of this extension.
     */
    protected function createRecordListQuery(string $table, int $pageId, ?array $filter, bool $addSorting = true): QueryBuilder
    {
        if ($filter === null) {
            unset($this->backendUser->uc['recordlist_filter'][$table]);
        } else {
            $this->backendUser->uc['recordlist_filter'][$table] = $filter;
        }
        $request = (new ServerRequest('https://example.com/typo3/module/content/records', 'GET'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withQueryParams(['id' => $pageId, 'table' => $table]);
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $recordList = GeneralUtility::makeInstance(DatabaseRecordList::class);
        $recordList->setRequest($request);
        $recordList->start($pageId, $table, 1, '', 0, 100);

        return $recordList->getQueryBuilder($table, ['*'], $addSorting, 0, 100);
    }
}
