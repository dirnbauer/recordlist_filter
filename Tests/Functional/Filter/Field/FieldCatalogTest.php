<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Filter\Field;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldCatalog;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class FieldCatalogTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['georgringer/recordlist-filter'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/fe_users.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    #[Test]
    public function systemFieldsAreSeparatedAndUnsupportedTypesLeftOut(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields('fe_users');

        self::assertFalse($fields['username']->system);
        self::assertFalse($fields['email']->system);
        self::assertSame('relation', $fields['usergroup']->type->value);
        self::assertSame(['1' => 'g1', '2' => 'g2'], array_map(static fn(string $label): string => preg_replace('/ \[\d+\]$/', '', $label), $fields['usergroup']->options));
        foreach (['uid', 'pid', 'crdate', 'tstamp', 'disable'] as $name) {
            self::assertTrue($fields[$name]->system, $name);
        }
        self::assertArrayNotHasKey('password', $fields);
        // files are offered, but only to ask whether and how many there are
        self::assertSame(['is_empty', 'is_not_empty', 'count_equal', 'count_less', 'count_greater'], $fields['image']->operators());
        self::assertSame([], $fields['image']->options);
    }

    #[Test]
    public function theDisableFieldIsShownTheOtherWayRound(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields('fe_users');

        self::assertTrue($fields['disable']->inverted);
        self::assertTrue($fields['disable']->toArray()['inverted']);
    }

    #[Test]
    public function aFieldIsHandedToTheEditorWithoutAnythingAboutItsStorage(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields('fe_users');

        self::assertSame(['id', 'label', 'group', 'type', 'operators', 'options', 'tab'], array_keys($fields['usergroup']->toArray()));
        self::assertSame('system', $fields['crdate']->toArray()['group']);
        self::assertSame(['id', 'label', 'group', 'type', 'operators', 'options', 'tab', 'format', 'native'], array_keys($fields['crdate']->toArray()));
    }

    #[Test]
    public function systemFieldsAreLabelledInTheLanguageOfTheBackendUser(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields('fe_users');
        self::assertSame(['UID', 'Page ID (pid)', 'Created (crdate)', 'Last modified (tstamp)'], [$fields['uid']->label, $fields['pid']->label, $fields['crdate']->label, $fields['tstamp']->label]);

        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create('de');
        $fields = $this->get(FieldCatalog::class)->getFields('fe_users');
        self::assertSame(['UID', 'Seiten-ID (pid)', 'Erstellt (crdate)', 'Zuletzt geändert (tstamp)'], [$fields['uid']->label, $fields['pid']->label, $fields['crdate']->label, $fields['tstamp']->label]);
    }

    #[Test]
    public function anUnknownTableHasNoFields(): void
    {
        self::assertSame([], $this->get(FieldCatalog::class)->getFields('does_not_exist'));
    }

    #[Test]
    public function systemFieldsAreSortedByLabel(): void
    {
        $labels = array_values(array_map(
            static fn(Field $field): string => $field->label,
            array_filter($this->get(FieldCatalog::class)->getFields('fe_users'), static fn(Field $field): bool => $field->system)
        ));
        $sorted = $labels;
        usort($sorted, strnatcasecmp(...));

        self::assertGreaterThan(3, count($labels));
        self::assertSame($sorted, $labels);
    }

    #[Test]
    public function systemFieldsComeAfterTheOtherFields(): void
    {
        $system = array_values(array_map(static fn(Field $field): bool => $field->system, $this->get(FieldCatalog::class)->getFields('fe_users')));

        self::assertSame(
            [...array_filter($system, static fn(bool $isSystem): bool => !$isSystem), ...array_filter($system, static fn(bool $isSystem): bool => $isSystem)],
            $system
        );
    }
}
