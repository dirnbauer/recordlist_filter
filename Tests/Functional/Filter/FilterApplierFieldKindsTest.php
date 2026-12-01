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
 * Fields of the fixture table `tx_testfieldkinds_record`, with these values:
 *
 * uid  single_flag  flags (bit 1/2/4)  colors                    size   category_list
 * 1    0            1 (One)            red                       small  1
 * 2    1            3 (One, Two)       red,blue                  large  1,2
 * 3    0            4 (Three)          green,dark_red            small  2
 * 4    0            0                  (empty)                   large  (empty)
 * 5    1            7 (all)            green,blue,red            small  3,1,2
 *
 * uid  tint     layout  nation  ident (start)  folder_single  folder_list
 * 1    #ff0000  1       DE      1111111        1:/a/          1:/a/,1:/b/
 * 2    #00ff00  2       AT      2222222        1:/b/          1:/b/
 * 3    #FF0000  1       DE      1111222        1:/a/b/        (empty)
 * 4    (empty)  0       (empty) (empty)        (empty)        (empty)
 * 5    #0000ff  2       CH      3333333        1:/a/          1:/c/
 *
 * Child records (the columns of the parent hold 0 everywhere, only the child rows count):
 * children  c1, c2 of 1 / c3 and a deleted c4 of 2 / a deleted one of 3 / c6 of 5
 * refs      one of 1, 5 / one for another table of 3 / a deleted one of 4 (other_refs: one of 2)
 * images    one of 1 and 3, one for another table of 2, a deleted one of 5, a version of one in a workspace for 2
 *           / image_single: one of 4
 * linked    like children, and c7 that points to 3 only from its partner side
 *
 * tree_list (a select tree over sys_category, a comma separated list of uids)
 * 1: 1,2,3 / 2: 4 / 3: (empty) / 4: 1,4 / 5: 2
 *
 * Selects whose items come from a function (searched like text):
 * uid  code_single  code_multi  code_mixed  code_number
 * 1    de           a,b         alpha       0
 * 2    fr           b           beta        1
 * 3    (empty)      (empty)     (empty)     2
 * 4    de_AT        c           alpha2      10
 * 5    default      a,c         beta        1
 *
 * A group for records of two tables, the value is `table_uid` (`owners`: a list, `owners_mm`: a MM table with the table of each row):
 * uid  owners                              owners_mm (own field only)
 * 1    fe_users_1, fe_groups_2             fe_users 1, fe_groups 2
 * 2    fe_groups_1                         fe_groups 1
 * 3    (empty)                             (a row of another field only)
 * 4    fe_users_3                          (none)
 * 5    fe_users_1, fe_groups_1, fe_users_2 fe_users 2
 *
 * uid  amount  amount_nullable
 * 1    5       5
 * 2    0       0
 * 3    12      NULL
 * 4    0       NULL
 * 5    7       7
 */
final class FilterApplierFieldKindsTest extends FunctionalTestCase
{
    private const TABLE = 'tx_testfieldkinds_record';

