<?php

declare(strict_types=1);

namespace GeorgRinger\RecordlistFilter\Tests\Unit;

use GeorgRinger\RecordlistFilter\Filter\FilterNormalizer;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class FilterNormalizerTest extends UnitTestCase
{
    private const RULE = ['field' => 'title', 'operator' => 'contains', 'value' => 'a'];

    #[Test]
    public function onlyKnownKeysAndTheExpectedTypesAreKept(): void
    {
        $normalized = (new FilterNormalizer())->normalize([
            'condition' => 'DROP TABLE',
            'not' => 'yes',
            'overview' => 1,
            'injected' => 'x',
            'rules' => [self::RULE + ['extra' => 'x'], 'no array', ['field' => ['array'], 'operator' => 5, 'value' => true]],
        ]);

        self::assertSame(['condition', 'not', 'rules', 'overview'], array_keys($normalized));
        self::assertSame(['AND', true, true], [$normalized['condition'], $normalized['not'], $normalized['overview']]);
        self::assertSame(self::RULE, $normalized['rules'][0]);
        self::assertSame(['field' => '', 'operator' => '5', 'value' => '1'], $normalized['rules'][1]);
        self::assertCount(2, $normalized['rules']);
    }

    #[Test]
    public function aConditionIsAndUnlessItIsOr(): void
    {
        self::assertSame('OR', (new FilterNormalizer())->normalize(['condition' => 'OR', 'rules' => []])['condition']);
        self::assertSame('AND', (new FilterNormalizer())->normalize(['condition' => 'or', 'rules' => []])['condition']);
    }

    #[Test]
    public function stringsAreBounded(): void
    {
        $rule = (new FilterNormalizer())->normalize(['rules' => [['field' => str_repeat('f', 200), 'operator' => str_repeat('o', 200), 'value' => str_repeat('ä', 5000)]]])['rules'][0];

        self::assertSame([64, 64, 1000], [mb_strlen($rule['field']), mb_strlen($rule['operator']), mb_strlen($rule['value'])]);
    }

    #[Test]
    public function theNumberOfRulesIsBoundedAcrossAllGroups(): void
    {
        $group = ['rules' => array_fill(0, 40, self::RULE)];
        $normalized = (new FilterNormalizer())->normalize(['rules' => [$group, $group]]);

        $total = array_sum(array_map(static fn(array $child): int => count($child['rules']), $normalized['rules']));
        self::assertLessThanOrEqual(FilterNormalizer::MAX_RULES, $total + count($normalized['rules']));
    }

    #[Test]
    public function groupsBeyondTheMaximumDepthAreLeftOut(): void
    {
        $tree = ['rules' => [self::RULE]];
        for ($i = 0; $i < 10; $i++) {
            $tree = ['rules' => [self::RULE, $tree]];
        }

        $depth = 1;
        $node = (new FilterNormalizer())->normalize($tree);
        while (isset($node['rules'][1]['rules'])) {
            $node = $node['rules'][1];
            $depth++;
        }

        self::assertSame(FilterNormalizer::MAX_DEPTH, $depth);
    }

    #[Test]
    public function theOverviewFlagExistsOnlyOnTheOutermostGroup(): void
    {
        $normalized = (new FilterNormalizer())->normalize(['overview' => true, 'rules' => [['overview' => true, 'rules' => [self::RULE]]]]);

        self::assertTrue($normalized['overview']);
        self::assertArrayNotHasKey('overview', $normalized['rules'][0]);
    }
}
