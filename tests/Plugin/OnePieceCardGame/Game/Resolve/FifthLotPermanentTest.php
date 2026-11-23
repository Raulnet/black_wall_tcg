<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Effect\PermanentReading;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.22, fifth slice — the permanents (`Effect/PermanentReading#avec-une-protection`, `#peut-aussi-attaquer`,
 * `Resolve/CardFilters#le-nom-du-texte`), on REAL cards and their REAL artefacts.
 */
final class FifthLotPermanentTest extends TestCase
{
    private const string PROTECTS = 'EB03-018';   // [Opponent's Turn] This Character cannot be K.O.'d … and gains …
    private const string ALIAS = 'EB02-016';      // Also treat this card's name as [Tony Tony.Chopper] …
    private const string ACTIVES = 'OP04-090';    // This Character can also attack active Characters.
    private const string WEAK = 'EB01-017';       // a Character

    /** The protection is `KoGuards`' and the `gains` is read here, the two of one permanent. */
    public function test_a_permanent_that_protects_also_grants(): void
    {
        $effect = (new ArtefactFiles())->effects(self::PROTECTS)[0];

        $reads = PermanentReading::of($effect);

        self::assertNotNull($reads);
        self::assertSame([[ModifiedValue::Keyword, 'blocker']], array_map(
            static fn (array $read): array => [$read['modifies'], $read['keyword']],
            $reads,
        ));
    }

    /** 2.1.3 — a name filter holds for the name the text gives, an `other_than` for neither name. */
    public function test_a_name_given_by_the_text_is_the_cards_name_too(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = FieldGames::place($game, 0, self::ALIAS);
        $instance = $game->state->seat(0)->cardsById()[$card];
        $filters = FieldGames::readers()->filters;

        self::assertTrue($filters->hold($game->state, 0, $instance, [self::named('name', 'Tony Tony.Chopper')]));
        self::assertFalse($filters->hold($game->state, 0, $instance, [self::named('other_than', 'Tony Tony.Chopper')]));
    }

    /** 7.1.1.2 « sauf indication contraire » — the opponent's ACTIVE Character is a target of this attacker. */
    public function test_this_character_may_attack_an_active_character(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $attacker] = FieldGames::place($game, 0, self::ACTIVES);
        [$game, $weak] = FieldGames::place($game, 1, self::WEAK);
        self::assertSame(ZoneKind::Character, self::zoneOf($game, 1, $weak));

        $declared = ResolveGames::answer($game, 'declare_attack:' . $attacker);

        self::assertContains('attack_target:' . $weak, ResolveGames::ids($declared));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::PROTECTS, 'OP02-114', self::ALIAS, 'OP01-121', 'OP02-042',
            'OP01-021', 'OP02-014', 'OP06-110'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private static function named(string $filter, string $name): Node
    {
        return new Node(['filter' => $filter, 'value' => ['reference' => 'name', 'text' => $name]]);
    }

    private static function zoneOf(\App\Plugin\OnePieceCardGame\Game\LiveGame $game, int $seat, string $id): ?ZoneKind
    {
        foreach ([ZoneKind::Character, ZoneKind::Leader] as $zone) {
            if (in_array($id, $game->state->seat($seat)->zone($zone)->ids(), true)) {
                return $zone;
            }
        }

        return null;
    }
}
