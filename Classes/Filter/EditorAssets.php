<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter;

use GeorgRinger\RecordlistFilter\Event\ModifyEditorAssetsEvent;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Page\PageRenderer;

final readonly class EditorAssets
{
    public function __construct(
        private PageRenderer $pageRenderer,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    public function load(): void
    {
        $assets = $this->eventDispatcher->dispatch(new ModifyEditorAssetsEvent(
            '@georgringer/recordlist-filter/filter-editor.js',
            ['EXT:recordlist_filter/Resources/Public/Css/filter-editor.css'],
        ));
        foreach ($assets->getStylesheets() as $stylesheet) {
            $this->pageRenderer->addCssFile($stylesheet);
        }
        $this->pageRenderer->getJavaScriptRenderer()->addJavaScriptModuleInstruction(
            JavaScriptModuleInstruction::create($assets->getJavaScriptModule())
        );
    }
}
