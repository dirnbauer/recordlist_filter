<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Filter;

use GeorgRinger\RecordlistFilter\Filter\FilterApplier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class FilterApplierTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['georgringer/recordlist-filter'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_users.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    public static function singleRuleProvider(): \Generator
    {
        yield 'string equal' => [['field' => 'username', 'operator' => 'equal', 'value' => 'bob'], [2]];
        yield 'string not equal' => [['field' => 'username', 'operator' => 'not_equal', 'value' => 'bob'], [1, 3, 4]];
        yield 'string contains' => [['field' => 'name', 'operator' => 'contains', 'value' => 'ar'], [3]];
        yield 'string not contains' => [['field' => 'name', 'operator' => 'not_contains', 'value' => 'ar'], [1, 2, 4]];
        yield 'string begins with' => [['field' => 'name', 'operator' => 'begins_with', 'value' => 'Alice'], [1]];
        yield 'string ends with' => [['field' => 'name', 'operator' => 'ends_with', 'value' => 'Brown'], [2]];
        yield 'email field is empty' => [['field' => 'email', 'operator' => 'is_empty', 'value' => ''], [2]];
        yield 'email field is not empty' => [['field' => 'email', 'operator' => 'is_not_empty', 'value' => ''], [1, 3, 4]];
        yield 'like wildcards are escaped' => [['field' => 'username', 'operator' => 'contains', 'value' => '%'], [4]];
        yield 'uid equal' => [['field' => 'uid', 'operator' => 'equal', 'value' => '2'], [2]];
        yield 'uid less than' => [['field' => 'uid', 'operator' => 'less', 'value' => '3'], [1, 2]];
        yield 'uid greater than' => [['field' => 'uid', 'operator' => 'greater', 'value' => '3'], [4]];
        yield 'pid equal' => [['field' => 'pid', 'operator' => 'equal', 'value' => '0'], [1, 2, 3, 4]];
        yield 'date greater than' => [['field' => 'crdate', 'operator' => 'greater', 'value' => '2024-01-01T00:00'], [2, 3, 4]];
        yield 'date less than' => [['field' => 'crdate', 'operator' => 'less', 'value' => '2024-01-01T00:00'], [1]];
        yield 'boolean equal true' => [['field' => 'disable', 'operator' => 'equal', 'value' => '1'], [2]];
        yield 'boolean equal false' => [['field' => 'disable', 'operator' => 'equal', 'value' => '0'], [1, 3, 4]];
        yield 'relation list has' => [['field' => 'usergroup', 'operator' => 'has', 'value' => '2'], [1, 2]];
        yield 'relation list has not' => [['field' => 'usergroup', 'operator' => 'has_not', 'value' => '2'], [3, 4]];
        yield 'relation list is empty' => [['field' => 'usergroup', 'operator' => 'is_empty', 'value' => ''], [3]];
        yield 'relation list is not empty' => [['field' => 'usergroup', 'operator' => 'is_not_empty', 'value' => ''], [1, 2, 4]];
        yield 'relation list count equal' => [['field' => 'usergroup', 'operator' => 'count_equal', 'value' => '1'], [2, 4]];
        yield 'relation list count equal zero' => [['field' => 'usergroup', 'operator' => 'count_equal', 'value' => '0'], [3]];
        yield 'relation list count greater' => [['field' => 'usergroup', 'operator' => 'count_greater', 'value' => '1'], [1]];
        yield 'relation list count less' => [['field' => 'usergroup', 'operator' => 'count_less', 'value' => '2'], [2, 3, 4]];
        yield 'relation list count with a negative number is ignored' => [['field' => 'usergroup', 'operator' => 'count_equal', 'value' => '-1'], [1, 2, 3, 4]];
        yield 'relation list count with no number is ignored' => [['field' => 'usergroup', 'operator' => 'count_equal', 'value' => 'many'], [1, 2, 3, 4]];
        yield 'relation list has group 1' => [['field' => 'usergroup', 'operator' => 'has', 'value' => '1'], [1, 4]];
    }

    #[Test]
    #[DataProvider('singleRuleProvider')]
    public function singleRuleFiltersRecords(array $rule, array $expectedUids): void
    {
        self::assertSame($expectedUids, $this->filter(['condition' => 'AND', 'not' => false, 'rules' => [$rule]]));
    }

    #[Test]
    public function notInvertsTheGroup(): void
    {
        $tree = ['condition' => 'AND', 'not' => true, 'rules' => [['field' => 'uid', 'operator' => 'less', 'value' => '3']]];

        self::assertSame([3, 4], $this->filter($tree));
    }

    #[Test]
    public function nestedGroupsCombineAndWithOr(): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [
            ['field' => 'disable', 'operator' => 'equal', 'value' => '0'],
            ['condition' => 'OR', 'not' => false, 'rules' => [
                ['field' => 'username', 'operator' => 'equal', 'value' => 'alice'],
                ['field' => 'username', 'operator' => 'equal', 'value' => 'carol'],
                ['field' => 'username', 'operator' => 'equal', 'value' => 'bob'],
            ]],
        ]];

        self::assertSame([1, 3], $this->filter($tree));
    }

    #[Test]
    public function orGroupMatchesAnyRule(): void
    {
        $tree = ['condition' => 'OR', 'not' => false, 'rules' => [
            ['field' => 'uid', 'operator' => 'equal', 'value' => '1'],
            ['field' => 'uid', 'operator' => 'equal', 'value' => '4'],
        ]];

        self::assertSame([1, 4], $this->filter($tree));
    }

    public static function ignoredRuleProvider(): \Generator
    {
        yield 'empty value' => [['field' => 'username', 'operator' => 'contains', 'value' => '']];
        yield 'empty number value' => [['field' => 'uid', 'operator' => 'less', 'value' => '']];
        yield 'non numeric number value' => [['field' => 'uid', 'operator' => 'equal', 'value' => 'abc']];
        yield 'unknown field' => [['field' => 'does_not_exist', 'operator' => 'equal', 'value' => 'x']];
        yield 'password field' => [['field' => 'password', 'operator' => 'contains', 'value' => 'x']];
        yield 'sql in field name' => [['field' => 'uid) OR (1=1', 'operator' => 'equal', 'value' => '1']];
        yield 'unknown operator' => [['field' => 'username', 'operator' => 'regexp', 'value' => '.*']];
        yield 'operator of another type' => [['field' => 'username', 'operator' => 'less', 'value' => 'x']];
        yield 'relation value not in options' => [['field' => 'usergroup', 'operator' => 'has', 'value' => '99']];
        yield 'relation operator without value' => [['field' => 'usergroup', 'operator' => 'has', 'value' => '']];
        yield 'missing keys' => [['value' => 'x']];
    }

    #[Test]
    #[DataProvider('ignoredRuleProvider')]
    public function invalidRulesAreIgnored(array $rule): void
    {
        self::assertSame([1, 2, 3, 4], $this->filter(['condition' => 'AND', 'not' => false, 'rules' => [$rule]]));
    }

    #[Test]
    public function aValueIsNeverInterpretedAsSql(): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'username', 'operator' => 'equal', 'value' => "x' OR '1'='1"]]];

        self::assertSame([], $this->filter($tree));
    }

    #[Test]
    public function groupsBeyondTheMaximumDepthAreIgnored(): void
    {
        $leaf = ['field' => 'uid', 'operator' => 'equal', 'value' => '1'];
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'uid', 'operator' => 'greater', 'value' => '0']]];
        $node = &$tree;
        for ($i = 0; $i < 6; $i++) {
            $node['rules'][] = ['condition' => 'AND', 'not' => false, 'rules' => []];
            $node = &$node['rules'][array_key_last($node['rules'])];
        }
        $node['rules'][] = $leaf;
        unset($node);

        self::assertSame([1, 2, 3, 4], $this->filter($tree));
    }

    #[Test]
    public function rulesBeyondTheMaximumCountAreIgnored(): void
    {
        $rules = array_fill(0, 50, ['field' => 'uid', 'operator' => 'greater', 'value' => '0']);
        $rules[] = ['field' => 'uid', 'operator' => 'equal', 'value' => '1'];

        self::assertSame([1, 2, 3, 4], $this->filter(['condition' => 'AND', 'not' => false, 'rules' => $rules]));
    }

    public static function appliesToProvider(): \Generator
    {
        yield 'single table view of the filtered table' => [[], 'fe_users', 'fe_users', true];
        yield 'single table view of another table' => [['overview' => true], 'fe_users', 'pages', false];
        yield 'list of all tables without overview flag' => [[], 'fe_users', '', false];
        yield 'list of all tables with overview flag' => [['overview' => true], 'fe_users', '', true];
        yield 'list of all tables with overview flag off' => [['overview' => false], 'fe_users', '', false];
    }

    #[Test]
    #[DataProvider('appliesToProvider')]
    public function appliesToDecidesWhereAFilterTakesEffect(array $group, string $table, string $requestedTable, bool $expected): void
    {
        self::assertSame($expected, $this->get(FilterApplier::class)->appliesTo($group, $table, $requestedTable));
    }

    /**
     * @return int[]
     */
    private function filter(array $tree): array
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable('fe_users');
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->select('uid')->from('fe_users')->orderBy('uid');
        $this->get(FilterApplier::class)->apply($queryBuilder, 'fe_users', $tree);

        return array_map('intval', $queryBuilder->executeQuery()->fetchFirstColumn());
    }
}
