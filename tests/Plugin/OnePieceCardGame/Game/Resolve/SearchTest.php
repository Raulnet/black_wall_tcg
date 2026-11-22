<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\Pick;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.3 — « Activate this card's [On Play] effect » and the search in the deck (`look_at`, `reveal`, the `add`
 * of the card revealed, `place` / `trash` the rest), on REAL cards of the decks and their REAL artefacts: since
 * E4/5.1.2 the compiler writes the source of a `reveal` that follows a `look_at` (its `refersTo`, toward the cards
 * looked at), which `SourcedTexts` wrote by hand until then. A `reveal` with no source is no longer printed by any
 * card of the decks: that gap is proved on an artefact whose source is taken out.
 */
final class SearchTest extends TestCase
{
    private const string ATLAS = 'EB05-050';   // [On Play] Look at 4 …; reveal up to 1 <Wisdom> …; place the rest at the bottom
    private const string ERA = 'OP09-096';     // [Main] Look at 3 …; reveal up to 1 {Blackbeard Pirates} …; trash the rest
    private const string RAYLEIGH = 'OP14-108'; // [Trigger] Activate this card's [On Play] effect. — text not read
    private const string USOPP = 'OP17-080';   // [On Play] Look at 3 …; reveal up to 1 {Elbaph} …; trash the rest
    private const string WISE = 'EB05-010';    // <Wisdom>
    private const string ELBAPH = 'OP17-081';  // {Elbaph}
    private const string OTHER = 'OP14-108';   // <Slash>, {Former Roger Pirates}: neither

    /**
     * 8.4.1, 10.2.3.1.1 — the three `activate` of the decks, on their REAL artefacts: each activated effect the engine
     * executes is whole — `OP14-108` too, whose « If your Leader is multicolored » the engine reads since fiche 3.6.11
     * (it was the `moteur` gap of its `activate`, named with both effects) — never « verbe `activate` » any more.
     */
    public function test_an_activate_is_skipped_with_the_gap_of_the_effect_it_activates(): void
    {
        $check = self::check(new ArtefactFiles());
        $gaps = [];
        foreach ([self::ATLAS, self::ERA, self::RAYLEIGH] as $number) {
            $gap = $check->gap(self::effect(new ArtefactFiles(), $number, 'g0'));
            $gaps[$number] = [$gap?->cause, $gap?->missing, $gap?->node];
        }

        self::assertSame([
            self::ATLAS => [null, null, null],
            self::ERA => [null, null, null],
            self::RAYLEIGH => [null, null, null],
        ], $gaps);
    }

    /**
     * A `reveal` reads its source by the anaphora only: one with a `from` is an engine gap, never a guess; none at all
     * stays the compiler's gap. No card of the decks prints a `reveal` after a `look_at` whose artefact lacks the
     * source any more (E4/5.1.2): the real `EB05-050` is whole, and the two gaps are proved on its artefact with the
     * source taken out, then with a `from` put in its place.
     */
    public function test_a_reveal_without_the_anaphora_is_never_guessed(): void
    {
        $effect = self::effect(new ArtefactFiles(), self::ATLAS, 't0');
        $data = $effect->node->data;
        self::assertSame('t0.i0.target', $data['instructions'][1]['target']['refersTo'], 'the real artefact: sourced');
        $data['instructions'][1]['target']['refersTo'] = null;
        $unsourced = new CompiledEffect(self::ATLAS, CompiledEffect::TEXT, new Node($data));
        $data['instructions'][1]['from'] = ['zone' => 'deck_zone', 'owner' => 'your', 'position' => 'top'];
        $from = new CompiledEffect(self::ATLAS, CompiledEffect::TEXT, new Node($data));

        $check = self::check(new ArtefactFiles());
        self::assertNull($check->gap($effect));
        self::assertSame(['ast', 't0.i1'], [$check->gap($unsourced)?->cause, $check->gap($unsourced)?->node]);
        self::assertSame(['moteur', 'source `from` d\'un `reveal` (`deck_zone`)'], [
            $check->gap($from)?->cause, $check->gap($from)?->missing]);
    }

    /** 3.1.7 — the order of cards placed at once: one option per permutation, none asked for a single card. */
    public function test_the_order_offer_is_every_permutation(): void
    {
        self::assertCount(120, Pick::inOrder(['s0-c01', 's0-c02', 's0-c03', 's0-c04', 's0-c05'])->options());
        self::assertCount(24, Pick::inOrder(['s0-c01', 's0-c02', 's0-c03', 's0-c04'])->options());
        self::assertSame([['s0-c01', 's0-c02'], ['s0-c02', 's0-c01']], Pick::inOrder(['s0-c01', 's0-c02'])->options());
        self::assertSame(['s0-c01'], Pick::inOrder(['s0-c01'])->only());
        self::assertSame([], Pick::inOrder([])->only());
    }

