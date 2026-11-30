<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Query;

use GeorgRinger\RecordlistFilter\Query\QueryController;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class QueryControllerTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['georgringer/recordlist-filter'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_groups.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/fe_users.csv');
    }

    #[Test]
    public function aBackendUserWhoIsNoAdminIsRefused(): void
    {
        $this->login(2);

        $response = $this->get(QueryController::class)->handleRequest($this->request(['table' => 'fe_users']));

        self::assertSame(403, $response->getStatusCode());
    }

    #[Test]
    public function theExportIsACsvFileNamedAfterTheTable(): void
    {
        $this->login(1);

        $response = $this->get(QueryController::class)->handleRequest($this->request([
            'table' => 'fe_users',
            'export' => 'csv',
            'columns' => ['email'],
            'rules' => json_encode(['condition' => 'AND', 'rules' => [['field' => 'username', 'operator' => 'equal', 'value' => 'alice']]]),
        ]));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('text/csv', $response->getHeaderLine('Content-Type'));
        self::assertSame('attachment; filename="fe_users.csv"', $response->getHeaderLine('Content-Disposition'));
        self::assertSame("\"uid\",\"pid\",\"username\",\"email\"\n1,0,\"alice\",\"alice@example.com\"\n", (string)$response->getBody());
    }

    #[Test]
    public function brokenRulesInTheUrlDoNotStopTheExport(): void
    {
        $this->login(1);

        $response = $this->get(QueryController::class)->handleRequest($this->request(['table' => 'fe_users', 'export' => 'csv', 'rules' => '{not json']));

        self::assertSame(200, $response->getStatusCode());
        self::assertCount(5, array_filter(explode("\n", (string)$response->getBody())));
    }

    private function login(int $uid): void
    {
        $backendUser = $this->setUpBackendUser($uid);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    private function request(array $query): ServerRequest
    {
        return (new ServerRequest('https://example.com/typo3/module/system/database/recordlist-query', 'GET'))->withQueryParams($query);
    }
}
