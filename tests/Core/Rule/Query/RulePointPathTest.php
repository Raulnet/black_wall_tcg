<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule\Query;

use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Query\RuleLocaleResolver;
use App\Core\Rule\Query\RulePoint;
use PHPUnit\Framework\TestCase;

/**
 * The breadcrumb names each entry once, and a rule body's `lang` is the language of the locale served
 * (one-piece E0/5.1.2).
 */
final class RulePointPathTest extends TestCase
{
    /**
     * A rulebook with no part above its chapters: section `1` is also the first prefix of `1.2.1`.
     */
    public function test_a_section_that_is_also_an_ancestor_appears_once(): void
    {
        $path = $this->point('1.2.1', ['1', '1.2'])->path([$this->rule('1')]);

        self::assertSame(['1', '1.2'], $this->indexes($path));
    }

    /**
     * Riftbound's shape: the part and section are not prefixes of the number, and nothing is dropped.
     */
    public function test_headings_that_are_not_prefixes_are_all_kept(): void
    {
        $path = $this->point('103.2.b', ['103', '103.2'])->path([$this->rule('100'), $this->rule('101')]);

        self::assertSame(['100', '101', '103', '103.2'], $this->indexes($path));
    }

    public function test_the_language_tag_is_the_language_of_the_locale(): void
    {
        $resolver = new RuleLocaleResolver();

        self::assertSame('fr', $resolver->languageTag('fr_FR'));
        self::assertSame('en', $resolver->languageTag('en_EN'));
        self::assertSame('pt', $resolver->languageTag('pt-BR'));
    }

    /**
     * @param list<string> $ancestors
     */
    private function point(string $index, array $ancestors): RulePoint
    {
        return new RulePoint(
            rule: $this->rule($index),
            ancestors: array_map($this->rule(...), $ancestors),
            children: [],
            cites: [],
            citedBy: [],
            previous: null,
            next: null,
            locale: 'fr_FR',
        );
    }

    private function rule(string $index): GameRule
    {
        return (new GameRule())->setRuleIndex($index);
    }

    /**
     * @param GameRule[] $rules
     * @return list<string|null>
     */
    private function indexes(array $rules): array
    {
        return array_values(array_map(static fn (GameRule $rule): ?string => $rule->getRuleIndex(), $rules));
    }
}
