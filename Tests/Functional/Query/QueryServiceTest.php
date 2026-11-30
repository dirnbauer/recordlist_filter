<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Query;

use GeorgRinger\RecordlistFilter\Query\QueryService;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class QueryServiceTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['georgringer/recordlist-filter'];

    private const CONTAINS_A = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'username', 'operator' => 'contains', 'value' => 'a']]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_users.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    #[Test]
    public function theRulesDecideWhichRecordsAreFound(): void
    {
        $result = $this->get(QueryService::class)->search('fe_users', self::CONTAINS_A, [], 1);

        // alice, carol and dave_100% contain an "a", bob does not
        self::assertSame(3, $result->total);
        self::assertSame(['1', '3', '4'], array_column($result->rows, 'uid'));
    }

    #[Test]
    public function withoutRulesEveryRecordIsFound(): void
    {
        $result = $this->get(QueryService::class)->search('fe_users', ['rules' => []], [], 1);

        self::assertSame(4, $result->total);
    }

    #[Test]
    public function uidPidAndTheLabelAreAlwaysShown(): void
    {
        $result = $this->get(QueryService::class)->search('fe_users', self::CONTAINS_A, [], 1);

        self::assertSame(['uid', 'pid', 'username'], array_keys($result->columns));
    }

    #[Test]
    public function chosenColumnsFollowTheFixedOnes(): void
    {
        $result = $this->get(QueryService::class)->search('fe_users', self::CONTAINS_A, ['email', 'name'], 1);

        self::assertSame(['uid', 'pid', 'username', 'email', 'name'], array_keys($result->columns));
        self::assertSame('alice@example.com', $result->rows[0]['email']);
    }

    #[Test]
    public function onlyColumnsOfTheCatalogCanBeChosen(): void
    {
        $result = $this->get(QueryService::class)->search('fe_users', self::CONTAINS_A, ['password', 'no_such_column', 'username; DROP TABLE fe_users'], 1);

        self::assertSame(['uid', 'pid', 'username'], array_keys($result->columns));
    }

    #[Test]
    public function theResultIsPaged(): void
    {
        $service = $this->get(QueryService::class);

        $first = $service->search('fe_users', ['rules' => []], [], 1, 3);
        $second = $service->search('fe_users', ['rules' => []], [], 2, 3);

        self::assertSame([4, 2, 3], [$first->total, $first->pages, count($first->rows)]);
        self::assertSame(['4'], array_column($second->rows, 'uid'));
        self::assertSame(2, $second->page);
    }

    #[Test]
    public function aPageBeyondTheEndIsTheLastPage(): void
    {
        $result = $this->get(QueryService::class)->search('fe_users', ['rules' => []], [], 99, 3);

        self::assertSame(2, $result->page);
        self::assertSame(['4'], array_column($result->rows, 'uid'));
    }

    #[Test]
    public function deletedRecordsAreNotFound(): void
    {
        $this->get(ConnectionPool::class)->getConnectionForTable('fe_users')->update('fe_users', ['deleted' => 1], ['uid' => 1]);

        $result = $this->get(QueryService::class)->search('fe_users', self::CONTAINS_A, [], 1);

        self::assertSame(['3', '4'], array_column($result->rows, 'uid'));
    }

    #[Test]
    public function longValuesAreShortened(): void
    {
        $this->get(ConnectionPool::class)->getConnectionForTable('fe_users')->update('fe_users', ['address' => str_repeat('x', 300)], ['uid' => 1]);

        $result = $this->get(QueryService::class)->search('fe_users', self::CONTAINS_A, ['address'], 1);

        self::assertLessThanOrEqual(101, mb_strlen($result->rows[0]['address']));
        self::assertGreaterThan(50, mb_strlen($result->rows[0]['address']));
    }

    #[Test]
    public function theExportHasAHeaderAndAllRecords(): void
    {
        $csv = $this->get(QueryService::class)->exportCsv('fe_users', self::CONTAINS_A, ['email']);

        $lines = array_values(array_filter(explode("\n", $csv)));
        self::assertSame('"uid","pid","username","email"', $lines[0]);
        self::assertSame('1,0,"alice","alice@example.com"', $lines[1]);
        self::assertCount(4, $lines);
    }

    #[Test]
    public function cellsThatAProgramWouldRunAsAFormulaAreDefused(): void
    {
        $this->get(ConnectionPool::class)->getConnectionForTable('fe_users')->update('fe_users', ['name' => '=HYPERLINK("http://x")'], ['uid' => 1]);

        $csv = $this->get(QueryService::class)->exportCsv('fe_users', self::CONTAINS_A, ['name']);

        self::assertStringContainsString("'=HYPERLINK", $csv);
        self::assertStringNotContainsString(',"=HYPERLINK', $csv);
    }

    #[Test]
    public function aTableWithoutAnyFieldsGivesNothing(): void
    {
        $result = $this->get(QueryService::class)->search('no_such_table', ['rules' => []], [], 1);

        self::assertSame(0, $result->total);
        self::assertSame([], $result->rows);
    }
}
