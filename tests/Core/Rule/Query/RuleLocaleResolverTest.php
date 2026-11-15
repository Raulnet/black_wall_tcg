<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule\Query;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRuleText;
use App\Core\Rule\Query\RuleLocaleResolver;
use PHPUnit\Framework\TestCase;

/**
 * The three answers of the locale a rulebook is served in, in order (one-piece E0/5.1, ADR 0180).
 */
final class RuleLocaleResolverTest extends TestCase
{
    public function test_the_game_reference_locale_is_served_by_default(): void
    {
        self::assertSame('fr_FR', (new RuleLocaleResolver())->resolve((new Game())->setRulesLocale('fr_FR')));
    }

    public function test_a_game_with_no_reference_locale_falls_back_on_the_default(): void
    {
        self::assertSame(GameRuleText::DEFAULT_LOCALE, (new RuleLocaleResolver())->resolve(new Game()));
    }

    public function test_an_explicit_locale_wins_and_an_empty_one_counts_as_absent(): void
    {
        $game = (new Game())->setRulesLocale('fr_FR');
        $resolver = new RuleLocaleResolver();

        self::assertSame('en_EN', $resolver->resolve($game, 'en_EN'));
        self::assertSame('fr_FR', $resolver->resolve($game, ''));
        self::assertSame('fr_FR', $resolver->resolve($game, null));
    }
}
