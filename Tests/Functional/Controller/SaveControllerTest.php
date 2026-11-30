<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Functional\Controller;

use GeorgRinger\RecordlistFilter\Controller\SaveController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class SaveControllerTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['georgringer/recordlist-filter'];

    private const RULE = ['field' => 'username', 'operator' => 'contains', 'value' => 'a'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
    }

    #[Test]
    public function aFilterIsStoredPerTableInTheUserConfiguration(): void
    {
        $backendUser = $this->setUpBackendUser(1);

        $response = $this->save('fe_users', ['condition' => 'AND', 'not' => false, 'rules' => [self::RULE]]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([self::RULE], $backendUser->uc['recordlist_filter']['fe_users']['rules']);
        self::assertArrayNotHasKey('pages', $backendUser->uc['recordlist_filter']);
    }

    #[Test]
    public function theFilterIsWrittenToTheDatabase(): void
    {
        $this->setUpBackendUser(1);

        $this->save('fe_users', ['condition' => 'AND', 'rules' => [self::RULE]]);

        $uc = $this->get(ConnectionPool::class)->getConnectionForTable('be_users')
            ->select(['uc'], 'be_users', ['uid' => 1])->fetchOne();
        // Some databases return a binary column as a stream
        $uc = is_resource($uc) ? stream_get_contents($uc) : (string)$uc;
        self::assertSame([self::RULE], unserialize($uc, ['allowed_classes' => false])['recordlist_filter']['fe_users']['rules']);
    }

    public static function overviewFlagProvider(): \Generator
    {
        yield 'set' => [['overview' => true], true];
        yield 'missing' => [[], false];
        yield 'falsy value' => [['overview' => 0], false];
        yield 'truthy value is normalized to true' => [['overview' => 'yes'], true];
    }

    #[Test]
    #[DataProvider('overviewFlagProvider')]
    public function theOverviewFlagIsStoredAsBoolean(array $flag, bool $expected): void
    {
        $backendUser = $this->setUpBackendUser(1);

        $this->save('fe_users', ['condition' => 'AND', 'rules' => [self::RULE]] + $flag);

        self::assertSame($expected, $backendUser->uc['recordlist_filter']['fe_users']['overview']);
    }

    public static function removalProvider(): \Generator
    {
        yield 'empty object' => ['{}'];
        yield 'no rules' => [json_encode(['condition' => 'AND', 'rules' => [], 'overview' => true])];
        yield 'empty string' => [''];
        yield 'invalid json' => ['not json'];
        yield 'a scalar' => ['5'];
    }

    #[Test]
    #[DataProvider('removalProvider')]
    public function anEmptyOrInvalidFilterRemovesTheStoredOne(string $rules): void
    {
        $backendUser = $this->setUpBackendUser(1);
        $this->save('fe_users', ['condition' => 'AND', 'rules' => [self::RULE]]);
        self::assertArrayHasKey('fe_users', $backendUser->uc['recordlist_filter']);

        $response = $this->saveRaw('fe_users', $rules);

        self::assertSame(200, $response->getStatusCode());
        self::assertArrayNotHasKey('fe_users', $backendUser->uc['recordlist_filter']);
    }

    #[Test]
    public function removingAFilterLeavesTheOtherTablesAlone(): void
    {
        $backendUser = $this->setUpBackendUser(1);
        $this->save('fe_users', ['condition' => 'AND', 'rules' => [self::RULE]]);
        $this->save('pages', ['condition' => 'OR', 'rules' => [['field' => 'title', 'operator' => 'contains', 'value' => 'x']]]);

        $this->saveRaw('fe_users', '{}');

        self::assertSame(['pages'], array_keys($backendUser->uc['recordlist_filter']));
    }

    public static function rejectedTableProvider(): \Generator
    {
        yield 'no table' => [''];
        yield 'unknown table' => ['does_not_exist'];
    }

    #[Test]
    #[DataProvider('rejectedTableProvider')]
    public function aMissingOrUnknownTableIsRejected(string $table): void
    {
        $backendUser = $this->setUpBackendUser(1);

        $response = $this->save($table, ['condition' => 'AND', 'rules' => [self::RULE]]);

        self::assertSame(400, $response->getStatusCode());
        self::assertArrayNotHasKey('recordlist_filter', $backendUser->uc);
    }

    #[Test]
    public function aTableTheUserMayNotReadIsRejected(): void
    {
        $backendUser = $this->setUpBackendUser(2);

        $response = $this->save('fe_users', ['condition' => 'AND', 'rules' => [self::RULE]]);

        self::assertSame(403, $response->getStatusCode());
        self::assertArrayNotHasKey('recordlist_filter', $backendUser->uc);
    }

    #[Test]
    public function theStoredFilterIsNormalized(): void
    {
        $backendUser = $this->setUpBackendUser(1);
        $payload = [
            'condition' => 'DROP TABLE',
            'not' => 'yes',
            'overview' => 1,
            'injected' => 'x',
            'rules' => [
                ['field' => 'username', 'operator' => 'contains', 'value' => 'a', 'extra' => 'x'],
                'not an array',
                ['field' => ['array'], 'operator' => 'contains', 'value' => str_repeat('a', 5000)],
            ],
        ];

        $this->save('fe_users', $payload);

        $stored = $backendUser->uc['recordlist_filter']['fe_users'];
        self::assertSame(['condition', 'not', 'rules', 'overview'], array_keys($stored));
        self::assertSame(['AND', true, true], [$stored['condition'], $stored['not'], $stored['overview']]);
        self::assertSame(['field' => 'username', 'operator' => 'contains', 'value' => 'a'], $stored['rules'][0]);
        self::assertSame('', $stored['rules'][1]['field']);
        self::assertSame(1000, mb_strlen($stored['rules'][1]['value']));
        self::assertCount(2, $stored['rules']);
    }

    #[Test]
    public function aTooLargeRequestDoesNotFillTheUserConfiguration(): void
    {
        $backendUser = $this->setUpBackendUser(1);
        $rules = array_fill(0, 500, self::RULE);

        $this->save('fe_users', ['condition' => 'AND', 'rules' => $rules]);

        self::assertCount(50, $backendUser->uc['recordlist_filter']['fe_users']['rules']);
    }

    #[Test]
    public function aVeryDeeplyNestedRequestIsRejectedByTheJsonParser(): void
    {
        $backendUser = $this->setUpBackendUser(1);
        $json = str_repeat('{"condition":"AND","rules":[', 60) . str_repeat(']}', 60);

        $response = $this->saveRaw('fe_users', $json);

        self::assertSame(200, $response->getStatusCode());
        self::assertArrayNotHasKey('fe_users', $backendUser->uc['recordlist_filter'] ?? []);
    }

    private function save(string $table, array $rules): \Psr\Http\Message\ResponseInterface
    {
        return $this->saveRaw($table, json_encode($rules, JSON_THROW_ON_ERROR));
    }

    private function saveRaw(string $table, string $rules): \Psr\Http\Message\ResponseInterface
    {
        $request = (new ServerRequest('https://example.com/typo3/ajax/recordlist-filter/save', 'POST'))
            ->withParsedBody(['table' => $table, 'rules' => $rules]);

        return $this->get(SaveController::class)->saveAction($request);
    }
}