    protected array $testExtensionsToLoad = [
        'georgringer/recordlist-filter',
        __DIR__ . '/../Fixtures/Extensions/test_field_kinds',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/sys_category.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tx_testfieldkinds_owners_mm.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tx_testfieldkinds_record.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tx_testfieldkinds_child.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tx_testfieldkinds_ref.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/sys_file_reference.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    public static function ruleProvider(): \Generator
    {
        // a check field with several items is a bitmask: the bits are 1, 2 and 4
        yield 'bitmask has the first item' => ['flags', 'has', '1', [1, 2, 5]];
        yield 'bitmask has the second item' => ['flags', 'has', '2', [2, 5]];
        yield 'bitmask has the third item' => ['flags', 'has', '4', [3, 5]];
        yield 'bitmask has not the first item' => ['flags', 'has_not', '1', [3, 4]];
        yield 'bitmask is empty' => ['flags', 'is_empty', '', [4]];
        yield 'bitmask is not empty' => ['flags', 'is_not_empty', '', [1, 2, 3, 5]];
        yield 'bitmask with a bit that is no item is ignored' => ['flags', 'has', '8', [1, 2, 3, 4, 5]];

        // a select with several values stores a comma separated list
        yield 'list has red, not dark_red' => ['colors', 'has', 'red', [1, 2, 5]];
        yield 'list has dark_red' => ['colors', 'has', 'dark_red', [3]];
        yield 'list has green' => ['colors', 'has', 'green', [3, 5]];
        yield 'list has not red' => ['colors', 'has_not', 'red', [3, 4]];
        yield 'list is empty' => ['colors', 'is_empty', '', [4]];
        yield 'list is not empty' => ['colors', 'is_not_empty', '', [1, 2, 3, 5]];
        yield 'list with a value that is no item is ignored' => ['colors', 'has', 'purple', [1, 2, 3, 4, 5]];

        // a select with one value is still compared as a whole
        yield 'single select equal' => ['size', 'equal', 'small', [1, 3, 5]];
        yield 'single select not equal' => ['size', 'not_equal', 'small', [2, 4]];

        // a checkbox without items is a yes or no
        yield 'single flag yes' => ['single_flag', 'equal', '1', [2, 5]];
        yield 'single flag no' => ['single_flag', 'equal', '0', [1, 3, 4]];

        // a color is compared as a whole, upper or lower case
        yield 'color equal' => ['tint', 'equal', '#ff0000', [1, 3]];
        yield 'color equal in upper case' => ['tint', 'equal', '#FF0000', [1, 3]];
        yield 'color not equal' => ['tint', 'not_equal', '#ff0000', [2, 4, 5]];
        yield 'color is empty' => ['tint', 'is_empty', '', [4]];
        yield 'color is not empty' => ['tint', 'is_not_empty', '', [1, 2, 3, 5]];
        yield 'color that is no color is ignored' => ['tint', 'equal', 'red', [1, 2, 3, 4, 5]];
        yield 'color begins with is not offered' => ['tint', 'begins_with', '#ff', [1, 2, 3, 4, 5]];

        // radio buttons are a select with the items of the TCA
        yield 'radio equal' => ['layout', 'equal', '1', [1, 3]];
        yield 'radio equal the other' => ['layout', 'equal', '2', [2, 5]];
        yield 'radio not equal' => ['layout', 'not_equal', '1', [2, 4, 5]];
        yield 'radio with a value that is no item is ignored' => ['layout', 'equal', '9', [1, 2, 3, 4, 5]];

        // a country is stored as its ISO code, the options are the countries the field offers
        yield 'country equal' => ['nation', 'equal', 'DE', [1, 3]];
        yield 'country not equal' => ['nation', 'not_equal', 'DE', [2, 4, 5]];
        yield 'country that is not offered is ignored' => ['nation', 'equal', 'FR', [1, 2, 3, 4, 5]];

        // a uuid is compared as text, but not searched in
        yield 'uuid equal' => ['ident', 'equal', '22222222-2222-4222-8222-222222222222', [2]];
        yield 'uuid begins with' => ['ident', 'begins_with', '1111', [1, 3]];
        yield 'uuid is empty' => ['ident', 'is_empty', '', [4]];
        yield 'uuid is not empty' => ['ident', 'is_not_empty', '', [1, 2, 3, 5]];
        yield 'uuid contains is not offered' => ['ident', 'contains', '2222', [1, 2, 3, 4, 5]];

        // a folder field with one folder is compared as text, with several folders it is a list
        yield 'single folder equal' => ['folder_single', 'equal', '1:/a/', [1, 5]];
        yield 'single folder begins with' => ['folder_single', 'begins_with', '1:/a/', [1, 3, 5]];
        yield 'single folder is empty' => ['folder_single', 'is_empty', '', [4]];
        yield 'folder list contains' => ['folder_list', 'contains', '1:/b/', [1, 2]];
        yield 'folder list does not contain' => ['folder_list', 'not_contains', '1:/b/', [3, 4, 5]];
        yield 'folder list is empty' => ['folder_list', 'is_empty', '', [3, 4]];
        yield 'folder list equal is not offered' => ['folder_list', 'equal', '1:/b/', [1, 2, 3, 4, 5]];

        // a category field without MM: the list can be counted
        yield 'category list count equal' => ['category_list', 'count_equal', '1', [1, 3]];
        yield 'category list count greater' => ['category_list', 'count_greater', '1', [2, 5]];
        yield 'category list count zero' => ['category_list', 'count_equal', '0', [4]];

        // a select tree is a list like any other, the tree only shapes the choice
        yield 'tree has' => ['tree_list', 'has', '2', [1, 5]];
        yield 'tree has not' => ['tree_list', 'has_not', '2', [2, 3, 4]];
        yield 'tree is empty' => ['tree_list', 'is_empty', '', [3]];
        yield 'tree count equal' => ['tree_list', 'count_equal', '1', [2, 5]];
        yield 'tree count greater' => ['tree_list', 'count_greater', '1', [1, 4]];
        yield 'tree count zero' => ['tree_list', 'count_equal', '0', [3]];

        // a select with items from a function has no list of options to offer: it is searched like text
        yield 'processed select contains' => ['code_single', 'contains', 'de', [1, 4, 5]];
        yield 'processed select begins with' => ['code_single', 'begins_with', 'de', [1, 4, 5]];
        yield 'processed select ends with' => ['code_single', 'ends_with', 'AT', [4]];
        yield 'processed select equal' => ['code_single', 'equal', 'de', [1]];
        yield 'processed select not equal' => ['code_single', 'not_equal', 'de', [2, 3, 4, 5]];
        yield 'processed select is empty' => ['code_single', 'is_empty', '', [3]];
        yield 'processed select is not empty' => ['code_single', 'is_not_empty', '', [1, 2, 4, 5]];
        yield 'processed select with several values contains' => ['code_multi', 'contains', 'a', [1, 5]];
        yield 'processed select with several values does not contain' => ['code_multi', 'not_contains', 'a', [2, 3, 4]];
        yield 'processed select with several values is empty' => ['code_multi', 'is_empty', '', [3]];
        yield 'processed select with several values equal is not offered' => ['code_multi', 'equal', 'a', [1, 2, 3, 4, 5]];
        yield 'processed select with items of its own is searched as text too' => ['code_mixed', 'begins_with', 'alpha', [1, 4]];
        yield 'processed select with items equal' => ['code_mixed', 'equal', 'beta', [2, 5]];
        yield 'processed select with whole numbers equal' => ['code_number', 'equal', '1', [2, 5]];
        yield 'processed select with whole numbers not equal' => ['code_number', 'not_equal', '1', [1, 3, 4]];
        yield 'processed select with whole numbers less' => ['code_number', 'less', '2', [1, 2, 5]];
        yield 'processed select with whole numbers greater' => ['code_number', 'greater', '1', [3, 4]];
        yield 'processed select with whole numbers is no text, contains is not offered' => ['code_number', 'contains', '1', [1, 2, 3, 4, 5]];
        yield 'processed select with whole numbers and no number is ignored' => ['code_number', 'equal', 'left', [1, 2, 3, 4, 5]];

        // a group for records of several tables stores the table with the uid, the same uid of another table is another record
        yield 'group has a user' => ['owners', 'has', 'fe_users_1', [1, 5]];
        yield 'group has a group with the same uid' => ['owners', 'has', 'fe_groups_1', [2, 5]];
        yield 'group has another group' => ['owners', 'has', 'fe_groups_2', [1]];
        yield 'group has not' => ['owners', 'has_not', 'fe_users_1', [2, 3, 4]];
        yield 'group is empty' => ['owners', 'is_empty', '', [3]];
        yield 'group count equal' => ['owners', 'count_equal', '2', [1]];
        yield 'group count greater' => ['owners', 'count_greater', '1', [1, 5]];
        yield 'group with a record that is not offered is ignored' => ['owners', 'has', 'fe_users_999', [1, 2, 3, 4, 5]];
        yield 'group with the uid only is ignored' => ['owners', 'has', '1', [1, 2, 3, 4, 5]];
        yield 'group in a MM table has a user' => ['owners_mm', 'has', 'fe_users_1', [1]];
        yield 'group in a MM table has a group with the same uid' => ['owners_mm', 'has', 'fe_groups_1', [2]];
        yield 'group in a MM table has not' => ['owners_mm', 'has_not', 'fe_users_1', [2, 3, 4, 5]];
        yield 'group in a MM table is empty leaves out other fields' => ['owners_mm', 'is_empty', '', [3, 4]];
        yield 'group in a MM table count' => ['owners_mm', 'count_equal', '2', [1]];
        yield 'group in a MM table count one' => ['owners_mm', 'count_equal', '1', [2, 5]];

        // a number: empty is 0, or NULL if the field is nullable (there 0 is a value)
        yield 'number equal' => ['amount', 'equal', '5', [1]];
        yield 'number less' => ['amount', 'less', '6', [1, 2, 4]];
        yield 'number greater' => ['amount', 'greater', '6', [3, 5]];
        yield 'number is empty' => ['amount', 'is_empty', '', [2, 4]];
        yield 'number is not empty' => ['amount', 'is_not_empty', '', [1, 3, 5]];
        yield 'nullable number less leaves out NULL' => ['amount_nullable', 'less', '6', [1, 2]];
        yield 'nullable number is empty' => ['amount_nullable', 'is_empty', '', [3, 4]];
        yield 'nullable number is not empty counts 0 as a value' => ['amount_nullable', 'is_not_empty', '', [1, 2, 5]];

        // children are rows of another table that point to the record: only existing ones of this field count
        yield 'inline has children' => ['children', 'is_not_empty', '', [1, 2, 5]];
        yield 'inline has no children' => ['children', 'is_empty', '', [3, 4]];
        yield 'inline of a shared table, with the field it is for' => ['refs', 'is_not_empty', '', [1, 5]];
        yield 'inline of a shared table without any' => ['refs', 'is_empty', '', [2, 3, 4]];
        yield 'the other field of the shared table' => ['other_refs', 'is_not_empty', '', [2]];
        yield 'file has references' => ['images', 'is_not_empty', '', [1, 3]];
        yield 'file has no references' => ['images', 'is_empty', '', [2, 4, 5]];
        yield 'file for one image' => ['image_single', 'is_not_empty', '', [4]];
        yield 'file for one image has none' => ['image_single', 'is_empty', '', [1, 2, 3, 5]];
        yield 'inline with a symmetric field also counts the other side' => ['linked', 'is_not_empty', '', [1, 2, 3, 5]];
        yield 'inline with a symmetric field without any' => ['linked', 'is_empty', '', [4]];
        // the number of children, only those that count
        yield 'children count equal' => ['children', 'count_equal', '2', [1]];
        yield 'children count equal one' => ['children', 'count_equal', '1', [2, 5]];
        yield 'children count zero' => ['children', 'count_equal', '0', [3, 4]];
        yield 'children count greater' => ['children', 'count_greater', '1', [1]];
        yield 'children count less' => ['children', 'count_less', '1', [3, 4]];
        yield 'children count of a symmetric field' => ['linked', 'count_equal', '1', [2, 3, 5]];
        yield 'children count of a field of a shared table' => ['refs', 'count_greater', '0', [1, 5]];
        yield 'files count' => ['images', 'count_equal', '1', [1, 3]];
        yield 'files count zero leaves out versions and other tables' => ['images', 'count_equal', '0', [2, 4, 5]];
        yield 'children count without a number is ignored' => ['children', 'count_equal', '', [1, 2, 3, 4, 5]];
        yield 'children cannot be picked, has is not offered' => ['children', 'has', '1', [1, 2, 3, 4, 5]];

        // a category field without MM holds a list of uids
        yield 'category list has' => ['category_list', 'has', '1', [1, 2, 5]];
        yield 'category list has another' => ['category_list', 'has', '2', [2, 3, 5]];
        yield 'category list has not' => ['category_list', 'has_not', '1', [3, 4]];
        yield 'category list is empty' => ['category_list', 'is_empty', '', [4]];
        yield 'category list is not empty' => ['category_list', 'is_not_empty', '', [1, 2, 3, 5]];
    }

    /**
     * @param int[] $expected
     */
    #[Test]
    #[DataProvider('ruleProvider')]
    public function aRuleFindsTheRecordsOfItsKindOfField(string $field, string $operator, string $value, array $expected): void
    {
        $tree = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => $field, 'operator' => $operator, 'value' => $value]]];

        self::assertSame($expected, $this->filter($tree));
    }

    #[Test]
    public function theCatalogOffersTheOperatorsOfEachKind(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields(self::TABLE);
        $listOperators = ['has', 'has_not', 'is_empty', 'is_not_empty'];

        self::assertSame(['select', $listOperators], [$fields['flags']->type->value, $fields['flags']->operators()]);
        self::assertSame(['1' => 'One', '2' => 'Two', '4' => 'Three'], $fields['flags']->options);
        self::assertSame(['select', $listOperators], [$fields['colors']->type->value, $fields['colors']->operators()]);
        self::assertSame(['select', ['equal', 'not_equal']], [$fields['size']->type->value, $fields['size']->operators()]);
        self::assertSame(['boolean', ['equal']], [$fields['single_flag']->type->value, $fields['single_flag']->operators()]);
        self::assertSame(['relation', [...$listOperators, 'count_equal', 'count_less', 'count_greater']], [$fields['category_list']->type->value, $fields['category_list']->operators()]);
    }

    #[Test]
    public function aCheckboxKnowsIfItIsShownTheOtherWayRoundAndWhichLabelsItHas(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields(self::TABLE);

        self::assertFalse($fields['single_flag']->inverted);
        self::assertSame([], $fields['single_flag']->options);
        self::assertTrue($fields['inverted_flag']->inverted);
        self::assertSame(['1' => 'Published', '0' => 'Draft'], $fields['labelled_flag']->options);
    }

    #[Test]
    public function theCatalogDescribesTheOtherKindsOfField(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields(self::TABLE);

        self::assertSame(['color', ['equal', 'not_equal', 'is_empty', 'is_not_empty']], [$fields['tint']->type->value, $fields['tint']->operators()]);
        self::assertSame(['select', ['equal', 'not_equal']], [$fields['layout']->type->value, $fields['layout']->operators()]);
        self::assertSame(['1' => 'Narrow', '2' => 'Wide'], $fields['layout']->options);
        self::assertSame(['select', ['equal', 'not_equal']], [$fields['nation']->type->value, $fields['nation']->operators()]);
        self::assertSame(['AT' => 'Austria', 'DE' => 'Germany', 'CH' => 'Switzerland'], $fields['nation']->options);
        self::assertSame(['string', ['equal', 'not_equal', 'begins_with', 'is_empty', 'is_not_empty']], [$fields['ident']->type->value, $fields['ident']->operators()]);
        self::assertContains('equal', $fields['folder_single']->operators());
        self::assertNotContains('equal', $fields['folder_list']->operators());
        self::assertContains('contains', $fields['folder_list']->operators());
    }

    #[Test]
    public function aSelectWithItemsFromAFunctionIsOfferedAsText(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields(self::TABLE);

        foreach (['code_single', 'code_mixed'] as $name) {
            self::assertSame('string', $fields[$name]->type->value, $name);
            self::assertContains('contains', $fields[$name]->operators(), $name);
            self::assertSame([], $fields[$name]->options, $name);
        }
        // items that are all whole numbers: the column holds a number, so it is offered as one
        self::assertSame(['number', ['equal', 'not_equal', 'less', 'greater']], [$fields['code_number']->type->value, $fields['code_number']->operators()]);
        self::assertSame(['contains', 'not_contains', 'is_empty', 'is_not_empty'], $fields['code_multi']->operators());
    }

    #[Test]
    public function aGroupForSeveralTablesOffersTheRecordsOfAllOfThem(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields(self::TABLE);

        foreach (['owners', 'owners_mm'] as $name) {
            self::assertSame('relation', $fields[$name]->type->value, $name);
            self::assertContains('count_equal', $fields[$name]->operators(), $name);
            self::assertArrayHasKey('fe_users_1', $fields[$name]->options, $name);
            self::assertArrayHasKey('fe_groups_2', $fields[$name]->options, $name);
            self::assertStringContainsString('alice', $fields[$name]->options['fe_users_1'], $name);
            self::assertStringStartsWith('website user', strtolower($fields[$name]->options['fe_users_1']), $name);
        }
        // any table at all cannot be listed
        self::assertArrayNotHasKey('any_table', $fields);
    }

    #[Test]
    public function aSelectTreeKeepsItsLevelsAndCanBeCounted(): void
    {
        $field = $this->get(FieldCatalog::class)->getFields(self::TABLE)['tree_list'];

        self::assertSame('relation', $field->type->value);
        self::assertContains('count_greater', $field->operators());
        // News, Events below News, Archive below Events
        self::assertSame(['1' => 0, '2' => 1, '3' => 2], array_intersect_key($field->levels, ['1' => 0, '2' => 0, '3' => 0]));
    }

    #[Test]
    public function childRecordsCanOnlyBeCheckedForBeingThere(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields(self::TABLE);

        foreach (['children', 'linked', 'refs', 'other_refs', 'images', 'image_single'] as $name) {
            self::assertSame('relation', $fields[$name]->type->value, $name);
            self::assertSame(['is_empty', 'is_not_empty', 'count_equal', 'count_less', 'count_greater'], $fields[$name]->operators(), $name);
            self::assertSame([], $fields[$name]->options, $name);
        }
    }

    #[Test]
    public function dividersOfASelectAreNoOptions(): void
    {
        $fields = $this->get(FieldCatalog::class)->getFields(self::TABLE);

        self::assertSame(['red', 'green', 'blue', 'dark_red'], array_keys($fields['colors']->options));
        self::assertSame(['small', 'large'], array_keys($fields['size']->options));
    }

    /**
     * @return int[]
     */
    private function filter(array $tree): array
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->select('uid')->from(self::TABLE)->orderBy('uid');
        $this->get(FilterApplier::class)->apply($queryBuilder, self::TABLE, $tree);

        return array_map('intval', $queryBuilder->executeQuery()->fetchFirstColumn());
    }
}
