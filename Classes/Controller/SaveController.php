<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Controller;

use GeorgRinger\RecordlistFilter\Event\ModifyStoredFilterEvent;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldAccess;
use GeorgRinger\RecordlistFilter\Filter\FilterNormalizer;
use GeorgRinger\RecordlistFilter\Filter\TableInfo;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Core\Http\JsonResponse;

/**
 * Reached through the route `ajax_recordlist_filter_save`, which requires a login and the request
 * token the URL was generated with.
 */
#[AsController]
final readonly class SaveController
{
    private const MAX_JSON_DEPTH = 32;

    public function __construct(
        private TableInfo $tableInfo,
        private FieldAccess $fieldAccess,
        private FilterNormalizer $normalizer,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    public function saveAction(ServerRequestInterface $request): ResponseInterface
    {
        $body = $request->getParsedBody();
        $table = (string)($body['table'] ?? '');
        if (!$this->tableInfo->exists($table)) {
            return new JsonResponse(['success' => false], 400);
        }
        if (!$this->fieldAccess->canReadTable($table)) {
            return new JsonResponse(['success' => false], 403);
        }
        $rules = json_decode((string)($body['rules'] ?? ''), true, self::MAX_JSON_DEPTH);
        $filter = is_array($rules) ? $this->normalizer->normalize($rules) : ['rules' => []];
        $backendUser = $GLOBALS['BE_USER'];
        if ($filter['rules'] !== []) {
            $backendUser->uc['recordlist_filter'][$table] = $this->eventDispatcher
                ->dispatch(new ModifyStoredFilterEvent($table, $body, $filter))
                ->getFilter();
        } else {
            unset($backendUser->uc['recordlist_filter'][$table]);
        }
        $backendUser->writeUC();
        return new JsonResponse(['success' => true]);
    }
}
