<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Event;

/**
 * Dispatched with the normalized filter of a table before it is stored for the backend user.
 */
final class ModifyStoredFilterEvent
{
    /**
     * @param array<string, mixed> $requestBody
     * @param array<string, mixed> $filter
     */
    public function __construct(
        private readonly string $table,
        private readonly array $requestBody,
        private array $filter,
    ) {}

    public function getTable(): string
    {
        return $this->table;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRequestBody(): array
    {
        return $this->requestBody;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilter(): array
    {
        return $this->filter;
    }

    /**
     * @param array<string, mixed> $filter
     */
    public function setFilter(array $filter): void
    {
        $this->filter = $filter;
    }
}
