<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Query;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldCatalog;
use GeorgRinger\RecordlistFilter\Filter\FilterNormalizer;
use GeorgRinger\RecordlistFilter\Filter\TableInfo;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

/**
 * The module "Query records" below System > Database: pick a table, describe the records with the filter editor,
 * get them from every page. For admins only, it reads, it never changes anything. Everything about the state
 * (table, rules, columns, page) is in the URL, so a query is a link.
 */
#[AsController]
final readonly class QueryController
{
    private const ROUTE = 'system_database_recordlist_query';
    private const MAX_JSON_DEPTH = 32;

    public function __construct(
        private ModuleTemplateFactory $moduleTemplateFactory,
        private UriBuilder $uriBuilder,
        private PageRenderer $pageRenderer,
        private TcaSchemaFactory $schemaFactory,
        private TableInfo $tableInfo,
        private FieldCatalog $fieldCatalog,
        private FilterNormalizer $normalizer,
        private QueryService $queryService,
    ) {}

    public function handleRequest(ServerRequestInterface $request): ResponseInterface
    {
        if (!($GLOBALS['BE_USER']?->isAdmin() ?? false)) {
            return new Response(null, 403);
        }
        $query = $request->getQueryParams();
        $tables = $this->getTables();
        $table = isset($tables[(string)($query['table'] ?? '')]) ? (string)$query['table'] : '';
        $tree = $this->readRules($query['rules'] ?? '');
        $columns = array_values(array_filter((array)($query['columns'] ?? []), is_string(...)));

        if ($table !== '' && ($query['export'] ?? '') === 'csv') {
            return $this->createCsvResponse($table, $tree, $columns);
        }

        $this->pageRenderer->addCssFile('EXT:recordlist_filter/Resources/Public/Css/filter-editor.css');
        $this->pageRenderer->getJavaScriptRenderer()->addJavaScriptModuleInstruction(
            JavaScriptModuleInstruction::create('@georgringer/recordlist-filter/filter-editor.js')
        );
        $moduleTemplate = $this->moduleTemplateFactory->create($request);
        $moduleTemplate->makeDocHeaderModuleMenu();
        // A form with the method GET drops the query of its action, and with it the request token the module URL carries
        $actionUrl = $this->uriBuilder->buildUriFromRoute(self::ROUTE);
        parse_str($actionUrl->getQuery(), $actionParameters);
        $moduleTemplate->assignMultiple([
            'action' => (string)$actionUrl->withQuery(''),
            'actionParameters' => $actionParameters,
            'tables' => $tables,
            'table' => $table,
        ]);
        if ($table !== '') {
            $fields = $this->fieldCatalog->getFields($table);
            $result = $this->queryService->search($table, $tree, $columns, max(1, (int)($query['page'] ?? 1)));
            $moduleTemplate->assignMultiple([
                'tableLabel' => $tables[$table],
                'fieldsJson' => (string)json_encode(array_map(static fn(Field $field): array => $field->toArray(), array_values($fields))),
                'rulesJson' => (string)json_encode($tree['rules'] !== [] ? $tree : null),
                'columnOptions' => $this->getColumnOptions($table, $fields, $columns),
                'columns' => $result->columns,
                'rows' => $this->getRows($table, $result),
                'result' => $result,
                'previousUrl' => $result->page > 1 ? $this->getPageUrl($table, $tree, $columns, $result->page - 1) : null,
                'nextUrl' => $result->page < $result->pages ? $this->getPageUrl($table, $tree, $columns, $result->page + 1) : null,
                'exportLimit' => QueryService::EXPORT_LIMIT,
            ]);
        }
        return $moduleTemplate->renderResponse('Query');
    }

    /**
     * @return array<string, string> label by table, for the tables that have fields, sorted by label
     */
    private function getTables(): array
    {
        $tables = [];
        foreach ($this->schemaFactory->all() as $table => $schema) {
            if ($schema->getFields()->count() > 0) {
                $tables[$table] = $this->tableInfo->getLabel($table) . ' [' . $table . ']';
            }
        }
        asort($tables, SORT_NATURAL | SORT_FLAG_CASE);
        return $tables;
    }

    /**
     * @return array{condition: string, not: bool, rules: array, overview?: bool}
     */
    private function readRules(mixed $json): array
    {
        $rules = is_string($json) && $json !== '' ? json_decode($json, true, self::MAX_JSON_DEPTH) : null;
        return $this->normalizer->normalize(is_array($rules) ? $rules : []);
    }

    /**
     * @param array<string, Field> $fields
     * @param string[] $selected
     * @return list<array{value: string, label: string, selected: bool}>
     */
    private function getColumnOptions(string $table, array $fields, array $selected): array
    {
        $fixed = array_keys($this->queryService->getColumns($table, []));
        $options = [];
        foreach ($fields as $name => $field) {
            if (!in_array($name, $fixed, true)) {
                $options[] = ['value' => $name, 'label' => $field->label, 'selected' => in_array($name, $selected, true)];
            }
        }
        return $options;
    }

    /**
     * @return list<array{cells: list<string>, editUrl: string}>
     */
    private function getRows(string $table, QueryResult $result): array
    {
        $rows = [];
        foreach ($result->rows as $row) {
            $rows[] = [
                'cells' => array_values($row),
                'editUrl' => (string)$this->uriBuilder->buildUriFromRoute('record_edit', ['edit' => [$table => [(int)$row['uid'] => 'edit']]]),
            ];
        }
        return $rows;
    }

    private function getPageUrl(string $table, array $tree, array $columns, int $page): string
    {
        return (string)$this->uriBuilder->buildUriFromRoute(self::ROUTE, [
            'table' => $table,
            'rules' => json_encode($tree),
            'columns' => $columns,
            'page' => $page,
        ]);
    }

    private function createCsvResponse(string $table, array $tree, array $columns): ResponseInterface
    {
        $response = new Response(null, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . preg_replace('/[^a-z0-9_]/i', '', $table) . '.csv"',
        ]);
        $response->getBody()->write($this->queryService->exportCsv($table, $tree, $columns));
        return $response;
    }
}
