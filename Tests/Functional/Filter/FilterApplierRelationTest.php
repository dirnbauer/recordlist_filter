<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Filter;

use GeorgRinger\RecordlistFilter\Filter\FilterApplier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Records 1 to 3 of `tx_testdatefields_record` and their groups in a MM table that other fields share:
 *
 * 1 has the groups 1 and 2, 2 has the group 2, 3 has none for this field (a row of another field points to group 1).
 * The categories are set up the same way, with rows of another field and another table in the shared MM table.
 */
final class FilterApplierRelationTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'georgringer/recordlist-filter',
        __DIR__ . '/../Fixtures/Extensions/test_date_fields',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tx_testdatefields_record.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tx_testdatefields_record_groups_mm.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/sys_category.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/sys_category_record_mm.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    public static function manyToManyProvider(): \Generator
    {
        yield 'has a group' => ['has', '2', [1, 2]];
        yield 'has a group only another field points to' => ['has', '1', [1]];
        yield 'has not' => ['has_not', '1', [2, 3]];
        yield 'is empty ignores the rows of other fields' => ['is_empty', '', [3]];
        yield 'is not empty' => ['is_not_empty', '', [1, 2]];
    }

    #[Test]
    #[DataProvider('manyToManyProvider')]
    public function manyToManyRelationsOnlyCountTheRowsOfTheirOwnField(string $operator, string $value, array $expectedUids): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'groups_mm', 'operator' => $operator, 'value' => $value]]];

        self::assertSame($expectedUids, $this->filter($tree));
    }

    public static function manyToManyCountProvider(): \Generator
    {
        yield 'count equal' => ['count_equal', '2', [1]];
        yield 'count equal one' => ['count_equal', '1', [2]];
        yield 'count equal zero ignores the rows of other fields' => ['count_equal', '0', [3]];
        yield 'count greater' => ['count_greater', '0', [1, 2]];
        yield 'count less' => ['count_less', '2', [2, 3]];
    }

    #[Test]
    #[DataProvider('manyToManyCountProvider')]
    public function manyToManyRelationsCanBeCounted(string $operator, string $value, array $expectedUids): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'groups_mm', 'operator' => $operator, 'value' => $value]]];

        self::assertSame($expectedUids, $this->filter($tree));
    }

    public static function categoryProvider(): \Generator
    {
        yield 'has a category' => ['has', '2', [1, 2]];
        yield 'has a category that only other fields and tables point to' => ['has', '1', [1]];
        yield 'has not' => ['has_not', '1', [2, 3]];
        yield 'is empty ignores the rows of other fields and tables' => ['is_empty', '', [3]];
        yield 'is not empty' => ['is_not_empty', '', [1, 2]];
        yield 'count equal' => ['count_equal', '2', [1]];
        yield 'count equal one' => ['count_equal', '1', [2]];
        yield 'count equal zero ignores the rows of other fields and tables' => ['count_equal', '0', [3]];
        yield 'count greater' => ['count_greater', '0', [1, 2]];
    }

    #[Test]
    #[DataProvider('categoryProvider')]
    public function categoriesOnlyCountTheRowsOfTheirOwnTableAndField(string $operator, string $value, array $expectedUids): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'categories', 'operator' => $operator, 'value' => $value]]];

        self::assertSame($expectedUids, $this->filter($tree));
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
