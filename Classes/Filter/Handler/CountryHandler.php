<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Handler;

use GeorgRinger\RecordlistFilter\Filter\Field\Field;
use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use TYPO3\CMS\Core\Country\CountryFilter;
use TYPO3\CMS\Core\Country\CountryProvider;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Schema\Field\CountryFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;

/**
 * A country is stored as its ISO 3166-1 alpha 2 code. The options are the countries the field offers, labelled the
 * way the field is configured (`labelField`).
 */
final readonly class CountryHandler implements FieldHandler
{
    public function __construct(
        private CountryProvider $countryProvider,
        private ScalarConditions $conditions,
    ) {}

    public function supports(FieldTypeInterface $field): bool
    {
        return $field instanceof CountryFieldType;
    }

    public function describe(FieldTypeInterface $field, FieldContext $context): ?Field
    {
        $configuration = $field->getConfiguration();
        $filter = new CountryFilter($configuration['filter']['excludeCountries'] ?? [], $configuration['filter']['onlyCountries'] ?? []);
        $languageService = $GLOBALS['LANG'];
        $options = [];
        foreach ($this->countryProvider->getFiltered($filter) as $country) {
            $options[$country->getAlpha2IsoCode()] = match ($configuration['labelField'] ?? 'name') {
                'localizedName' => $languageService->sL($country->getLocalizedNameLabel()),
                'officialName' => $country->getOfficialName() ?? $country->getName(),
                'iso2' => $country->getAlpha2IsoCode(),
                'iso3' => $country->getAlpha3IsoCode(),
                default => $country->getName(),
            };
        }
        uasort($options, strnatcasecmp(...));
        return new Field($field->getName(), $context->label, $context->system, FieldType::Select, self::class, options: $options, tab: $context->tab);
    }

    public function build(QueryBuilder $queryBuilder, string $table, Field $field, string $operator, string $value): ?string
    {
        return $this->conditions->build($queryBuilder, $field, $operator, $value);
    }
}
