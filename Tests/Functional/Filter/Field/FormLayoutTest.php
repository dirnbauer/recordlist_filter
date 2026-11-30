<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Filter\Field;

use GeorgRinger\RecordlistFilter\Filter\Field\FieldCatalog;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * The fixture table shows `title, restricted, groups_mm, categories` under "Main", the date fields under
 * "Dates" and the palette field `in_palette` under "Access". `not_in_type` is in no type.
 */
final class FormLayoutTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'georgringer/recordlist-filter',
        __DIR__ . '/../../Fixtures/Extensions/test_date_fields',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/be_users.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    #[Test]
    public function fieldsComeInTheOrderOfTheFormAndCarryTheirTab(): void
    {
        $fields = array_filter($this->get(FieldCatalog::class)->getFields('tx_testdatefields_record'), static fn($field): bool => !$field->system);

        self::assertSame(
            ['title', 'restricted', 'groups_mm', 'categories', 'inputdatetime_1', 'inputdatetime_2', 'inputdatetime_3', 'inputdatetime_4', 'inputdatetime_5', 'inputdatetime_6', 'inputdatetime_12', 'inputdatetime_13', 'in_palette'],
            array_keys($fields)
        );
        self::assertSame(['Main', 'Main', 'Main', 'Main'], array_values(array_map(static fn($field): ?string => $field->tab, array_slice($fields, 0, 4))));
        self::assertSame('Dates', $fields['inputdatetime_5']->tab);
        self::assertSame('Access', $fields['in_palette']->tab);
    }

    #[Test]
    public function aTabIsHandedToTheEditorForFieldsButNotForSystemFields(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields('tx_testdatefields_record');

        self::assertSame('Main', $fields['title']->toArray()['tab']);
        self::assertNull($fields['uid']->toArray()['tab']);
    }

    #[Test]
    public function tabLabelsAreTranslatedInTheLanguageOfTheUser(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields('fe_users');

        $tabs = array_unique(array_filter(array_map(static fn($field): ?string => $field->system ? null : $field->tab, $fields)));
        self::assertContains('General', $tabs);
        foreach ($tabs as $tab) {
            self::assertStringNotContainsString('LLL:', $tab);
        }
    }
}
