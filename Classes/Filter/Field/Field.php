<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Filter\Field;

/**
 * A field the user may filter by, as the editor and the query builders see it.
 */
final readonly class Field
{
    /**
     * @param array<string, string> $options Values of a select or the records of a relation, by value, in the order to show them
     * @param array<string, int> $levels Depth in the tree of a relation to a tree of records, by value
     * @param string|null $tab translated label of the tab of the form the field is under
     * @param string|null $dateFormat date, datetime, datetimesec, time or timesec (date fields only)
     * @param string|null $nativeType dbType of a date field stored in a native column
     * @param string $handler class name of the FieldHandler that builds the rules of this field
     * @param string[]|null $operators the operators of the field, those of its type if not set
     * @param bool $inverted whether the checkbox is shown the other way round than it is stored (`invertStateDisplay` in the TCA)
     * @param bool $nullable whether the column can hold NULL, which then means "no value" (`nullable` in the TCA)
     */
    public function __construct(
        public string $id,
        public string $label,
        public bool $system,
        public FieldType $type,
        public string $handler,
        public array $options = [],
        public ?Relation $relation = null,
        public ?string $dateFormat = null,
        public ?string $nativeType = null,
        public array $levels = [],
        public ?string $tab = null,
        public ?array $operators = null,
        public bool $nullable = false,
        public bool $inverted = false,
    ) {}

    /**
     * @return string[]
     */
    public function operators(): array
    {
        return $this->operators ?? $this->type->operators();
    }

    /**
     * What the editor gets. Nothing about the storage of a relation leaves the server.
     */
    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'label' => $this->label,
            'group' => $this->system ? 'system' : 'fields',
            'type' => $this->type->value,
            'operators' => $this->operators(),
            'options' => $this->getOptionList(),
            'tab' => $this->tab,
        ];
        if ($this->type === FieldType::Boolean) {
            $data['inverted'] = $this->inverted;
        }
        if ($this->type === FieldType::Date) {
            $data['format'] = $this->dateFormat;
            $data['native'] = $this->nativeType;
        }
        return $data;
    }

    /**
     * The options as a list: an object with numeric keys would be reordered by the browser.
     *
     * @return list<array{value: string, label: string, level: int}>
     */
    private function getOptionList(): array
    {
        $list = [];
        foreach ($this->options as $value => $label) {
            $list[] = ['value' => (string)$value, 'label' => $label, 'level' => $this->levels[$value] ?? 0];
        }
        return $list;
    }
}
