<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\EventListener;

use GeorgRinger\RecordlistFilter\Filter\Field\FieldAccess;
use GeorgRinger\RecordlistFilter\Filter\FilterApplier;
use TYPO3\CMS\Backend\View\Event\ModifyDatabaseQueryForRecordListingEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;

final readonly class ApplyFilter
{
    public function __construct(
        private FilterApplier $filterApplier,
        private FieldAccess $fieldAccess,
    ) {}

    #[AsEventListener('recordlist-filter/apply')]
    public function __invoke(ModifyDatabaseQueryForRecordListingEvent $event): void
    {
        $table = $event->getTable();
        $group = $GLOBALS['BE_USER']->uc['recordlist_filter'][$table] ?? null;
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        $requestedTable = (string)($request?->getParsedBody()['table'] ?? $request?->getQueryParams()['table'] ?? '');
        if (!$this->fieldAccess->canReadTable($table)) {
            return;
        }
        if (is_array($group) && $this->filterApplier->appliesTo($group, $table, $requestedTable)) {
            $this->filterApplier->apply($event->getQueryBuilder(), $table, $group);
        }
    }
}
