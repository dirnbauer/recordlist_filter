<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Handler\BitmaskHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\BooleanHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\ChildRecordsHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\ColorHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\CountryHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\DateHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\FolderHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\FieldHandlerRegistry;
use GeorgRinger\RecordlistFilter\Filter\Handler\MultiSelectHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\NumberHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\ProcessedSelectHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\RadioHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\RelationHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\SelectHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\StringHandler;
use GeorgRinger\RecordlistFilter\Filter\Handler\UuidHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class FieldHandlerRegistryTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'georgringer/recordlist-filter',
        __DIR__ . '/../../Fixtures/Extensions/test_field_kinds',
    ];

    public static function responsibilityProvider(): \Generator
    {
        yield 'input' => ['be_users', 'username', StringHandler::class];
        yield 'text' => ['be_users', 'TSconfig', StringHandler::class];
        yield 'email' => ['be_users', 'email', StringHandler::class];
        yield 'number' => ['tt_content', 'imagewidth', NumberHandler::class];
        yield 'datetime' => ['pages', 'starttime', DateHandler::class];
        yield 'checkbox' => ['be_users', 'disable', BooleanHandler::class];
        yield 'checkbox with several items is a bitmask' => ['be_users', 'options', BitmaskHandler::class];
        yield 'static select' => ['pages', 'layout', SelectHandler::class];
        yield 'static select with several values' => ['be_groups', 'file_permissions', MultiSelectHandler::class];
        yield 'static select with check boxes' => ['be_groups', 'tsconfig_includes', MultiSelectHandler::class];
        yield 'select with a foreign table' => ['be_users', 'usergroup', RelationHandler::class];
        yield 'group' => ['be_users', 'db_mountpoints', RelationHandler::class];
        yield 'category' => ['pages', 'categories', RelationHandler::class];
        yield 'color' => ['tx_testfieldkinds_record', 'tint', ColorHandler::class];
        yield 'radio' => ['tx_testfieldkinds_record', 'layout', RadioHandler::class];
        yield 'country' => ['tx_testfieldkinds_record', 'nation', CountryHandler::class];
        yield 'uuid' => ['tx_testfieldkinds_record', 'ident', UuidHandler::class];
        yield 'folder' => ['tx_testfieldkinds_record', 'folder_list', FolderHandler::class];
        yield 'inline with a foreign field' => ['tx_testfieldkinds_record', 'children', ChildRecordsHandler::class];
        yield 'file' => ['tx_testfieldkinds_record', 'images', ChildRecordsHandler::class];
        yield 'select with items from a function' => ['be_users', 'lang', ProcessedSelectHandler::class];
        yield 'select with several values from a function' => ['be_users', 'userMods', ProcessedSelectHandler::class];
        yield 'select with items and a function' => ['tx_testfieldkinds_record', 'code_mixed', ProcessedSelectHandler::class];
        yield 'password has no handler' => ['be_users', 'password', null];
        yield 'flex has no handler' => ['tt_content', 'pi_flexform', null];
        yield 'passthrough has no handler' => ['be_groups', 'tables_select', null];
    }

    #[Test]
    #[DataProvider('responsibilityProvider')]
    public function theHandlerOfAFieldIsTheOneResponsibleForItsKind(string $table, string $field, ?string $expected): void
    {
        $schemaField = $this->get(TcaSchemaFactory::class)->get($table)->getField($field);

        $handler = $this->get(FieldHandlerRegistry::class)->forSchemaField($schemaField);

        self::assertSame($expected, $handler === null ? null : $handler::class);
    }

    #[Test]
    public function aHandlerIsFoundByTheNameAFieldCarries(): void
    {
        $registry = $this->get(FieldHandlerRegistry::class);

        self::assertInstanceOf(DateHandler::class, $registry->get(DateHandler::class));
        self::assertNull($registry->get('Not\\A\\Handler'));
    }

    #[Test]
    public function noTwoHandlersAreResponsibleForTheSameField(): void
    {
        $registry = $this->get(FieldHandlerRegistry::class);
        $handlers = array_map($registry->get(...), [
            StringHandler::class, NumberHandler::class, DateHandler::class, BooleanHandler::class, BitmaskHandler::class,
            SelectHandler::class, MultiSelectHandler::class, RelationHandler::class, ColorHandler::class, RadioHandler::class,
            CountryHandler::class, UuidHandler::class, FolderHandler::class, ChildRecordsHandler::class,
            ProcessedSelectHandler::class,
        ]);

        foreach ($this->get(TcaSchemaFactory::class)->all() as $table => $schema) {
            foreach ($schema->getFields() as $field) {
                $responsible = array_filter($handlers, static fn($handler): bool => $handler->supports($field));
                self::assertLessThanOrEqual(1, count($responsible), $table . '.' . $field->getName());
            }
        }
    }
}
