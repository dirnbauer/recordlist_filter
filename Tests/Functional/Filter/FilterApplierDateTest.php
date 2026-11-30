<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Filter;

use GeorgRinger\RecordlistFilter\Filter\Field\FieldCatalog;
use GeorgRinger\RecordlistFilter\Filter\FilterApplier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Fields of the fixture table `tx_testdatefields_record`, with these values (1 / 2 / 3 = unset):
 *
 * inputdatetime_1  integer, format date        2024-03-10 12:00 / 2024-03-11 12:00 / 0
 * inputdatetime_2  dbType date                 2024-03-10 / 2024-03-11 / NULL
 * inputdatetime_3  integer, format datetime    2024-03-10 12:00 / 2024-03-10 13:00 / 0
 * inputdatetime_4  dbType datetime             2024-03-10 12:00 / 2024-03-11 13:00 / NULL
 * inputdatetime_5  integer, format time        12:00 / 13:00 / 00:00
 * inputdatetime_6  integer, format timesec     12:00:00 / 12:00:01 / 00:00:00
 * inputdatetime_12 dbType time, format time    12:00 / 13:00 / NULL
 * inputdatetime_13 dbType time, format timesec 12:00:00 / 12:00:01 / NULL
 */
final class FilterApplierDateTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'georgringer/recordlist-filter',
        __DIR__ . '/../Fixtures/Extensions/test_date_fields',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tx_testdatefields_record.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    public static function dateRuleProvider(): \Generator
    {
        yield 'integer date equal covers the whole day' => ['inputdatetime_1', 'equal', '2024-03-10', [1]];
        yield 'integer date equal ignores a time' => ['inputdatetime_1', 'equal', '2024-03-10T23:59', [1]];
        yield 'integer date not equal' => ['inputdatetime_1', 'not_equal', '2024-03-10', [2, 3]];
        yield 'integer date less leaves out unset' => ['inputdatetime_1', 'less', '2024-03-11', [1]];
        yield 'integer date greater is after the day' => ['inputdatetime_1', 'greater', '2024-03-10', [2]];
        yield 'integer date is empty' => ['inputdatetime_1', 'is_empty', '', [3]];
        yield 'integer date is not empty' => ['inputdatetime_1', 'is_not_empty', '', [1, 2]];
        yield 'integer datetime equal covers the minute' => ['inputdatetime_3', 'equal', '2024-03-10T12:00', [1]];
        yield 'integer datetime greater is after the minute' => ['inputdatetime_3', 'greater', '2024-03-10T12:00', [2]];
        yield 'integer datetime less leaves out unset' => ['inputdatetime_3', 'less', '2024-03-10T13:00', [1]];
        yield 'native date equal' => ['inputdatetime_2', 'equal', '2024-03-10', [1]];
        yield 'native date greater' => ['inputdatetime_2', 'greater', '2024-03-10', [2]];
        yield 'native date less leaves out null' => ['inputdatetime_2', 'less', '2024-03-12', [1, 2]];
        yield 'native date is empty' => ['inputdatetime_2', 'is_empty', '', [3]];
        yield 'native date is not empty' => ['inputdatetime_2', 'is_not_empty', '', [1, 2]];
        yield 'native datetime equal' => ['inputdatetime_4', 'equal', '2024-03-10T12:00', [1]];
        yield 'native datetime not equal' => ['inputdatetime_4', 'not_equal', '2024-03-10T12:00', [2]];
        yield 'native datetime less' => ['inputdatetime_4', 'less', '2024-03-11T00:00', [1]];
        yield 'integer time equal' => ['inputdatetime_5', 'equal', '12:00', [1]];
        yield 'integer time greater' => ['inputdatetime_5', 'greater', '12:00', [2]];
        yield 'integer time less includes midnight' => ['inputdatetime_5', 'less', '13:00', [1, 3]];
        yield 'integer timesec equal covers the second' => ['inputdatetime_6', 'equal', '12:00:01', [2]];
        yield 'integer timesec equal without seconds is the full second' => ['inputdatetime_6', 'equal', '12:00', [1]];
        yield 'native time equal' => ['inputdatetime_12', 'equal', '13:00', [2]];
        yield 'native time less leaves out null' => ['inputdatetime_12', 'less', '13:00', [1]];
        yield 'native timesec greater' => ['inputdatetime_13', 'greater', '12:00:00', [2]];
        yield 'native timesec is empty' => ['inputdatetime_13', 'is_empty', '', [3]];
        yield 'a date alone on a datetime field means midnight' => ['inputdatetime_3', 'equal', '2024-03-10', []];
    }

    #[Test]
    #[DataProvider('dateRuleProvider')]
    public function dateFieldsAreComparedAccordingToFormatAndStorage(string $field, string $operator, string $value, array $expectedUids): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => $field, 'operator' => $operator, 'value' => $value]]];

        self::assertSame($expectedUids, $this->filter($tree));
    }

    public static function invalidValueProvider(): \Generator
    {
        yield 'text' => ['inputdatetime_1', 'garbage'];
        yield 'impossible date' => ['inputdatetime_1', '2024-13-45'];
        yield 'time for a date field' => ['inputdatetime_1', '12:00'];
        yield 'date for a time field' => ['inputdatetime_5', '2024-03-10'];
        yield 'empty' => ['inputdatetime_2', ''];
    }

    #[Test]
    #[DataProvider('invalidValueProvider')]
    public function invalidDateValuesAreIgnored(string $field, string $value): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => $field, 'operator' => 'equal', 'value' => $value]]];

        self::assertSame([1, 2, 3], $this->filter($tree));
    }

    #[Test]
    public function getFieldsDescribesFormatAndStorage(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields('tx_testdatefields_record');

        self::assertSame(['date', null], [$fields['inputdatetime_1']->dateFormat, $fields['inputdatetime_1']->nativeType]);
        self::assertSame(['date', 'date'], [$fields['inputdatetime_2']->dateFormat, $fields['inputdatetime_2']->nativeType]);
        self::assertSame(['datetime', null], [$fields['inputdatetime_3']->dateFormat, $fields['inputdatetime_3']->nativeType]);
        self::assertSame(['datetime', 'datetime'], [$fields['inputdatetime_4']->dateFormat, $fields['inputdatetime_4']->nativeType]);
        self::assertSame(['time', null], [$fields['inputdatetime_5']->dateFormat, $fields['inputdatetime_5']->nativeType]);
        self::assertSame(['timesec', 'time'], [$fields['inputdatetime_13']->dateFormat, $fields['inputdatetime_13']->nativeType]);
        self::assertSame('date', $fields['inputdatetime_1']->type->value);
    }

    /**
     * @return int[]
     */
    private function filter(array $tree): array
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable('tx_testdatefields_record');
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->select('uid')->from('tx_testdatefields_record')->orderBy('uid');
        $this->get(FilterApplier::class)->apply($queryBuilder, 'tx_testdatefields_record', $tree);

        return array_map('intval', $queryBuilder->executeQuery()->fetchFirstColumn());
    }
}
