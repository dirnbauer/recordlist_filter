<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Event;

/**
 * Dispatched when the editor is loaded. An add-on replaces the script with one that extends the editor of this extension
 * (it imports `filter-editor-element.js`) and adds its stylesheets.
 */
final class ModifyEditorAssetsEvent
{
    /**
     * @param list<string> $stylesheets
     */
    public function __construct(
        private string $javaScriptModule,
        private array $stylesheets,
    ) {}

    public function getJavaScriptModule(): string
    {
        return $this->javaScriptModule;
    }

    public function setJavaScriptModule(string $javaScriptModule): void
    {
        $this->javaScriptModule = $javaScriptModule;
    }

    /**
     * @return list<string>
     */
    public function getStylesheets(): array
    {
        return $this->stylesheets;
    }

    public function addStylesheet(string $stylesheet): void
    {
        $this->stylesheets[] = $stylesheet;
    }
}
