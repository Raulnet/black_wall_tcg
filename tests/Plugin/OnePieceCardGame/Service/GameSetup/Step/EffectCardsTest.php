<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSeatMask;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.20 — the cards an effect moves (`EffectCards`, `EffectCardLines`), the engine's artefacts read. What
 * the seventy games of `make onepiece-draft-measure` say of them is `EffectCardsSurvey`'s, played game by game by
 * `SeventyGamesTest` (task-240, ADR 0468); here:
 *
 * - the card a search reveals, private again at the next rank of the first game that plays one;
 * - the verbs no game plays — reveal, flip, shuffle, a return to the hand or the deck, a trash from the field, a card
 *   placed rested — on the state of a real rank changed as the engine writes them (`arranged()`).
 */
final class EffectCardsTest extends TestCase
{
    /** The verbs no game plays, on a real rank whose state is changed as the engine writes them. */
    public function test_the_verbs_no_game_plays_on_a_real_rank_arranged(): void
    {
        [$before, $after] = self::base();
        $character = $after->seat(0)->zone(ZoneKind::Character)->cards[0];
        $hand = $after->seat(0)->zone(ZoneKind::Hand)->cards[0];
        $life = $after->seat(0)->zone(ZoneKind::Life)->cards[0];
        $top = $after->seat(0)->zone(ZoneKind::Deck)->cards[0];

        $returned = self::moved($after, $character->id, ZoneKind::Hand, true);
        self::assertSaid(
            $before,
            $returned,
            [['move', 'character', 'hand']],
            'effect.to_hand',
            ['X returns to hand', 'X retourne en main'],
        );

        $placed = self::moved($after, $character->id, ZoneKind::Deck, false);
        $served = self::assertSaid(
            $before,
            $placed,
            [['move', 'character', 'deck']],
            'effect.to_deck',
            ['X goes to the deck', 'X va dans le deck'],
        );
        self::assertSame(['bottom', true], [$served[0]['position'], $served[0]['faceDown']]);

        $hidden = self::moved($after, $hand->id, ZoneKind::Deck, true);
        $served = self::assertSaid(
            $before,
            $hidden,
            [['move', 'hand', 'deck']],
            'effect.to_deck_count',
            ['Player 1 place 1 card in the deck', 'Player 1 place 1 carte dans le deck'],
        );
        self::assertSame('top', $served[0]['position']);
        $theirs = self::last($before, $hidden, 1);
        self::assertSame([true, 'top'], [$theirs['hidden'], $theirs['position']], 'the other seat');

        $rested = self::moved($after, $hand->id, ZoneKind::Character, false, Orientation::Rested);
        $served = self::assertSaid(
            $before,
            $rested,
            [['move', 'hand', 'character']],
            'effect.play',
            ['Player 1 play X by an effect', 'Player 1 joue X par un effet'],
        );
        self::assertTrue($served[0]['rested']);
        self::assertArrayHasKey('revealed', self::last($before, $rested, 1), 'the other seat: where it was');

        $burnt = self::moved($after, $life->id, ZoneKind::Trash, true);
        self::assertSaid(
            $before,
            $burnt,
            [['move', 'life', 'trash']],
            'effect.trash',
            ['X is trashed', 'X est défaussé'],
        );

        $flipped = self::withZone($after, 0, ZoneKind::Life, [$life->withFaceUp(!$life->faceUp),
            ...array_slice($after->seat(0)->zone(ZoneKind::Life)->cards, 1)]);
        $moves = StepMoves::of($before, $flipped, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial);
        self::assertContains(
            ['kind' => 'flip', 'card' => $life->id, 'faceUp' => !$life->faceUp],
            $moves->served(new StepNames(1)),
        );

        $revealed = StateResolution::replaced($after, $after->resolution->revealing([$top->id]));
        $moves = StepMoves::of($before, $revealed, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial);
        $reveal = ['kind' => 'reveal', 'seat' => 0, 'from' => ['seat' => 0, 'zone' => 'deck'],
            'cards' => [['card' => $top->id, 'number' => $top->cardNumber]]];
        self::assertContains($reveal, $moves->served(new StepNames(1)), 'its number, to the other seat too');
        $line = EffectCardsSurvey::line($before, $revealed, $moves, 'effect.reveal');
        self::assertSame(['Player 1 reveal X', 'Player 1 révèle X'], EffectCardsSurvey::texts(EffectCardsSurvey::first($line)));
    }

