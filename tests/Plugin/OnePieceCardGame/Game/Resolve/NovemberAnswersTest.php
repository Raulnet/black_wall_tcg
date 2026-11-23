<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Cost\OncePerTurn;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\Play\PlayedEvents;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\EventActivations;
use App\Plugin\OnePieceCardGame\Game\Resolve\ReplacementActions;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.26, points 1 to 4 — the answers of 2026-11-23 that change the engine: the « K.O. » of a Stage (ADR
 * 0346), « up to 1 » in a replacement's action (ADR 0347), « in any order » in a cost (ADR 0348), the Event played by
 * an effect (ADR 0349) — on REAL cards and their REAL artefacts.
 */
final class NovemberAnswersTest extends TestCase
{
    private const string DRAGON_BREATH = 'OP07-017'; // [Main] K.O. … and up to 1 of … Stages with a cost of 1 …
    private const string MINI_MERRY = 'EB01-011';    // a Stage of cost 1
    private const string PICA = 'OP05-032';          // [Once Per Turn] … would be K.O.'d, you may rest up to 1 of …
    private const string KO_FIVE = 'OP18-115';       // [Main] K.O. up to 1 of … Characters with a cost of 5 or less
    private const string LOGUETOWN = 'EB01-030';     // [Activate: Main] You may place this card and 1 card from …
    private const string PAGE_ONE = 'OP04-053';      // [DON!! x1] [Once Per Turn] When you activate an Event, draw 1 …
    private const string EVENT = 'OP01-116';         // an Event with a [Main]

    /**
     * ADR 0346 — « K.O. up to 1 of your opponent's Stages with a cost of 1 or less »: the Stage goes to the top of its
     * owner's trash, nothing opens; the effect performs no `ko` another card could protect from, only a `leave`.
     */
    public function test_a_stage_knocked_out_is_placed_in_the_trash(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $stage] = FieldGames::place($game, 1, self::MINI_MERRY, 'active', 'stage');
        $effect = (new ArtefactFiles())->effects(self::DRAGON_BREATH)[0];
        $instruction = $effect->instructions()[1];
        $current = new ResolvingEffect(new QueuedEffect(0, 's0-c00', self::DRAGON_BREATH, 't0', 'main'));
        $verbs = FieldGames::readers()->verbs;

        self::assertSame([$stage], $verbs->pick($game->state, $current, $instruction)->candidates);
        $state = $verbs->apply($game->state, $current, $instruction, [$stage]);

        self::assertNotContains($stage, $state->seat(1)->zone(ZoneKind::Stage)->ids());
        self::assertSame($stage, $state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame([], $state->resolution->queue, 'no window of a K.O.');
        self::assertSame(['ko', 'leave'], EffectCheck::verbs($effect));
    }

    /**
     * ADR 0347 — Pica alone on its field: its replacement is still offered, with nothing to rest; the K.O. by
     * OP18-115 is replaced, Pica stays, its [Once Per Turn] is used. The game replays to the same bytes.
     */
    public function test_up_to_one_replaces_with_nothing_designated(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $pica] = FieldGames::place($game, 1, self::PICA);
        [$game, $card] = ResolveGames::inHand($game, 0, self::KO_FIVE);
        $effect = self::replacement(self::PICA);
        $queued = new QueuedEffect(1, $pica, self::PICA, $effect->id(), 'replacement');
        self::assertSame(ReplacementActions::REST_YOURS, ReplacementActions::form($effect->instructions()[0]));
        $ways = (new ReplacementActions(FieldGames::readers()->filters))->ways($game->state, $queued, $effect);
        self::assertSame([[]], $ways);

        $asked = ResolveGames::play($game, $card);
        $threatened = ResolveGames::answer($asked, 'choose_target:' . $pica);
        self::assertSame([RequestKind::Choice, 1], [ResolveGames::offerKind($threatened),
            $threatened->state->pending?->seat]);
        $replace = array_values(array_filter(
            ResolveGames::ids($threatened),
            static fn (string $id): bool => str_starts_with($id, 'apply_replacement'),
        ));
        self::assertCount(1, $replace);
        $done = ResolveGames::answer($threatened, $replace[0]);

