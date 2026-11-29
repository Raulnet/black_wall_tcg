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
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSeatMask;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\EffectVerbs;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.20 — the cards an effect moves (`EffectCards`, `EffectCardLines`), on the RANKS of the seventy games
 * of `make onepiece-draft-measure` as a session writes them (`DraftRanks`), the engine's artefacts read:
 *
 * - every imposed rank of an effect that changes nothing but card places (and the resolution) is said in full, each
 *   card by its reason, and no rank said in full before is `partial` now;
 * - each move is served as each reader may see it, each line written in English and in French;
 * - the verbs no game plays — reveal, flip, shuffle, a return to the hand or the deck, a trash from the field, a card
 *   placed rested — on the state of a real rank changed as the engine writes them (`arranged()`).
 */
final class EffectCardsTest extends TestCase
{
    private const array NAMES = ['Player 1', 'Player 2'];
    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    /** @var array{said: list<list<mixed>>, ranks: int, before: int, after: int, regressed: int}|null */
    private static ?array $census = null;

    private static ?CurrentPower $power = null;

    /** The census holds states of seventy games: released once the class is done, the suite runs in one process. */
    public static function tearDownAfterClass(): void
    {
        self::$census = null;
    }

    public function test_the_cards_an_effect_moves_are_said_in_full_on_the_seventy_games(): void
    {
        $census = self::census();
        self::assertSame(0, $census['regressed'], 'a rank said in full before stays so');
        self::assertLessThan($census['before'], $census['after']);
        $routes = [];
        foreach ($census['said'] as [$at, , , $fact, $moves]) {
            self::assertNull($fact, $at);
            $kinds = array_column($moves->served(new StepNames(null)), 'kind');
            foreach ($moves->served(new StepNames(null)) as $index => $move) {
                if ('move' === $move['kind']) {
                    $route = $move['from']['zone'] . '>' . $move['to']['zone'] . '@' . ($move['position'] ?? '');
                    $routes[$route] = true;
                    if ('character' === $move['from']['zone'] && 'trash' === $move['to']['zone']) {
                        self::assertContains('ko', array_slice($kinds, 0, $index), $at . ': ko before its move');
                    }
                }
            }
        }
        ksort($routes);
        self::assertSame(['character>trash@', 'deck>deck@bottom', 'deck>hand@', 'deck>life@top', 'deck>trash@',
            'hand>character@', 'hand>trash@', 'life>hand@', 'trash>character@'], array_keys($routes));
    }

    public function test_the_don_of_a_character_knocked_out_by_an_effect_rest_between_its_ko_and_its_move(): void
    {
        foreach (self::census()['said'] as [$at, , , , $moves]) {
            $served = $moves->served(new StepNames(null));
            $kinds = array_values(array_filter(array_column($served, 'kind'), static fn (string $kind): bool => 'effect'
                !== $kind));
            if (['ko', 'don', 'move'] !== $kinds) {
                continue;
            }
            $don = array_values(array_filter($served, static fn (array $move): bool => 'don' === $move['kind']))[0];
            self::assertSame(['given', 'rested'], [$don['from'], $don['to']], $at);

            return;
        }
        self::fail('No Character K.O.\'d by an effect with DON!!.');
    }

    public function test_each_move_is_served_as_each_reader_may_see_it(): void
    {
        $checked = [];
        foreach (self::census()['said'] as [$at, , , , $moves]) {
            foreach ([0, 1] as $viewer) {
                $served = $moves->served(new StepNames($viewer));
                self::assertSame($served, $moves->served(new StepNames($viewer)), $at . ': pure');
                foreach ($served as $move) {
                    if ('move' !== $move['kind']) {
                        continue;
                    }
                    $route = $move['from']['zone'] . '>' . $move['to']['zone'];
                    $secret = in_array($move['to']['zone'], ['hand', 'deck', 'life'], true);
                    if ($viewer === $move['to']['seat'] && $secret && 'hand' !== $move['to']['zone']) {
                        continue; // a card placed face down: whether its owner sees it is OnePieceHiddenCards'
                    }
                    $hidden = $viewer !== $move['to']['seat'] && $secret;
                    self::assertSame($hidden, true === ($move['hidden'] ?? false), $at . ' ' . $route);
                    if ($hidden) {
                        self::assertMatchesRegularExpression('/^s\d-(hand|deck|life)-\d\d$/', $move['card'], $at);
                    }
                    if ('deck>trash' === $route && $viewer !== $move['to']['seat']) {
                        self::assertMatchesRegularExpression('/^s\d-deck-\d\d$/', (string) $move['revealed'], $at);
                    }
                    $checked[$route . ($hidden ? ' hidden' : '')] = true;
                }
            }
        }
        self::assertArrayHasKey('deck>hand hidden', $checked);
        self::assertArrayHasKey('deck>trash', $checked);
    }