    /**
     * EB05-050 « [On Play] Look at 4 cards from the top of your deck; reveal up to 1 card with the <Wisdom> attribute
     * and add it to your hand. Then, place the rest at the bottom of your deck in any order. » — the four top cards
     * looked at (they stay, 11.3.2), the one <Wisdom> card offered (« up to 1 »: or nothing), revealed and added, the
     * three others placed at the bottom in the order the player chooses (3.1.7, one verified answer). Replays to the
     * byte.
     */
    public function test_a_search_reveals_adds_and_places_the_rest_at_the_bottom_in_the_order_chosen(): void
    {
        $referee = self::referee();
        [$game, $atlas] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, self::ATLAS);
        $game = self::deckTop($game, 0, [self::OTHER, self::WISE, self::OTHER, self::OTHER]);
        $deck = $game->state->seat(0)->zone(ZoneKind::Deck)->ids();
        [$a, $wise, $b, $c] = array_slice($deck, 0, 4);

        $asked = ResolveGames::play($game, $atlas, $referee);

        self::assertSame([RequestKind::Target, 0], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        self::assertSame($deck, $asked->state->seat(0)->zone(ZoneKind::Deck)->ids(), '11.3.2: looked, still there');
        self::assertSame([$a, $wise, $b, $c], $asked->state->resolution->current?->designated['t0.i0.target']);
        self::assertSame(['choose_nothing', 'choose_target:' . $wise], ResolveGames::ids($asked, $referee));

        $ordering = ResolveGames::answer($asked, 'choose_target:' . $wise, $referee);

        self::assertContains($wise, $ordering->state->seat(0)->zone(ZoneKind::Hand)->ids(), 'revealed, then added');
        $arrangement = ResolveGames::arrangements($ordering, $referee)[0];
        self::assertSame([ActionKind::PlaceInOrder, [$a, $b, $c], [3], false], [$arrangement->kind,
            $arrangement->candidates, $arrangement->sizes, $arrangement->sides]);
        self::assertNull($arrangement->judge('place_in_order:' . implode(',', [$c, $a])), 'every card is placed');

        $done = ResolveGames::answer($ordering, 'place_in_order:' . implode(',', [$c, $a, $b]), $referee);

        $after = $done->state->seat(0)->zone(ZoneKind::Deck)->ids();
        self::assertSame([$c, $a, $b], array_slice($after, -3), 'the last designated is the bottom card');
        self::assertSame(array_slice($deck, 4), array_slice($after, 0, -3));
        self::assertSame([$wise], self::fact($done, 2)->cards, 'what both seats saw: the card revealed');
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes($referee->replay($done->log)));
    }

    /**
     * OP17-080 « [On Play] Look at 3 cards …; reveal up to 1 {Elbaph} type card and add it to your hand. Then, trash
     * the rest. » — nothing chosen (« up to 1 »), the three looked cards trashed one by one in the order chosen, the
     * last on top (3.5.2).
     */
    public function test_a_search_that_reveals_nothing_trashes_the_rest_in_the_order_chosen(): void
    {
        $referee = self::referee();
        [$game, $usopp] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, self::USOPP);
        $game = self::deckTop($game, 0, [self::ELBAPH, self::OTHER, self::OTHER]);
        [$a, $b, $c] = array_slice($game->state->seat(0)->zone(ZoneKind::Deck)->ids(), 0, 3);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $asked = ResolveGames::play($game, $usopp, $referee);
        self::assertSame(['choose_nothing', 'choose_target:' . $a], ResolveGames::ids($asked, $referee));
        $ordering = ResolveGames::answer($asked, 'choose_nothing', $referee);
        $done = ResolveGames::answer($ordering, 'place_in_order:' . implode(',', [$a, $b, $c]), $referee);

        self::assertSame([$c, $b, $a], array_slice($done->state->seat(0)->zone(ZoneKind::Trash)->ids(), 0, 3));
        self::assertSame($hand - 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count(), 'Usopp played, nothing added');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes($referee->replay($done->log)));
    }

    /**
     * 1.3.2 — a deck of two cards, « look at 4 »: the two are looked at; no <Wisdom> card, no request; both placed back
     * at the bottom in the order chosen.
     */
    public function test_a_deck_shorter_than_the_look_gives_what_it_holds(): void
    {
        $referee = self::referee();
        [$game, $atlas] = ResolveGames::inHand(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, self::ATLAS);
        $game = self::deckTop(ResolveGames::keep($game, 0, 'deck', 2), 0, [self::OTHER, self::OTHER]);
        [$a, $b] = $game->state->seat(0)->zone(ZoneKind::Deck)->ids();

        $ordering = ResolveGames::play($game, $atlas, $referee);

        self::assertSame(['place_in_order:' . $a . ',' . $b], ResolveGames::ids($ordering, $referee));
        self::assertSame([$a, $b], ResolveGames::arrangements($ordering, $referee)[0]->candidates);
        $done = ResolveGames::answer($ordering, 'place_in_order:' . $b . ',' . $a, $referee);
        self::assertSame([$b, $a], $done->state->seat(0)->zone(ZoneKind::Deck)->ids());
    }

    /**
     * 10.1.5.1, 10.2.3.1.1, 8.6.3, 10.1.5.3 — EB05-050's [Déclenchement] « Activate this card's [On Play] effect »: the
     * [On Play] is queued and resolves after it, its card still in no zone; the search runs; then the card goes on top
     * of its owner's trash.
     */
    public function test_an_activated_effect_resolves_after_the_trigger_with_its_card_in_no_zone(): void
    {
        $referee = self::referee();
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        $game = BattleGames::withoutCounters($game, $defender);
        $game = PlayGames::arranged($game, $defender, static function (array $data): array {
            $data['zones']['life'][0]['card'] = self::ATLAS;

            return $data;
        });
        $game = self::deckTop($game, $defender, [self::OTHER, self::OTHER, self::OTHER, self::OTHER]);
        $card = $game->state->seat($defender)->zone(ZoneKind::Life)->ids()[0];
        $looked = array_slice($game->state->seat($defender)->zone(ZoneKind::Deck)->ids(), 0, 4);

        $declared = ResolveGames::answer($game, sprintf('declare_attack:s%d-c00', $attacker), $referee);
        $asked = BattleGames::leaderActionDeclined(
            ResolveGames::answer($declared, sprintf('attack_target:s%d-c00', $defender), $referee),
            $referee,
        );
        $ordering = ResolveGames::answer($asked, 'reveal_trigger:' . $card, $referee);

        self::assertSame([RequestKind::Target, $defender], [$ordering->state->pending?->kind, $ordering->state->pending?->seat]);
        self::assertSame([$card], array_map(static fn ($held): string => $held->id, $ordering->state->resolution->outside));
        self::assertSame(['seat' => $defender, 'card' => $card, 'number' => self::ATLAS, 'effect' => 't0',
            'window' => 'trigger'], $ordering->state->resolution->current?->effect->toArray());
        self::assertSame($looked, ResolveGames::arrangements($ordering, $referee)[0]->candidates, 'four to order');

        $done = ResolveGames::answer($ordering, 'place_in_order:' . implode(',', $looked), $referee);

        self::assertSame($card, $done->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0], '10.1.5.3');
        self::assertSame($looked, array_slice($done->state->seat($defender)->zone(ZoneKind::Deck)->ids(), -4));
        self::assertTrue($done->state->resolution->isEmpty());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes($referee->replay($done->log)));
    }

    private static function referee(): Referee
    {
        return DraftRules::referee(SetupGames::corpus(), new ArtefactFiles());
    }

    private static function check(CompiledTexts $texts): EffectCheck
    {
        return new EffectCheck(Readers::of(SetupGames::corpus(), $texts)->conditions, new EffectActivation($texts));
    }

    private static function effect(CompiledTexts $texts, string $number, string $id): CompiledEffect
    {
        foreach ($texts->effects($number) as $effect) {
            if ($id === $effect->id()) {
                return $effect;
            }
        }
        self::fail(sprintf('%s has no effect %s.', $number, $id));
    }

    /** @param list<string> $numbers the top cards of `$seat`'s deck renamed, top first */
    private static function deckTop(LiveGame $game, int $seat, array $numbers): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($numbers): array {
            foreach ($numbers as $position => $number) {
                $data['zones']['deck'][$position]['card'] = $number;
            }

            return $data;
        });
    }

    /** The fact `$back` facts before the last. */
    private static function fact(LiveGame $game, int $back): \App\Plugin\OnePieceCardGame\Game\Fact\Fact
    {
        return $game->log->facts[$game->log->count() - $back];
    }
}
