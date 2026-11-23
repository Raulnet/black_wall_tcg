<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.20, the first group — the permanents read at every instant on the cards that answer their description
 * (`Effect/PermanentGroups`, ADR 0297), the verb `give_modifier`, and « This Character cannot attack unless … »
 * (`PermanentReading#ne-peut-pas-attaquer`), on REAL cards and their REAL artefacts.
 */
final class PermanentGroupsTest extends TestCase
{
    private const string SHANKS = 'OP09-004'; // Give all of your opponent's Characters −1000 power. (12000 base power)
    private const string VIVI = 'OP04-118';   // All of your red Characters with a cost of 3 or more other than this …
    private const string EMET = 'EB04-051';   // This Character cannot attack unless there is a Character with 12000 …
    private const string RED_3 = 'OP01-023';  // a red Character with a cost of 3, no text
    private const string RED_2 = 'OP01-012';  // a red Character with a cost of 2, no text
    private const string BLUE_4 = 'OP01-066'; // a blue Character with a cost of 4, no text

    /** OP09-004 — every Character of the opponent, one played after it included (ADR 0297: a permanent is re-read). */
    public function test_a_group_of_the_opponent_is_read_at_every_instant(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $before] = FieldGames::place($game, 1, self::BLUE_4);
        [$game] = FieldGames::place($game, 0, self::SHANKS);
        [$game, $after] = FieldGames::place($game, 1, self::BLUE_4);
        [$game, $own] = FieldGames::place($game, 0, self::BLUE_4);

        self::assertSame(5000, $readers->power->of($game->state, 1, self::card($game, 1, $before)));
        self::assertSame(5000, $readers->power->of($game->state, 1, self::card($game, 1, $after)));
        self::assertSame(6000, $readers->power->of($game->state, 0, self::card($game, 0, $own)), 'not its side');
    }

    /** OP04-118 — its filters judged now: red, a cost of 3 or more, not itself; a blue or a cost-2 one does not. */
    public function test_the_filters_of_a_group_are_judged_on_each_card(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $vivi] = FieldGames::place($game, 0, self::VIVI);
        [$game, $three] = FieldGames::place($game, 0, self::RED_3);
        [$game, $two] = FieldGames::place($game, 0, self::RED_2);
        [$game, $blue] = FieldGames::place($game, 0, self::BLUE_4);
        $rush = EffectKeyword::Rush;
        $has = fn (string $id): bool => $readers->keywords->has($game->state, 0, self::card($game, 0, $id), $rush);

        self::assertTrue($has($three));
        self::assertFalse($has($two), 'a cost of 2');
        self::assertFalse($has($blue), 'blue');
        self::assertFalse($has($vivi), '« other than this Character »');
    }

    /** EB04-051 — it cannot attack until a Character with 12000 base power or more is on the field (Shanks). */
    public function test_a_permanent_forbids_the_attack_unless(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $emet] = FieldGames::place($game, 0, self::EMET);
        self::assertTrue($readers->keywords->forbids($game->state, self::card($game, 0, $emet), Prohibitions::VERB));

        [$game] = FieldGames::place($game, 1, self::SHANKS);

        self::assertFalse($readers->keywords->forbids($game->state, self::card($game, 0, $emet), Prohibitions::VERB));
    }

    /** The cards of the corpus read in full by these forms. */
    public function test_cards_printing_them_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::SHANKS, self::VIVI, self::EMET, 'OP04-001', 'OP02-024', 'ST14-001', 'OP12-070', 'OP02-121'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private static function card(LiveGame $game, int $seat, string $id): CardInstance
    {
        return $game->state->seat($seat)->cardsById()[$id];
    }
}
