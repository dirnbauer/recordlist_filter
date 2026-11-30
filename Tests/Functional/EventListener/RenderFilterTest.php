<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\EventListener;

use GeorgRinger\RecordlistFilter\EventListener\RenderFilter;
use GeorgRinger\RecordlistFilter\Filter\EditorAssets;
use GeorgRinger\RecordlistFilter\Filter\EditorElementFactory;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Controller\Event\RenderAdditionalContentToRecordListEvent;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class RenderFilterTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['georgringer/recordlist-filter'];

    private const FILTER = ['condition' => 'AND', 'not' => false, 'rules' => [['field' => 'username', 'operator' => 'contains', 'value' => 'a']]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_users.csv');
    }

    #[Test]
    public function theSingleTableViewGetsTheEditor(): void
    {
        $this->login(1);

        $html = $this->render(['table' => 'fe_users']);

        self::assertMatchesRegularExpression('/<recordlist-filter-editor table="fe_users" table-label="Website [Uu]ser"/', $html);
        self::assertStringNotContainsString(' compact', $html);
        self::assertSame('null', $this->attribute($html, 'rules'));
        $fields = json_decode($this->attribute($html, 'fields'), true);
        self::assertContains('username', array_column($fields, 'id'));
        self::assertStringContainsString('save-url="', $html);
        self::assertStringContainsString('/recordlist-filter/sheet', $this->attribute($html, 'sheet-url'));
        self::assertStringContainsString('table=fe_users', $this->attribute($html, 'sheet-url'));
    }

    #[Test]
    public function theEditorGetsTheStoredFilter(): void
    {
        $this->login(1)->uc['recordlist_filter']['fe_users'] = self::FILTER;

        $html = $this->render(['table' => 'fe_users']);

        self::assertSame(self::FILTER, json_decode($this->attribute($html, 'rules'), true));
    }

    #[Test]
    public function adminsGetTheLinkToThePremiumExtension(): void
    {
        $this->login(1);

        self::assertSame('https://ringer.it/extensions/recordlist_filter/', $this->attribute($this->render(['table' => 'fe_users']), 'premium-url'));
    }

    #[Test]
    public function adminsGetTheFieldNamesInTheFieldList(): void
    {
        $this->login(1);

        self::assertStringContainsString(' show-names', $this->render(['table' => 'fe_users']));
    }

    #[Test]
    public function theSaveUrlCarriesTheRequestToken(): void
    {
        $this->login(1);

        $html = $this->render(['table' => 'fe_users']);

        $url = $this->attribute($html, 'save-url');
        self::assertStringContainsString('/ajax/recordlist-filter/save', $url);
        self::assertMatchesRegularExpression('/[?&]token=[0-9a-f]{40,}/', $url);
    }

    #[Test]
    public function internalFieldDetailsAreNotHandedToTheBrowser(): void
    {
        $this->login(1);

        $html = $this->render(['table' => 'fe_users']);

        self::assertStringNotContainsString('_relation', $html);
        self::assertStringNotContainsString('uid_local', $html);
    }

    #[Test]
    public function aTableWithoutFilterableFieldsGetsNothing(): void
    {
        $this->login(1);

        self::assertSame('', $this->render(['table' => 'does_not_exist']));
    }

    #[Test]
    public function aTableTheUserMayNotReadGetsNoEditor(): void
    {
        $this->login(2);

        self::assertSame('', $this->render(['table' => 'fe_users']));
    }

    #[Test]
    public function theOverviewShowsATableWithAnOverviewFilter(): void
    {
        $this->login(1)->uc['recordlist_filter']['fe_users'] = self::FILTER + ['overview' => true];

        $html = $this->render([], 0);

        self::assertStringContainsString('<recordlist-filter-editor table="fe_users"', $html);
        self::assertStringContainsString(' compact', $html);
        self::assertStringContainsString(' has-records', $html);
    }

    #[Test]
    public function theOverviewOfAPageWithoutRecordsDoesNotClaimThereAreSome(): void
    {
        $this->login(1)->uc['recordlist_filter']['fe_users'] = self::FILTER + ['overview' => true];

        self::assertStringNotContainsString('has-records', $this->render([], 99));
    }

    #[Test]
    public function theOverviewIgnoresFiltersWithoutTheFlagOrWithoutRules(): void
    {
        $uc = &$this->login(1)->uc;
        $uc['recordlist_filter']['fe_users'] = self::FILTER;
        $uc['recordlist_filter']['fe_groups'] = ['condition' => 'AND', 'rules' => [], 'overview' => true];

        self::assertStringNotContainsString('<recordlist-filter-editor', $this->render([], 0));
    }

    #[Test]
    public function theOverviewShowsNothingForTablesTheUserMayNotRead(): void
    {
        $this->login(2)->uc['recordlist_filter']['fe_users'] = self::FILTER + ['overview' => true];

        self::assertStringNotContainsString('<recordlist-filter-editor', $this->render([], 0));
    }

    #[Test]
    public function theOverviewOffersTheSheetForEveryTable(): void
    {
        $this->login(1);

        $html = $this->render([], 5);

        self::assertStringContainsString('<recordlist-filter-triggers', $html);
        $url = $this->attribute($html, 'sheet-url');
        self::assertStringContainsString('/recordlist-filter/sheet', $url);
        self::assertStringContainsString('table=__TABLE__', $url);
        self::assertStringContainsString('id=5', $url);
    }

    private const PAYLOAD = '"><script>alert(1)</script><img src=x onerror=alert(2)>';
    // The title column of fe_groups is only 50 characters long.
    private const SHORT_PAYLOAD = '"><img src=x onerror=alert(1)>';

    #[Test]
    public function storedFilterValuesCannotBreakOutOfTheAttribute(): void
    {
        $this->login(1)->uc['recordlist_filter']['fe_users'] = ['condition' => 'AND', 'not' => false, 'rules' => [
            ['field' => self::PAYLOAD, 'operator' => self::PAYLOAD, 'value' => self::PAYLOAD],
        ]];

        $element = $this->parseEditor($this->render(['table' => 'fe_users']));

        self::assertSame(self::PAYLOAD, json_decode($element->getAttribute('rules'), true)['rules'][0]['value']);
        self::assertSame(0, $element->childNodes->length);
        self::assertSame(0, $element->ownerDocument->getElementsByTagName('script')->length);
        self::assertSame(0, $element->ownerDocument->getElementsByTagName('img')->length);
    }

    #[Test]
    public function recordTitlesInTheOptionsCannotBreakOutOfTheAttribute(): void
    {
        $this->login(1);
        $this->get(ConnectionPool::class)->getConnectionForTable('fe_groups')->insert('fe_groups', ['pid' => 0, 'title' => self::SHORT_PAYLOAD]);

        $element = $this->parseEditor($this->render(['table' => 'fe_users']));

        $fields = json_decode($element->getAttribute('fields'), true);
        $usergroup = $fields[array_search('usergroup', array_column($fields, 'id'), true)];
        self::assertContains(true, array_map(static fn(array $option): bool => str_contains($option['label'], self::SHORT_PAYLOAD), $usergroup['options']));
        self::assertSame(0, $element->childNodes->length);
        self::assertSame(0, $element->ownerDocument->getElementsByTagName('script')->length);
        self::assertSame(0, $element->ownerDocument->getElementsByTagName('img')->length);
    }

    #[Test]
    public function theTableOfTheRequestCannotBreakOutOfTheAttribute(): void
    {
        $this->login(1);

        self::assertSame('', $this->render(['table' => self::PAYLOAD]));
    }

    private function parseEditor(string $html): \DOMElement
    {
        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument();
        $document->loadHTML('<html><body>' . $html . '</body></html>');
        libxml_use_internal_errors($previous);
        $elements = $document->getElementsByTagName('recordlist-filter-editor');
        self::assertSame(1, $elements->length);

        return $elements->item(0);
    }

    private function login(int $uid): \TYPO3\CMS\Core\Authentication\BackendUserAuthentication
    {
        $backendUser = $this->setUpBackendUser($uid);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);

        return $backendUser;
    }

    private function render(array $queryParams, int $pageId = 0): string
    {
        $request = (new ServerRequest('https://example.com/typo3/module/content/records', 'GET'))
            ->withQueryParams($queryParams + ['id' => $pageId]);
        $event = new RenderAdditionalContentToRecordListEvent($request);

        (new RenderFilter(
            $this->get(EditorElementFactory::class),
            $this->get(UriBuilder::class),
            $this->get(EditorAssets::class)
        ))($event);

        return $event->getAdditionalContentAbove();
    }

    private function attribute(string $html, string $name): string
    {
        preg_match('/ ' . preg_quote($name, '/') . '="([^"]*)"/', $html, $match);

        return html_entity_decode($match[1] ?? '');
    }
}
