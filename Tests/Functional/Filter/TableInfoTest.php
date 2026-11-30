<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Filter;

use GeorgRinger\RecordlistFilter\Filter\TableInfo;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class TableInfoTest extends FunctionalTestCase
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

    #[Test]
    public function hasRecordsOnPageIgnoresFiltersAndTellsEmptyPagesApart(): void
    {
        $tableInfo = $this->get(TableInfo::class);

        self::assertTrue($tableInfo->hasRecordsOnPage('fe_users', 0));
        self::assertFalse($tableInfo->hasRecordsOnPage('fe_users', 99));
        self::assertFalse($tableInfo->hasRecordsOnPage('does_not_exist', 0));
    }

    #[Test]
    public function theLabelFallsBackToTheTableName(): void
    {
        $tableInfo = $this->get(TableInfo::class);

        // The core changed the capitalization of this label between 14.3 and 15
        self::assertSame('website user', strtolower($tableInfo->getLabel('fe_users')));
        self::assertSame('does_not_exist', $tableInfo->getLabel('does_not_exist'));
    }

    #[Test]
    public function aTableExistsIfItHasASchema(): void
    {
        self::assertTrue($this->get(TableInfo::class)->exists('fe_users'));
        self::assertFalse($this->get(TableInfo::class)->exists('does_not_exist'));
    }
}
