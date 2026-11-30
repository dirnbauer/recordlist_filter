<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Filter\Field;

use GeorgRinger\RecordlistFilter\Filter\Field\FieldCatalog;
use GeorgRinger\RecordlistFilter\Filter\Field\RelationOptionsLoader;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class RelationOptionsLoaderTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'georgringer/recordlist-filter',
        __DIR__ . '/../../Fixtures/Extensions/test_date_fields',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/sys_category.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    #[Test]
    public function recordsInATreeComeInTreeOrderWithTheirDepth(): void
    {
        $options = $this->get(RelationOptionsLoader::class)->load('sys_category', 'parent');

        self::assertSame(
            ['1' => 0, '2' => 1, '3' => 2, '5' => 0, '4' => 0, '6' => 0, '7' => 1],
            array_map(static fn(array $option): int => $option['level'], $options)
        );
        self::assertSame('News [1]', $options[1]['label']);
        self::assertSame('Archive [3]', $options[3]['label']);
    }

    #[Test]
    public function aRecordWhoseParentIsNotAmongTheOptionsIsARoot(): void
    {
        $options = $this->get(RelationOptionsLoader::class)->load('sys_category', 'parent');

        self::assertSame(0, $options[5]['level']);
    }

    #[Test]
    public function recordsInACycleOfParentsAreStillListed(): void
    {
        $uids = array_keys($this->get(RelationOptionsLoader::class)->load('sys_category', 'parent'));

        self::assertContains(6, $uids);
        self::assertContains(7, $uids);
    }

    #[Test]
    public function recordsWithoutATreeAreSortedByLabelWithoutDepth(): void
    {
        $options = $this->get(RelationOptionsLoader::class)->load('fe_groups');

        self::assertSame(['g1 [1]', 'g2 [2]'], array_column($options, 'label'));
        self::assertSame([0, 0], array_column($options, 'level'));
    }

    #[Test]
    public function aCategoryFieldOffersItsOptionsAsAnOrderedListWithDepth(): void
    {
        $field = $this->get(FieldCatalog::class)->getFields('tx_testdatefields_record')['categories'];

        self::assertSame([1, 2, 3, 5, 4, 6, 7], array_map('intval', array_keys($field->options)));
        $list = $field->toArray()['options'];
        self::assertSame(['value' => '2', 'label' => 'Events [2]', 'level' => 1], $list[1]);
        self::assertSame(['1', '2', '3', '5', '4', '6', '7'], array_column($list, 'value'));
    }
}
