<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Controller;

use GeorgRinger\RecordlistFilter\Filter\EditorAssets;
use GeorgRinger\RecordlistFilter\Filter\EditorElementFactory;
use GeorgRinger\RecordlistFilter\Filter\TableInfo;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Page\PageRenderer;

/**
 * The content of the sheet the filter of the record list opens in. Reached through the route `recordlist_filter_sheet`.
 */
#[AsController]
final readonly class SheetController
{
    public function __construct(
        private ModuleTemplateFactory $moduleTemplateFactory,
        private EditorAssets $editorAssets,
        private EditorElementFactory $elementFactory,
        private TableInfo $tableInfo,
        private PageRenderer $pageRenderer,
    ) {}

    public function mainAction(ServerRequestInterface $request): ResponseInterface
    {
        $table = (string)($request->getQueryParams()['table'] ?? '');
        $pageId = (int)($request->getQueryParams()['id'] ?? 0);
        if (!$this->tableInfo->exists($table)) {
            return new Response(null, 400);
        }
        $element = $this->elementFactory->create($table, $pageId, false, ['sheet' => '']);
        if ($element === null) {
            return new Response(null, 403);
        }
        $this->editorAssets->load();
        $this->pageRenderer->getJavaScriptRenderer()->addJavaScriptModuleInstruction(
            JavaScriptModuleInstruction::create('@georgringer/recordlist-filter/filter-sheet.js')->invoke('initializeFrame')
        );
        $view = $this->moduleTemplateFactory->create($request);
        $view->assignMultiple([
            'tableLabel' => $this->tableInfo->getLabel($table),
            'element' => $element,
        ]);
        return $view->renderResponse('Sheet');
    }
}
