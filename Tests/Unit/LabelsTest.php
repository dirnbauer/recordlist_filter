<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Unit;

use GeorgRinger\RecordlistFilter\Filter\Field\FieldType;
use GeorgRinger\RecordlistFilter\Filter\Handler\CountCondition;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class LabelsTest extends UnitTestCase
{
    private const LANGUAGE_DIRECTORY = __DIR__ . '/../../Resources/Private/Language/';

    #[Test]
    public function germanHasExactlyTheLabelsOfTheEnglishSource(): void
    {
        $german = $this->readUnits('de.messages.xlf', 'target');

        self::assertSame(array_keys($this->readUnits('messages.xlf', 'source')), array_keys($german));
        foreach ($german as $key => $text) {
            self::assertNotSame('', $text, $key);
        }
    }

    #[Test]
    public function everyLabelUsedInTheJavaScriptExists(): void
    {
        $keys = array_keys($this->readUnits('messages.xlf', 'source'));
        $script = (string)file_get_contents(__DIR__ . '/../../Resources/Public/JavaScript/filter-editor-element.js');

        preg_match_all("/\\bt\\(\\s*'([^']+)'/", $script, $match);
        self::assertNotEmpty($match[1]);
        foreach (array_unique($match[1]) as $key) {
            self::assertContains($key, $keys, $key);
        }
    }

    #[Test]
    public function labelsBuiltFromAnIdentifierExist(): void
    {
        $keys = array_keys($this->readUnits('messages.xlf', 'source'));
        $operators = array_map(static fn(FieldType $type): array => $type->operators(), FieldType::cases());
        $operators[] = CountCondition::OPERATORS;

        foreach (array_unique(array_merge(...array_values($operators))) as $operator) {
            self::assertContains('operator.' . $operator, $keys, $operator);
        }
        foreach (['condition.and', 'condition.or', 'condition.not', 'group.fields', 'group.system'] as $key) {
            self::assertContains($key, $keys, $key);
        }
    }

    #[Test]
    public function everyPlaceholderOfTheSourceIsPartOfTheTranslation(): void
    {
        $german = $this->readUnits('de.messages.xlf', 'target');
        foreach ($this->readUnits('messages.xlf', 'source') as $key => $text) {
            preg_match_all('/\{(\w+)\}/', $text, $source);
            preg_match_all('/\{(\w+)\}/', $german[$key], $target);
            self::assertEqualsCanonicalizing($source[1], $target[1], $key);
        }
    }

    /**
     * @return array<string, string>
     */
    private function readUnits(string $file, string $element): array
    {
        $xml = simplexml_load_file(self::LANGUAGE_DIRECTORY . $file);
        $units = [];
        foreach ($xml->file->body->{'trans-unit'} as $unit) {
            $units[(string)$unit['id']] = (string)$unit->{$element};
        }

        return $units;
    }
}
