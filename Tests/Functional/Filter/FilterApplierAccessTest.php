<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Filter;

use GeorgRinger\RecordlistFilter\Filter\Field\FieldCatalog;
use GeorgRinger\RecordlistFilter\Filter\FilterApplier;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Fields of `tx_testdatefields_record` that matter here: `title` is in the type, `restricted` too but
 * needs an explicit allow, `in_palette` is part of a palette of the type, `not_in_type` is in no type.
 */
final class FilterApplierAccessTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'georgringer/recordlist-filter',
        __DIR__ . '/../Fixtures/Extensions/test_date_fields',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tx_testdatefields_record.csv');
    }

    #[Test]
    public function anAdminSeesTheFieldsOfTheTypesButNotTheOnesOutsideOfAnyType(): void
    {
        $fields = $this->fieldNames(1);

        self::assertContains('title', $fields);
        self::assertContains('restricted', $fields);
        self::assertContains('in_palette', $fields);
        self::assertNotContains('not_in_type', $fields);
    }

    #[Test]
    public function aFieldNeedsAnExplicitAllowForAUserWithoutAdminRights(): void
    {
        self::assertContains('restricted', $this->fieldNames(3));
        self::assertNotContains('restricted', $this->fieldNames(4));
        self::assertContains('title', $this->fieldNames(4));
    }

    #[Test]
    public function aFieldOutsideOfAnyTypeStaysHiddenEvenWithAllTheRights(): void
    {
        self::assertNotContains('not_in_type', $this->fieldNames(3));
    }

    #[Test]
    public function aStoredRuleOnAFieldTheUserMayNotUseIsIgnoredWhenItIsApplied(): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'restricted', 'operator' => 'contains', 'value' => 'secret']]];

        // Saved while the permission existed, applied after it was taken away: the rule must not narrow the result.
        self::assertSame([1, 2], $this->appliedAs(3, $tree));
        self::assertSame([1, 2, 3], $this->appliedAs(4, $tree));
    }

    #[Test]
    public function aFieldOutsideOfAnyTypeCannotBeUsedByHandCraftedRules(): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'not_in_type', 'operator' => 'equal', 'value' => 'x']]];

        self::assertSame([1, 2, 3], $this->appliedAs(1, $tree));
    }

    #[Test]
    public function aValueThatIsNoLongerAnOptionIsIgnoredWhenItIsApplied(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_users.csv');
        $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($GLOBALS['BE_USER']);
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'usergroup', 'operator' => 'has', 'value' => '2']]];
        self::assertSame([1, 2], $this->appliedTo('fe_users', $tree));

        $this->get(ConnectionPool::class)->getConnectionForTable('fe_groups')->update('fe_groups', ['deleted' => 1], ['uid' => 2]);

        self::assertSame([1, 2, 3, 4], $this->appliedTo('fe_users', $tree));
    }

    /**
     * @return int[]
     */
    private function appliedAs(int $userUid, array $tree): array
    {
        $backendUser = $this->setUpBackendUser($userUid);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);

        return $this->appliedTo('tx_testdatefields_record', $tree);
    }

    /**
     * @return int[]
     */
    private function appliedTo(string $table, array $tree): array
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->select('uid')->from($table)->orderBy('uid');
        $this->get(FilterApplier::class)->apply($queryBuilder, $table, $tree);

        return array_map('intval', $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    /**
     * @return string[]
     */
    private function fieldNames(int $userUid): array
    {
        $backendUser = $this->setUpBackendUser($userUid);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);

        return array_keys($this->get(FieldCatalog::class)->getFields('tx_testdatefields_record'));
    }
}
