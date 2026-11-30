<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\EventListener;

use GeorgRinger\RecordlistFilter\EventListener\ApplyFilter;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldAccess;
use GeorgRinger\RecordlistFilter\Filter\FilterApplier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\RecordList\DatabaseRecordList;
use TYPO3\CMS\Backend\View\Event\ModifyDatabaseQueryForRecordListingEvent;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class ApplyFilterTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['georgringer/recordlist-filter'];

    private const FILTER = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'uid', 'operator' => 'greater', 'value' => '3']]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_users.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    public static function requestProvider(): \Generator
    {
        yield 'single table view of the filtered table' => [['table' => 'fe_users'], self::FILTER, [4]];
        yield 'list of all tables without the overview flag' => [[], self::FILTER, [1, 2, 3, 4]];
        yield 'list of all tables with the overview flag' => [[], self::FILTER + ['overview' => true], [4]];
        yield 'list of all tables with the overview flag switched off' => [[], self::FILTER + ['overview' => false], [1, 2, 3, 4]];
        yield 'single table view of another table' => [['table' => 'pages'], self::FILTER + ['overview' => true], [1, 2, 3, 4]];
    }

    #[Test]
    #[DataProvider('requestProvider')]
    public function theFilterOnlyAppliesWhereItIsMeantTo(array $queryParams, array $filter, array $expectedUids): void
    {
        $GLOBALS['BE_USER']->uc['recordlist_filter']['fe_users'] = $filter;

        self::assertSame($expectedUids, $this->listedUids($queryParams));
    }

    #[Test]
    public function theTableOfAPostRequestIsUsedAsWell(): void
    {
        $GLOBALS['BE_USER']->uc['recordlist_filter']['fe_users'] = self::FILTER;

        self::assertSame([4], $this->listedUids([], ['table' => 'fe_users']));
    }

    #[Test]
    public function nothingChangesWithoutAStoredFilter(): void
    {
        self::assertSame([1, 2, 3, 4], $this->listedUids(['table' => 'fe_users']));
    }

    #[Test]
    public function aUserWithoutReadAccessToTheTableNeverGetsAFilterApplied(): void
    {
        $backendUser = $this->setUpBackendUser(2);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
        $backendUser->uc['recordlist_filter']['fe_users'] = self::FILTER;

        self::assertSame([1, 2, 3, 4], $this->listedUids(['table' => 'fe_users']));
    }

    #[Test]
    public function aFilterOfAnotherTableDoesNotApply(): void
    {
        $GLOBALS['BE_USER']->uc['recordlist_filter']['pages'] = self::FILTER;

        self::assertSame([1, 2, 3, 4], $this->listedUids(['table' => 'fe_users']));
    }

    #[Test]
    public function aStoredValueThatIsNoFilterIsIgnored(): void
    {
        $GLOBALS['BE_USER']->uc['recordlist_filter']['fe_users'] = 'broken';

        self::assertSame([1, 2, 3, 4], $this->listedUids(['table' => 'fe_users']));
    }

    /**
     * @return int[]
     */
    private function listedUids(array $queryParams, array $parsedBody = []): array
    {
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('https://example.com/typo3/module/content/records', $parsedBody === [] ? 'GET' : 'POST'))
            ->withQueryParams($queryParams)
            ->withParsedBody($parsedBody === [] ? null : $parsedBody);
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable('fe_users');
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->select('uid')->from('fe_users')->orderBy('uid');
        $event = new ModifyDatabaseQueryForRecordListingEvent($queryBuilder, 'fe_users', 0, ['uid'], 0, 100, $this->createStub(DatabaseRecordList::class));

        (new ApplyFilter($this->get(FilterApplier::class), $this->get(FieldAccess::class)))($event);

        return array_map('intval', $event->getQueryBuilder()->executeQuery()->fetchFirstColumn());
    }
}