    /**
     * One-piece E5/4.20.1 — the card a search reveals is shown to both seats for ITS rank only: on the first real rank
     * of the Draft that adds one (`black_teach / koala` #1, `OP17-089`), the other seat is served its number by the
     * `reveal`; at the next rank, neither the step, nor the lines of that rank, nor the state served to the other seat
     * name it — and the state never did. The masking of a hand is a boundary of the game (3.4.2): this is its guard.
     */
    public function test_the_card_a_search_reveals_is_private_again_at_the_next_rank(): void
    {
        [$rank, $next] = self::nextRanks();
        [$before, $after, $moves] = $rank;
        $reveal = self::revealOf($moves->served(new StepNames(null)));
        self::assertNotNull($reveal, 'the rank reveals');
        $owner = $reveal['seat'];
        $other = 1 - $owner;
        [$id, $number] = [$reveal['cards'][0]['card'], $reveal['cards'][0]['number']];
        self::assertSame(ZoneKind::Hand->value, self::zoneOf($after, $id));

        $theirs = self::revealOf($moves->served(new StepNames($other)));
        self::assertNotNull($theirs);
        self::assertSame($number, $theirs['cards'][0]['number'], 'the other seat is served its number in its rank');
        self::assertNotSame($id, $theirs['cards'][0]['card'], 'by its place in the hand, never its identity');
        self::assertStringNotContainsString($id, (string) json_encode(OnePieceSeatMask::of($after, $other)));
        $hand = OnePieceSeatMask::of($after, $other)['seats'][$owner]['zones']['hand'];
        self::assertSame([], array_filter($hand, static fn (array $card): bool => !isset($card['hidden'])));

        [$nextBefore, $nextAfter, $nextMoves, $fact] = $next;
        self::assertSame($after, $nextBefore);
        self::assertSame(ZoneKind::Hand->value, self::zoneOf($nextAfter, $id), 'still in the hand');
        $served = (string) json_encode($nextMoves->served(new StepNames($other)));
        self::assertStringNotContainsString($number, $served, 'the next step');
        self::assertStringNotContainsString($id, $served, 'the next step');
        foreach (RankLines::of(2, $nextBefore, $nextMoves, $fact, EffectCardsSurvey::NAMES, $nextAfter) as $line) {
            self::assertNotSame($number, $line->params['number'] ?? null, 'the lines of the next rank');
            self::assertStringNotContainsString($id, (string) json_encode($line->params));
        }
        $state = OnePieceSeatMask::of($nextAfter, $other);
        self::assertStringNotContainsString($id, (string) json_encode($state), 'the next state');
        $hand = $state['seats'][$owner]['zones']['hand'];
        self::assertSame([], array_filter($hand, static fn (array $card): bool => !isset($card['hidden'])));
    }

    /**
     * @return array{array{GameState, GameState, StepMoves}, array{GameState, GameState, StepMoves, StepFact|null}} the
     *     first rank of the Draft that reveals a card a search adds, and the rank after it
     */
    private static function nextRanks(): array
    {
        $texts = new ArtefactFiles();
        $power = self::power();
        $found = null;
        foreach (DraftRanks::all() as [, , $before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, $power, $texts);
            if (null !== $found) {
                return [$found, [$before, $after, $moves, $fact]];
            }
            $reveal = self::revealOf($moves->served(new StepNames(null)));
            if (null !== $reveal && 'deck' === $reveal['from']['zone'] && null === $fact
                && ZoneKind::Hand->value === self::zoneOf($after, $reveal['cards'][0]['card'])) {
                $found = [$before, $after, $moves];
            }
        }
        self::fail('No rank of the Draft reveals a card a search adds.');
    }

    /**
     * @param list<array<string, mixed>> $served
     *
     * @return array<string, mixed>|null
     */
    private static function revealOf(array $served): ?array
    {
        foreach ($served as $move) {
            if ('reveal' === $move['kind']) {
                return $move;
            }
        }

        return null;
    }

