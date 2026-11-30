<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Field;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\TcaSchema;

/**
 * Decides what the current backend user may filter by. This is evaluated whenever fields are needed,
 * never taken from a stored filter, so a permission that is taken away later is gone from the next request on.
 */
final readonly class FieldAccess
{
    public function canReadTable(string $table): bool
    {
        return $this->getBackendUser()->check('tables_select', $table);
    }

    /**
     * The columns of the schema the user may use: the ones the form shows in some type (`$layout`, see
     * FormLayout) and, for fields that need an explicit allow, the ones allowed. A column no type shows is not
     * editable for anyone, so it is no filter either.
     *
     * @param array<string, string|null> $layout the fields of the form by name, empty if there is nothing to go by
     * @return array<string, FieldTypeInterface>
     */
    public function getUsableFields(string $table, TcaSchema $schema, array $layout): array
    {
        $fields = [];
        foreach ($schema->getFields() as $field) {
            $name = $field->getName();
            if ($layout !== [] && !array_key_exists($name, $layout)) {
                continue;
            }
            if ($field->supportsAccessControl() && !$this->getBackendUser()->check('non_exclude_fields', $table . ':' . $name)) {
                continue;
            }
            $fields[$name] = $field;
        }
        return $fields;
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