    public function test_each_line_is_written_in_both_languages_and_names_no_hidden_card(): void
    {
        $keys = [];
        foreach (self::census()['said'] as [$at, $before, $after, , $moves]) {
            foreach (RankLines::of(1, $before, $moves, null, self::NAMES, $after) as $line) {
                if (!str_starts_with($line->key, 'effect.') || isset($keys[$line->key])) {
                    continue;
                }
                $keys[$line->key] = self::texts(self::first($line));
                if (isset($line->params['number'])) {
                    self::assertNotSame('effect.draw', $line->key, $at);
                }
            }
        }
        ksort($keys);
        self::assertSame([
            'effect.discard' => ['Player 1 trash 1 card from hand', 'Player 1 défausse 1 carte de sa main'],
            'effect.draw' => ['Player 1 draw 1 card', 'Player 1 pioche 1 carte'],
            'effect.ko' => ['X is K.O.\'d', 'X est mis K.O.'],
            'effect.life_add' => ['Player 1 add 1 card to Life', 'Player 1 ajoute 1 carte à sa Vie'],
            'effect.life_take' => ['Player 1 take 1 Life card', 'Player 1 prend 1 carte de Vie'],
            'effect.mill' => ['Player 1 trash 1 card from the deck', 'Player 1 défausse 1 carte du deck'],
            'effect.play' => ['Player 1 play X by an effect', 'Player 1 joue X par un effet'],
            'effect.resolve' => ['X: W', 'X : W'],
            'effect.reveal' => ['Player 1 reveal X', 'Player 1 révèle X'],
            'effect.search' => ['Player 1 add 1 card from the deck to hand',
                'Player 1 ajoute 1 carte du deck à sa main'],
            'effect.to_deck_count' => ['Player 1 place 1 card in the deck', 'Player 1 place 1 carte dans le deck'],
        ], $keys);
    }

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
        $line = self::line($before, $revealed, $moves, 'effect.reveal');
        self::assertSame(['Player 1 reveal X', 'Player 1 révèle X'], self::texts(self::first($line)));
    }

    /**
     * One-piece E5/4.20.1 — « reveal up to 1 … and add it to your hand » (`OP17-089`, `OP09-095`): on every real rank
     * that adds such a card, its `reveal` stands before its move, its number served to both seats, and each reader
     * names it as the move that follows does — by identity, or by its place in the hand for the other seat.
     */
    public function test_a_card_a_search_reveals_is_shown_to_both_seats_before_its_move(): void
    {
        $ranks = 0;
        foreach (self::census()['said'] as [$at, $before, $after, , $moves]) {
            $whole = $moves->served(new StepNames(null));
            $reveals = array_values(array_filter($whole, static fn (array $move): bool => 'reveal' === $move['kind']
                && 'deck' === $move['from']['zone']));
            if ([] === $reveals) {
                continue;
            }
            ++$ranks;
            $owner = $reveals[0]['seat'];
            foreach ([null, 0, 1] as $viewer) {
                $served = $moves->served(new StepNames($viewer));
                $index = (int) array_search('reveal', array_column($served, 'kind'), true);
                $reveal = $served[$index];
                self::assertSame(['seat' => $owner, 'zone' => 'deck'], $reveal['from'], $at);
                self::assertSame(array_column($reveals[0]['cards'], 'number'), array_column($reveal['cards'], 'number'));
                foreach ($reveal['cards'] as $card) {
                    $move = self::following($served, $index, $card['card']);
                    self::assertSame(['deck', 'hand'], [$move['from']['zone'], $move['to']['zone']], $at);
                    $other = null !== $viewer && $viewer !== $owner;
                    self::assertSame($other, true === ($move['hidden'] ?? false), $at);
                    if ($other) {
                        self::assertMatchesRegularExpression('/^s\d-hand-\d\d$/', $card['card'], $at);
                    }
                }
            }
            $line = self::line($before, $after, $moves, 'effect.reveal');
            self::assertSame($reveals[0]['cards'][0]['number'], $line->params['number'], $at);
            self::assertSame(['Player 1 reveal X', 'Player 1 révèle X'], self::texts(self::first($line)));
            self::line($before, $after, $moves, 'effect.search');
        }
        self::assertGreaterThan(0, $ranks);
        if ('1' === getenv('ONEPIECE_CARDS_MEASURE')) {
            file_put_contents(dirname(__DIR__, 6) . '/var/onepiece/search-reveal-measure.json', json_encode([
                'ranks' => $ranks,
            ]) . "\n");
        }
    }

    /**
     * « Up to 1 » with no card chosen reveals nothing; a card the effect adds from the deck that no `reveal` designated
     * (« look at 5 … add up to 1 card to your hand », a draw) is served as before, hidden from the other seat.
     */
    public function test_no_card_chosen_and_a_search_without_reveal_serve_no_reveal(): void
    {
        $texts = new ArtefactFiles();
        [$none, $unrevealed] = [0, 0];
        foreach (self::census()['said'] as [$at, $before, $after, , $moves]) {
            $kinds = array_column($moves->served(new StepNames(null)), 'kind');
            $verbs = self::instructionVerbs($texts, $before);
            foreach ($before->resolution->current->designated ?? [] as $node => $ids) {
                $reveal = 'reveal' === ($verbs[substr($node, 0, (int) strrpos($node, '.'))] ?? null);
                if ($reveal && [] === $ids && !in_array('move', $kinds, true)) {
                    self::assertNotContains('reveal', $kinds, $at);
                    ++$none;
                }
            }
            foreach ($moves->moves as $move) {
                $revealing = EffectVerbs::of($texts, $before, $after)->revealing((string) $move->card);
                if ('search' !== $move->verb || $revealing) {
                    continue;
                }
                self::assertNotContains('reveal', $kinds, $at);
                $theirs = $move->toArray(new StepNames(1 - (int) $move->fields['to']['seat']));
                self::assertTrue($theirs['hidden'], $at);
                ++$unrevealed;
            }
        }
        self::assertGreaterThan(0, $none);
        self::assertGreaterThan(0, $unrevealed);
        if ('1' === getenv('ONEPIECE_CARDS_MEASURE')) {
            file_put_contents(dirname(__DIR__, 6) . '/var/onepiece/search-unrevealed-measure.json', json_encode([
                'nothingChosen' => $none, 'searchedWithoutReveal' => $unrevealed,
            ]) . "\n");
        }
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
        foreach (RankLines::of(2, $nextBefore, $nextMoves, $fact, self::NAMES, $nextAfter) as $line) {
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
            self::texts(self::first(self::line($before, $trashed, $moves, 'effect.trash'))),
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

    /** The measure of the fiche, written only when asked (`ONEPIECE_CARDS_MEASURE=1`): the ranks still `partial`. */
    public function test_the_seventy_games_are_measured(): void
    {
        $census = self::census();
        if ('1' === getenv('ONEPIECE_CARDS_MEASURE')) {
            $path = dirname(__DIR__, 6) . '/var/onepiece/effect-cards-measure.json';
            $measure = ['ranks' => $census['ranks'], 'partialBefore' => $census['before'],
                'partialAfter' => $census['after'], 'said' => count($census['said'])];
            file_put_contents($path, json_encode($measure) . "\n");
        }
        self::assertGreaterThan(0, $census['ranks']);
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
        self::assertSame($texts, self::texts(self::first(self::line($before, $after, $moves, $key))), $key);

        return $served;
    }

    /**
     * @param list<array<string, mixed>> $served
     *
     * @return array<string, mixed> the first move of `$card` after `$index`
     */
    private static function following(array $served, int $index, string $card): array
    {
        foreach (array_slice($served, $index + 1) as $move) {
            if ('move' === $move['kind'] && $card === $move['card']) {
                return $move;
            }
        }
        self::fail('No move of ' . $card . ' after its reveal.');
    }

    /** @return array<string, string> the instructions of the effect current in `$state`, by id, and their verb */
    private static function instructionVerbs(CompiledTexts $texts, GameState $state): array
    {
        $current = $state->resolution->current;
        $verbs = [];
        foreach (null === $current ? [] : $texts->effects($current->effect->number) as $effect) {
            $walk = static function (array $data) use (&$walk, &$verbs): void {
                if (is_string($data['id'] ?? null) && is_string($data['verb'] ?? null)) {
                    $verbs[$data['id']] = $data['verb'];
                }
                foreach ($data as $value) {
                    if (is_array($value)) {
                        $walk($value);
                    }
                }
            };
            $walk($effect->node->data);
        }

        return $verbs;
    }

    /** @return array<string, mixed> the last move `$viewer` is served */
    private static function last(GameState $before, GameState $after, int $viewer): array
    {
        $served = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles())->served(new StepNames(
            $viewer,
        ));

        return $served[count($served) - 1];
    }

    private static function line(GameState $before, GameState $after, StepMoves $moves, string $key): JournalEntry
    {
        foreach (RankLines::of(1, $before, $moves, null, self::NAMES, $after) as $line) {
            if ($key === $line->key) {
                return $line;
            }
        }
        self::fail('No line ' . $key);
    }

    /**
     * A real imposed rank said by its effects alone, the effect still current after it, on a board of seat 0 with a
     * Character, a hand, a Life and a deck: the base of the arranged ranks.
     *
     * @return array{GameState, GameState}
     */
    private static function base(): array
    {
        foreach (self::census()['said'] as [, $before, $after, , $moves]) {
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

    /**
     * @return array{said: list<list<mixed>>, ranks: int, before: int, after: int, regressed: int} every rank the
     *     artefacts say in full and the difference left `partial`: where, before, after, fact, moves; the counts
     */
    private static function census(): array
    {
        if (null !== self::$census) {
            return self::$census;
        }
        $texts = new ArtefactFiles();
        [$said, $ranks, $was, $is, $regressed, $at, $index] = [[], 0, 0, 0, 0, null, 0];
        foreach (DraftRanks::all() as [$pair, $seed, $before, $after, $fact]) {
            $game = $pair . ' #' . $seed;
            [$index, $at] = [$game === $at ? $index + 1 : 1, $game];
            $old = StepMoves::of($before, $after, $fact, self::power());
            $new = StepMoves::of($before, $after, $fact, self::power(), $texts);
            [$ranks, $was, $is] = [$ranks + 1, $was + ($old->partial ? 1 : 0), $is + ($new->partial ? 1 : 0)];
            $regressed += !$old->partial && $new->partial ? 1 : 0;
            if ($old->partial && !$new->partial && !self::poses($new)) {
                $said[] = [sprintf('%s, rank %d', $game, $index), $before, $after, $fact, $new];
            }
        }

        return self::$census = ['said' => $said, 'ranks' => $ranks, 'before' => $was, 'after' => $is,
            'regressed' => $regressed];
    }

    /**
     * Whether the rank also says what an effect poses (E5/4.21) or the DON!! it moves (E5/4.22): `EffectValuesTest`'s,
     * kept out of this census — the seventy games held twice would weigh on the memory of the suite.
     */
    private static function poses(StepMoves $moves): bool
    {
        foreach ($moves->moves as $move) {
            $mark = StepMoveKind::Mark === $move->kind && 'once_per_turn' !== $move->fields['modifies'];
            $dons = ['don_add', 'don_return', 'don_give', 'don_ready', 'don_rest'];
            if ($mark || in_array($move->verb, ['rest', 'ready', 'power', 'cost', 'count', ...$dons], true)) {
                return true;
            }
        }

        return false;
    }

    /** The line, its subject the first seat's, its card `X`, its window `W`: what the expected texts write. */
    private static function first(JournalEntry $line): JournalEntry
    {
        return new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, [
            ...$line->params,
            ...isset($line->params['subject']) ? ['subject' => self::NAMES[0]] : [],
            ...isset($line->params['number']) ? ['cardname' => 'X'] : [],
            ...isset($line->params['window']) ? ['window' => 'W'] : [],
            ...isset($line->params['count']) ? ['count' => 1] : [],
        ]);
    }

    /** @return list<string> the line in English then in French */
    private static function texts(JournalEntry $line): array
    {
        return array_map(static function (string $locale) use ($line): string {
            $translator = new Translator($locale);
            $translator->addLoader('yaml', new YamlFileLoader());
            foreach (['en', 'fr'] as $one) {
                $translator->addResource('yaml', sprintf(self::POOL, $one), $one, JournalText::DOMAIN . '+intl-icu');
            }

            return (string) (new JournalText($translator))->text($line);
        }, ['en', 'fr']);
    }

    private static function power(): CurrentPower
    {
        return self::$power ??= Readers::of(new TrackedCorpus(), new ArtefactFiles())->power;
    }
}