    private static function zoneOf(GameState $state, string $id): ?string
    {
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cardZones() as $kind) {
                if (in_array($id, $seat->zone($kind)->ids(), true)) {
                    return $kind->value;
                }
            }
        }

        return null;
    }

    /** « Search your deck … then shuffle »: the card to the hand, then `shuffle` — the draw counter moved by one. */
    public function test_a_search_then_a_shuffle_ends_on_the_shuffle(): void
    {
        [$before, $after] = self::base();
        $deck = $after->seat(0)->zone(ZoneKind::Deck)->cards;
        $searched = self::moved($after, $deck[2]->id, ZoneKind::Hand, true);
        $rest = $searched->seat(0)->zone(ZoneKind::Deck)->cards;
        $shuffled = self::withZone($searched, 0, ZoneKind::Deck, array_reverse($rest))->withDraws($after->draws + 1);
        $moves = StepMoves::of($before, $shuffled, null, self::power(), new ArtefactFiles());

        self::assertFalse($moves->partial);
        $served = array_values(array_filter($moves->served(new StepNames(null)), static fn (array $move): bool
            => 'effect' !== $move['kind']));
        self::assertSame(['move', 'shuffle'], array_column($served, 'kind'));
        self::assertSame(['seat' => 0, 'zone' => 'deck'], array_diff_key($served[1], ['kind' => true]));
        $undrawn = self::withZone($searched, 0, ZoneKind::Deck, array_reverse($rest));
        self::assertTrue(
            StepMoves::of($before, $undrawn, null, self::power(), new ArtefactFiles())->partial,
            'an order changed without a draw of the generator is no shuffle, nor a block set back',
        );
    }

    /** 5.2.6 — a Character trashed from the field is no K.O.; a rank whose verbs do not decide stays `partial`. */
    public function test_a_character_trashed_is_no_ko_and_an_undecided_one_stays_partial(): void
    {
        [$before, $after] = self::base();
        $character = $after->seat(0)->zone(ZoneKind::Character)->cards[0];
        $trashed = self::moved($after, $character->id, ZoneKind::Trash, true);
        $effect = $after->resolution->current?->effect;
        self::assertNotNull($effect);

        $moves = StepMoves::of($before, $trashed, null, self::power(), self::verbs(['trash']));
        self::assertFalse($moves->partial);
        $kinds = array_column($moves->served(new StepNames(null)), 'kind');
        self::assertNotContains('ko', $kinds);
        self::assertSame(
            ['X is trashed', 'X est défaussé'],
            EffectCardsSurvey::texts(EffectCardsSurvey::first(EffectCardsSurvey::line($before, $trashed, $moves, 'effect.trash'))),
        );

        self::assertContains('ko', array_column(StepMoves::of($before, $trashed, null, self::power(), self::verbs(
            ['ko'],
        ))->served(new StepNames(null)), 'kind'));
        self::assertTrue(StepMoves::of($before, $trashed, null, self::power(), self::verbs(['ko', 'trash']))->partial);
        self::assertTrue(StepMoves::of($before, $trashed, null, self::power())->partial, 'without the artefacts');

        $turned = self::withZone($trashed, 0, ZoneKind::Character, array_map(
            static fn (CardInstance $card): CardInstance => $card->withOrientation(Orientation::Rested),
            $trashed->seat(0)->zone(ZoneKind::Character)->cards,
        ));
        $other = $trashed->seat(0)->zone(ZoneKind::Character)->cards;
        if ([] !== $other && Orientation::Rested !== $other[0]->orientation) {
            self::assertTrue(
                StepMoves::of($before, $turned, null, self::power(), self::verbs(['trash']))->partial,
                'a card that stays and is rested is E5/4.21',
            );
        }
    }

    /**
     * @param list<array{string, string, string}> $routes the kind, from and to of each card move, effects aside
     * @param list<string>                         $texts  the line of the move, its card named `X`
     *
     * @return list<array<string, mixed>> the moves served without a seat, effects aside
     */
    private static function assertSaid(
        GameState $before,
        GameState $after,
        array $routes,
        string $key,
        array $texts,
    ): array {
        $moves = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial, $key);
        $served = array_values(array_filter($moves->served(new StepNames(null)), static fn (array $move): bool
            => 'effect' !== $move['kind']));
        self::assertSame($routes, array_map(static fn (array $move): array => [$move['kind'],
            $move['from']['zone'] ?? null, $move['to']['zone'] ?? null], $served), $key);
        self::assertSame($texts, EffectCardsSurvey::texts(EffectCardsSurvey::first(EffectCardsSurvey::line($before, $after, $moves, $key))), $key);

        return $served;
    }

    /** @return array<string, mixed> the last move `$viewer` is served */
    private static function last(GameState $before, GameState $after, int $viewer): array
    {
        $served = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles())->served(new StepNames(
            $viewer,
        ));

        return $served[count($served) - 1];
    }

    /**
     * A real imposed rank said by its effects alone, the effect still current after it, on a board of seat 0 with a
     * Character, a hand, a Life and a deck: the base of the arranged ranks — the first of the seventy games, played
     * until it comes.
     *
     * @return array{GameState, GameState}
     */
    private static function base(): array
    {
        [$power, $texts] = [self::power(), new ArtefactFiles()];
        foreach (DraftRanks::all() as [, , $before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, $power, $texts);
            if (!EffectCardsSurvey::said(StepMoves::of($before, $after, $fact, $power), $moves)) {
                continue;
            }
            $seat = $after->seat(0);
            $kinds = array_unique(array_column($moves->served(new StepNames(null)), 'kind'));
            if (['effect'] === array_values($kinds) && null === $after->battle && null !== $after->resolution->current
                && [] !== $seat->zone(ZoneKind::Character)->cards && [] !== $seat->zone(ZoneKind::Hand)->cards
                && [] !== $seat->zone(ZoneKind::Life)->cards && 3 < count($seat->zone(ZoneKind::Deck)->cards)
                && [] === $seat->donsGivenTo($seat->zone(ZoneKind::Character)->cards[0]->id)) {
                return [$before, $after];
            }
        }
        self::fail('No base rank.');
    }

    /** `$state` with the card `$id` of seat 0 moved to `$zone`, on top or at the bottom, as the engine places it. */
    private static function moved(
        GameState $state,
        string $id,
        ZoneKind $zone,
        bool $top,
        ?Orientation $orientation = null,
    ): GameState {
        $seat = $state->seat(0);
        $card = null;
        foreach (ZoneKind::cardZones() as $kind) {
            $cards = $seat->zone($kind)->cards;
            foreach ($cards as $index => $one) {
                if ($id === $one->id) {
                    $card = $one;
                    unset($cards[$index]);
                    $state = self::withZone($state, 0, $kind, array_values($cards));
                }
            }
        }
        self::assertNotNull($card);
        $field = in_array($zone, [ZoneKind::Character, ZoneKind::Stage], true);
        $placed = new CardInstance(
            $id,
            $card->cardNumber,
            $field ? $orientation ?? Orientation::Active : null,
            false,
            $state->turn,
        );
        $cards = $state->seat(0)->zone($zone)->cards;

        return self::withZone($state, 0, $zone, $top ? [$placed, ...$cards] : [...$cards, $placed]);
    }

    /** @param list<CardInstance> $cards */
    private static function withZone(GameState $state, int $seat, ZoneKind $zone, array $cards): GameState
    {
        return $state->withSeat($state->seat($seat)->withZone(new CardZone($zone, $cards)));
    }

    /** @param list<string> $verbs the verbs the effect current in the base rank carries */
    private static function verbs(array $verbs): CompiledTexts
    {
        return new class ($verbs) implements CompiledTexts {
            /** @param list<string> $verbs */
            public function __construct(private readonly array $verbs)
            {
            }

            public function windows(string $number): array
            {
                return [];
            }

            public function effects(string $number): array
            {
                $effects = [];
                foreach (['t0', 't1', 't2'] as $id) {
                    $instructions = array_map(static fn (string $verb, int $index): array => [
                        'id' => $id . '.i' . $index, 'verb' => $verb,
                    ], $this->verbs, array_keys($this->verbs));
                    $effects[] = new CompiledEffect($number, CompiledEffect::TEXT, new Node([
                        'id' => $id, 'instructions' => $instructions,
                    ]));
                }

                return $effects;
            }
        };
    }

    /** The engine's reader of a power, built afresh. */
    private static function power(): CurrentPower
    {
        return Readers::of(new TrackedCorpus(), new ArtefactFiles())->power;
    }
}
