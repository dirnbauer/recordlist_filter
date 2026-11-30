<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Field;

use TYPO3\CMS\Core\Schema\TcaSchema;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * How the form of a table lays out its fields: the order, and the tab (`--div--`) each field is under.
 * Fields of palettes belong to the tab the palette is in. A field that appears in several types keeps the
 * place of its first appearance.
 */
final readonly class FormLayout
{
    /**
     * @return array<string, string|null> tab label (as in the TCA, not yet translated) by field name, in the order
     *                                    of the form. Empty if the table has no `showitem` to go by.
     */
    public function getFieldTabs(TcaSchema $schema): array
    {
        $layouts = iterator_to_array($schema->getSubSchemata(), false);
        // Without a type field the single type is merged into the configuration of the schema itself.
        $layouts = $layouts === [] ? [$schema] : $layouts;

        $fields = [];
        foreach ($layouts as $layout) {
            $configuration = $layout->getRawConfiguration();
            $tab = null;
            foreach (GeneralUtility::trimExplode(',', (string)($configuration['showitem'] ?? ''), true) as $item) {
                [$name, $label, $palette] = GeneralUtility::trimExplode(';', $item . ';;');
                if ($name === '--div--') {
                    $tab = $label !== '' ? $label : null;
                } elseif ($name === '--palette--') {
                    foreach (GeneralUtility::trimExplode(',', (string)($configuration['palettes'][$palette]['showitem'] ?? ''), true) as $paletteItem) {
                        $this->add($fields, GeneralUtility::trimExplode(';', $paletteItem)[0], $tab);
                    }
                } else {
                    $this->add($fields, $name, $tab);
                }
            }
        }
        return $fields;
    }

    /**
     * @param array<string, string|null> $fields
     */
    private function add(array &$fields, string $name, ?string $tab): void
    {
        if ($name !== '' && !str_starts_with($name, '--') && !array_key_exists($name, $fields)) {
            $fields[$name] = $tab;
        }
    }
}
