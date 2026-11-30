<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;

final readonly class FieldHandlerRegistry
{
    /**
     * @param iterable<FieldHandler> $handlers
     */
    public function __construct(
        #[AutowireIterator('recordlist_filter.field_handler')]
        private iterable $handlers,
    ) {}

    /**
     * The first handler that takes the field.
     */
    public function forSchemaField(FieldTypeInterface $field): ?FieldHandler
    {
        foreach ($this->handlers as $handler) {
            if ($handler->supports($field)) {
                return $handler;
            }
        }
        return null;
    }

    /**
     * @param string $id the class name of the handler, as a described field carries it
     */
    public function get(string $id): ?FieldHandler
    {
        foreach ($this->handlers as $handler) {
            if ($handler::class === $id) {
                return $handler;
            }
        }
        return null;
    }
}
