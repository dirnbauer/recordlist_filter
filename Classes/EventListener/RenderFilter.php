<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\EventListener;

use GeorgRinger\RecordlistFilter\Filter\EditorAssets;
use GeorgRinger\RecordlistFilter\Filter\EditorElementFactory;
use TYPO3\CMS\Backend\Controller\Event\RenderAdditionalContentToRecordListEvent;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Attribute\AsEventListener;

final readonly class RenderFilter
{
    public function __construct(
        private EditorElementFactory $elementFactory,
        private UriBuilder $uriBuilder,
        private EditorAssets $editorAssets,
    ) {}

    #[AsEventListener('recordlist-filter/render')]
    public function __invoke(RenderAdditionalContentToRecordListEvent $event): void
    {
        $request = $event->getRequest();
        $table = (string)($request->getParsedBody()['table'] ?? $request->getQueryParams()['table'] ?? '');
        if ($table !== '') {
            $this->renderElement($event, $table, false);
            return;
        }
        $this->editorAssets->load();
        $pageId = (int)($request->getParsedBody()['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $sheetUrl = (string)$this->uriBuilder->buildUriFromRoute('recordlist_filter_sheet', ['table' => '__TABLE__', 'id' => $pageId]);
        $event->addContentAbove(sprintf('<recordlist-filter-triggers sheet-url="%s"></recordlist-filter-triggers>', htmlspecialchars($sheetUrl)));
        foreach ($GLOBALS['BE_USER']->uc['recordlist_filter'] ?? [] as $filteredTable => $group) {
            if (is_array($group) && !empty($group['overview']) && !empty($group['rules'])) {
                $this->renderElement($event, (string)$filteredTable, true);
            }
        }
    }

    private function renderElement(RenderAdditionalContentToRecordListEvent $event, string $table, bool $compact): void
    {
        $request = $event->getRequest();
        $pageId = (int)($request->getParsedBody()['id'] ?? $request->getQueryParams()['id'] ?? 0);
        $element = $this->elementFactory->create($table, $pageId, $compact, [
            'sheet-url' => (string)$this->uriBuilder->buildUriFromRoute('recordlist_filter_sheet', ['table' => $table, 'id' => $pageId]),
        ]);
        if ($element === null) {
            return;
        }
        $this->editorAssets->load();
        $event->addContentAbove($element);
    }
}
