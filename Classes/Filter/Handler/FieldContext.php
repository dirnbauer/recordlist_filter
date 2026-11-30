<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

/**
 * What the catalog knows about a field regardless of its kind.
 */
final readonly class FieldContext
{
    public function __construct(
        public string $label,
        public bool $system,
        public ?string $tab,
    ) {}
}
