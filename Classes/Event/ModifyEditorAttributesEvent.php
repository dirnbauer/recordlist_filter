<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Event;

/**
 * Dispatched before the element of the filter editor is rendered. Listeners add attributes the editor script reads.
 */
final class ModifyEditorAttributesEvent
{
    /**
     * @param array<string, string> $attributes
     */
    public function __construct(
        private readonly string $table,
        private readonly int $pageId,
        private readonly bool $compact,
        private array $attributes,
    ) {}

    public function getTable(): string
    {
        return $this->table;
    }

    public function getPageId(): int
    {
        return $this->pageId;
    }

    public function isCompact(): bool
    {
        return $this->compact;
    }

    /**
     * @return array<string, string>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function setAttribute(string $name, string $value): void
    {
        $this->attributes[$name] = $value;
    }
}