        self::assertContains($pica, $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertTrue(OncePerTurn::used($done->state, $pica, $effect->id()));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** ADR 0347 — with a Character of cost 3 or more, resting it is one way, and resting none another. */
    public function test_up_to_one_offers_each_character_and_none(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $pica] = FieldGames::place($game, 1, self::PICA);
        [$game, $other] = FieldGames::place($game, 1, self::PAGE_ONE);
        $effect = self::replacement(self::PICA);
        $queued = new QueuedEffect(1, $pica, self::PICA, $effect->id(), 'replacement');

        $ways = (new ReplacementActions(FieldGames::readers()->filters))->ways($game->state, $queued, $effect);

        self::assertSame([[$other], []], $ways);
    }

    /**
     * ADR 0348 — Loguetown activated: one verified answer names the Stage itself and one card of the hand, in the
     * order the player gives; without the Stage it is refused. The last card named is the bottom card.
     */
    public function test_this_card_and_one_from_the_hand_in_any_order(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $town] = FieldGames::place($game, 0, self::LOGUETOWN, 'active', 'stage');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->ids();

        $asked = ResolveGames::answer($game, 'activate_effect:' . $town . '=0');
        $arrangements = ResolveGames::arrangements($asked);
        self::assertCount(1, $arrangements);
        self::assertSame([ActionKind::ChooseTarget, [2], [$town]], [$arrangements[0]->kind, $arrangements[0]->sizes,
            $arrangements[0]->required]);
        self::assertSame([$town, ...$hand], $arrangements[0]->candidates);
        $refused = SetupGames::referee()->answer($asked, 0, 'choose_target:' . $hand[0] . ',' . $hand[1]);
        self::assertFalse($refused->verdict->isAccepted(), 'the Stage itself is required');

        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $town . ',' . $hand[0]));

        $deck = $done->state->seat(0)->zone(ZoneKind::Deck)->ids();
        self::assertSame([$town, $hand[0]], array_slice($deck, -2), 'the hand card is the bottom card');
        self::assertNotContains($town, $done->state->seat(0)->zone(ZoneKind::Stage)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** ADR 0349 — an Event played by an effect: its [Main] waits first, Page One's window after it, in no group. */
    public function test_an_event_played_by_an_effect_opens_the_window(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $pageOne] = FieldGames::place($game, 0, self::PAGE_ONE);
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $card = array_shift($data['zones']['hand']);
            unset($card['state'], $card['faceUp']);
            array_unshift($data['zones']['trash'], ['card' => self::EVENT] + $card);

            return $data;
        });
        $event = $game->state->seat(0)->zone(ZoneKind::Trash)->ids()[0];
        $texts = new ArtefactFiles();
        $cards = SetupGames::corpus();
        $played = new PlayEffects(
            $texts,
            new PlayedEvents($texts, $cards, Readers::of($cards, $texts)->filters),
            new EventActivations($texts),
        );

        $queue = $played->playedByEffect($game->state, 0, $event)->resolution->queue;

        self::assertSame([$event, $pageOne], array_map(static fn (QueuedEffect $one): string => $one->card, $queue));
        self::assertSame([PlayEffects::BY_EFFECT, WindowEvents::WHEN], array_map(
            static fn (QueuedEffect $one): string => $one->window,
            $queue,
        ));
        self::assertNull($queue[1]->together);
    }

    /** The cards of the corpus read in full, without a game; OP17-116 shows its next gap. */
    public function test_cards_of_the_answers_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::DRAGON_BREATH, 'OP02-118', 'OP13-098', 'OP14-088', 'OP17-018', self::PICA, self::LOGUETOWN,
            self::PAGE_ONE, 'OP10-003'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
        $remainders = $coverage->card('OP17-116')->remainders;
        self::assertStringContainsString('has_keyword', $remainders[0]->missing);
    }

    private static function replacement(string $number): CompiledEffect
    {
        foreach ((new ArtefactFiles())->effects($number) as $effect) {
            if (null !== $effect->node->node('replaces')) {
                return $effect;
            }
        }
        self::fail($number . ' prints no replacement.');
    }
}
