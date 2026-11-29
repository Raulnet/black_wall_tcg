<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\CountedValues;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffects;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.21 — the values and the states an effect poses (`EffectValues`, `OncePerTurnMarks`, `EffectValueLines`)
 * and every duration that falls (`expire`), on the RANKS of the seventy games of `make onepiece-draft-measure` as a
 * session writes them (`DraftRanks`), the engine's artefacts read:
 *
 * - each kind and each `modifies` the games play, on its first real rank: the move, its duration, its line in English
 *   and in French, the same to every reader, pure;
 * - what no game plays — a base set, a Count, `can`, a cost in a hand, a duration that falls at the Refresh — on the
 *   state of a real rank changed as the engine writes it;
 * - the `[Once Per Turn]` used, served in every rank, and its `expire` at the end of the turn;
 * - the DON!! an effect moves (one-piece E5/4.22, `EffectDons`, `EffectDonLines`): each route the games play on its
 *   first real rank, its line in both languages, the same to every reader; the routes no game plays — returned, rested,
 *   the opponent's — on the DON!! of a real rank arranged as the engine writes them. Kept in THIS census: a class of its
 *   own replaying the seventy games would carry the suite past its memory.
 */
final class EffectValuesTest extends TestCase
{
    /** The keys of the lines this fiche writes. */
    public const array KEYS = ['effect.rest', 'effect.ready', 'effect.power', 'effect.power_set', 'effect.cost',
        'effect.cost_set', 'effect.keyword', 'effect.cannot', 'effect.negate', 'effect.negate_player'];

    private const array NAMES = ['Player 1', 'Player 2'];
    private const array POSED = ['rest', 'ready', 'power', 'cost', 'mark'];
    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    /**
     * @var array{ranks: int, partial: int, said: int, posed: list<list<mixed>>, dons: list<list<mixed>>,
     *     marks: list<list<mixed>>, ends: list<list<mixed>>, forms: array<string, int>}|null
     */
    private static ?array $census = null;

    private static ?CurrentPower $power = null;

    public static function tearDownAfterClass(): void
    {
        [self::$census, self::$power] = [null, null];
    }

    /** Each form the games play, on its first real rank, and its line in both languages. */
    public function test_each_form_the_games_play_is_said_on_a_real_rank_with_its_line(): void
    {
        $lines = [];
        foreach (self::census()['posed'] as [$at, $before, $after, $fact, $moves]) {
            self::assertFalse($moves->partial, $at);
            foreach (RankLines::of(1, $before, $moves, $fact, self::NAMES, $after) as $line) {
                if (in_array($line->key, self::KEYS, true) && !isset($lines[$line->key])) {
                    $lines[$line->key] = self::texts(self::first($line));
                }
            }
        }
        ksort($lines);
        self::assertSame([
            'effect.cannot' => ['X cannot attack', 'X ne peut pas attaquer'],
            'effect.cost' => ['X: -N cost', 'X : -N de coût'],
            'effect.keyword' => ['X gains [Rush]', 'X gagne [Initiative]'],
            'effect.negate' => ['X: effects negated', 'X : effets annulés'],
            'effect.negate_player' => ['Player 1: [On Play] effects negated', 'Player 1 : effets [Jouée] annulés'],
            'effect.power' => ['X: +N power', 'X : +N de puissance'],
            'effect.ready' => ['X is set active', 'X est redressé'],
            'effect.rest' => ['X is rested', 'X est épuisé'],
        ], $lines);
        $forms = array_keys(self::census()['forms']);
        sort($forms);
        self::assertSame([
            'cost', 'mark:cannot:attack/this_turn', 'mark:cannot:attack/until_end_of_opponents_next_end_phase',
            'mark:cannot:rest/until_end_of_opponents_next_end_phase', 'mark:deferred:at_end_of_turn/this_turn',
            'mark:keyword:double_attack/this_turn', 'mark:keyword:rush/this_turn', 'mark:negate:all/this_turn',
            'mark:negate:on_play/until_end_of_opponents_next_turn', 'power/this_battle', 'power/this_turn', 'ready',
            'rest',
        ], $forms);
    }

    /** The moves as each reader may see them: the same for the three, pure, a player's mark with `cards: []`. */
    public function test_each_move_is_served_to_every_reader_and_a_reading_is_pure(): void
    {
        foreach (self::census()['posed'] as [$at, , , , $moves]) {
            $served = array_map(static fn (?int $viewer): array => self::posed($moves, $viewer), [null, 0, 1]);
            self::assertSame($served[0], self::posed($moves, null), $at . ': pure');
            self::assertSame($served[0], $served[1], $at);
            self::assertSame($served[0], $served[2], $at);
            foreach ($served[0] as $move) {
                if ('mark' === $move['kind'] && isset($move['player'])) {
                    self::assertSame([], $move['cards'], $at);
                }
                if (in_array($move['kind'], ['power', 'cost'], true)) {
                    self::assertArrayHasKey('until', $move, $at);
                }
            }
        }
    }

    /** Each value the games pose falls by an `expire` that names it, a player's and an `[Once Per Turn]` too. */
    public function test_a_power_posed_falls_by_its_expire_where_its_duration_ends(): void
    {
        $found = [];
        foreach (self::census()['ends'] as [$at, $move]) {
            $found[$move['modifies'] . (isset($move['player']) ? '/player' : '')] ??= $at;
        }
        ksort($found);
        self::assertSame(['base_power', 'cannot', 'cost', 'deferred/player', 'keyword', 'negate', 'negate/player',
            'once_per_turn', 'power'], array_keys($found));
    }

    /** What no game plays: a base set, a Count of power, `can`, a cost in a hand — on a real rank arranged. */
    public function test_the_forms_no_game_plays_on_a_real_rank_arranged(): void
    {
        [$before, $after, $card, $seat] = self::base();
        $set = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::BasePower,
            $card,
            't9',
            0,
        ), [$card], EffectDuration::ThisTurn));
        [$move] = self::said($before, $set, 'power');
        $expected = ['kind' => 'power', 'seat' => $seat, 'card' => $card, 'set' => 0, 'until' => 'this_turn'];
        self::assertSame($expected, $move);
        $line = self::line($before, $set, 'effect.power_set');
        self::assertSame(['X: power becomes 0', 'X : la puissance devient 0'], $line);

        $cost = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::BaseCost,
            $card,
            't9',
            5,
        ), [$card], EffectDuration::ThisTurn));
        self::assertSame(['X: cost becomes 5', 'X : le coût devient 5'], self::line($before, $cost, 'effect.cost_set'));

        $can = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::Can,
            $card,
            't9',
            keyword: 'attack',
        ), [$card], EffectDuration::ThisTurn));
        [$mark] = self::said($before, $can, 'mark');
        self::assertSame(['kind' => 'mark', 'seat' => $seat, 'cards' => [['card' => $card]], 'modifies' => 'can',
            'name' => 'attack', 'until' => 'this_turn'], $mark);

        $counted = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::Power,
            $card,
            't9',
            count: 't9.i0.count',
        ), [$card], EffectDuration::ThisTurn));
        $counts = new class () implements CountedValues {
            public function of(GameState $state, Modification $modification): int
            {
                return 3000;
            }
        };
        $moves = StepMoves::of($before, $counted, null, new CurrentPower(self::corpus(), counts: $counts), null);
        self::assertTrue($moves->partial, 'without the artefacts, the rank of an effect is partial (E5/4.20)');
        $moves = StepMoves::of(
            $before,
            $counted,
            null,
            new CurrentPower(self::corpus(), counts: $counts),
            new ArtefactFiles(),
        );
        $power = array_values(array_filter($moves->served(new StepNames(null)), static fn (array $move): bool
            => 'power' === $move['kind']));
        self::assertSame(3000, $power[count($power) - 1]['amount'], 'a Count of power, by its value now (1.3.6)');

        $hand = $after->seat($seat)->zone(ZoneKind::Hand)->ids()[0];
        $inHand = self::posing($before, $after, new ActiveEffect($seat, new Modification(
            ModifiedValue::Cost,
            $card,
            't9',
            -1,
        ), [$hand], EffectDuration::ThisTurn));
        $moves = StepMoves::of($before, $inHand, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial);
        $theirs = self::posed($moves, 1 - $seat);
        self::assertTrue($theirs[count($theirs) - 1]['hidden'] ?? false, 'a cost in a hand, by its place');
        self::assertMatchesRegularExpression('/-hand-\d\d$/', (string) $theirs[count($theirs) - 1]['card']);
        $keys = array_map(static fn (JournalEntry $line): string => $line->key, RankLines::of(
            1,
            $before,
            $moves,
            null,
            self::NAMES,
            $inHand,
        ));
        self::assertNotContains('effect.cost', $keys, 'a card hidden to a seat is named in no line');
    }

    /** 6.2.1 and 6.2.4: the durations that fall at the Refresh, on a real start of a turn arranged. */
    public function test_the_durations_of_the_refresh_phase_serve_their_expire_in_the_order_of_the_rule(): void
    {
        [$before, $after] = self::turn();
        $active = (int) $after->activeSeat;
        $leader = sprintf('s%d-c00', $active);
        $until = new ActiveEffect(
            $active,
            new Modification(ModifiedValue::Power, $leader, 't9', 1000),
            [$leader],
            EffectDuration::UntilStartOfYourNextTurn,
        );
        $rest = new Modification(ModifiedValue::Cannot, $leader, 't8', keyword: 'rest');
        $refresh = new ActiveEffect(1 - $active, $rest, [$leader], EffectDuration::NextRefreshPhase);
        $was = StateEffects::replaced($before, new ActiveEffects([...$before->effects->effects, $until, $refresh]));
        $moves = StepMoves::of($was, $after, null, self::power(), new ArtefactFiles());

        self::assertFalse($moves->partial);
        $served = $moves->served(new StepNames(null));
        $kinds = array_column($served, 'kind');
        $expires = array_values(array_filter($served, static fn (array $move): bool => 'expire' === $move['kind']));
        self::assertSame([
            ['kind' => 'expire', 'seat' => $active, 'cards' => [$leader], 'modifies' => 'power'],
            ['kind' => 'expire', 'seat' => 1 - $active, 'cards' => [$leader], 'modifies' => 'cannot'],
        ], array_slice($expires, -2));
        $refreshAt = array_search('turn_start', $kinds, true);
        self::assertLessThan(array_search($expires[count($expires) - 2], $served, true), $refreshAt);
    }

    /** 10.2.13 — an `[Once Per Turn]` used, served beside its effect in every rank, hidden with its card. */
    public function test_an_once_per_turn_used_is_marked_beside_its_effect_and_hidden_with_its_card(): void
    {
        $census = self::census();
        self::assertGreaterThan(500, count($census['marks']));
        $partial = 0;
        foreach ($census['marks'] as [$at, $partly, $served]) {
            $partial += $partly ? 1 : 0;
            foreach ($served as $index => $move) {
                if ('mark' !== $move['kind']) {
                    continue;
                }
                self::assertSame(['once_per_turn', 'this_turn'], [$move['modifies'], $move['until']], $at);
                $effect = $served[$index - 1] ?? null;
                if ('effect' === ($effect['kind'] ?? null) && $effect['card'] === $move['cards'][0]['card']) {
                    self::assertSame($effect['effect'], $move['name'], $at);
                }
            }
        }
        self::assertGreaterThan(0, $partial, 'served in partial ranks too');

        [$before, $after] = self::turn();
        $hand = $after->seat(1)->zone(ZoneKind::Hand)->ids()[0];
        $used = StateResolution::replaced($after, new EffectResolution(
            $after->resolution->queue,
            $after->resolution->current,
            $after->resolution->outcomes,
            $after->resolution->outside,
            [...$after->resolution->activated, ['card' => $hand, 'effect' => 't0']],
        ));
        $mark = static fn (?int $viewer): array => array_values(array_filter(
            StepMoves::of($before, $used, null, self::power(), new ArtefactFiles())->served(new StepNames($viewer)),
            static fn (array $move): bool => 'mark' === $move['kind'],
        ));
        self::assertCount(1, $mark(1));
        self::assertSame([], $mark(0), 'the other seat does not see the card');
    }

    /** E5/4.22 — each route of a DON!! the games play, on its first real rank, its line, the same to every reader. */
    public function test_each_route_of_a_don_the_games_play_is_said_on_a_real_rank_with_its_line(): void
    {
        [$routes, $lines] = [[], []];
        foreach (self::census()['dons'] as [$at, $before, $after, $fact, $moves]) {
            self::assertNull($fact, $at);
            $served = array_map(static fn (?int $viewer): array => self::dons($moves, $viewer), [null, 0, 1]);
            self::assertSame($served[0], self::dons($moves, null), $at . ': pure');
            self::assertSame($served[0], $served[1], $at);
            self::assertSame($served[0], $served[2], $at);
            $effect = $before->resolution->current?->effect->seat ?? $after->resolution->current?->effect->seat;
            foreach ($served[0] as $move) {
                self::assertSame($effect, $move['seat'], $at . ': the DON!! are the effect\'s seat\'s');
                $routes[$move['from'] . '>' . $move['to']] ??= $move;
            }
            foreach (RankLines::of(1, $before, $moves, $fact, self::NAMES, $after) as $line) {
                if (str_starts_with($line->key, 'effect.don_') && !isset($lines[$line->key])) {
                    $lines[$line->key] = self::texts(self::counted($line));
                }
            }
        }
        ksort($routes);
        ksort($lines);
        self::assertSame(['don_deck>active', 'don_deck>rested', 'rested>active', 'rested>given'], array_keys($routes));
        self::assertNull($routes['don_deck>active']['card']);
        self::assertMatchesRegularExpression('/^s[01]-c\d\d$/', (string) $routes['rested>given']['card']);
        self::assertSame([
            'effect.don_add' => ['Player 1 add N DON!!', 'Player 1 ajoute N DON!!'],
            'effect.don_give' => ['Player 1 give N rested DON!! to X', 'Player 1 donne N DON!! épuisée(s) à X'],
            'effect.don_ready' => ['Player 1 set N DON!! active', 'Player 1 redresse N DON!!'],
        ], $lines);
    }

    /** E5/4.22 — what no game plays, on the opponent's DON!! of a real rank arranged: returned, rested, given, readied. */
    public function test_the_routes_of_a_don_no_game_plays_on_a_real_rank_arranged(): void
    {
        [, $before, $after] = self::census()['dons'][0];
        $other = 1 - (int) ($before->resolution->current?->effect->seat ?? $after->resolution->current?->effect->seat);
        $leader = sprintf('s%d-c00', $other);
        $was = self::donning($before, $other, [DonState::Active, DonState::Rested, DonState::Given], $leader);
        $returned = self::donning($after, $other, [DonState::Deck, DonState::Deck, DonState::Deck], $leader);
        self::assertSame([
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'active', 'to' => 'don_deck', 'card' => null],
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'rested', 'to' => 'don_deck', 'card' => null],
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'given', 'to' => 'don_deck', 'card' => $leader],
        ], self::theirs($was, $returned, $other));
        $name = self::NAMES[$other];
        $return = [$name . ' return 1 DON!! to the DON!! deck', $name . ' renvoie 1 DON!! au deck DON!!'];
        self::assertSame($return, self::donLine($was, $returned, 'effect.don_return'));

        $was = self::donning($before, $other, [DonState::Active, DonState::Rested, DonState::Rested], $leader);
        $turned = self::donning($after, $other, [DonState::Rested, DonState::Given, DonState::Active], $leader);
        self::assertSame([
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'active', 'to' => 'rested', 'card' => null],
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'rested', 'to' => 'given', 'card' => $leader],
            ['kind' => 'don', 'seat' => $other, 'count' => 1, 'from' => 'rested', 'to' => 'active', 'card' => null],
        ], self::theirs($was, $turned, $other));
        $rest = [$name . ' rest 1 DON!!', $name . ' épuise 1 DON!!'];
        self::assertSame($rest, self::donLine($was, $turned, 'effect.don_rest'));

        $was = self::donning($before, $other, [DonState::Given], $leader);
        $moved = self::donning($after, $other, [DonState::Given], sprintf('s%d-c00', 1 - $other));
        $moves = StepMoves::of($was, $moved, null, self::power(), new ArtefactFiles());
        self::assertTrue($moves->partial, 'a DON!! that changes its holder is no route served');
    }

    /** The measure of the fiche, written only when asked (`ONEPIECE_VALUES_MEASURE=1`). */
    public function test_the_seventy_games_are_measured(): void
    {
        $census = self::census();
        if ('1' === getenv('ONEPIECE_VALUES_MEASURE')) {
            $path = dirname(__DIR__, 6) . '/var/onepiece/effect-values-measure.json';
            $measure = ['ranks' => $census['ranks'], 'partial' => $census['partial'], 'posed' => count($census['posed']),
                'dons' => count($census['dons']),
                'marks' => count($census['marks']), 'ends' => count($census['ends']), 'forms' => $census['forms']];
            file_put_contents($path, json_encode($measure) . "\n");
        }
        self::assertSame(19860, $census['ranks']);
    }

    /**
     * @return array{ranks: int, partial: int, said: int, posed: list<list<mixed>>, dons: list<list<mixed>>,
     *     marks: list<list<mixed>>, ends: list<list<mixed>>, forms: array<string, int>}
     */
    private static function census(): array
    {
        if (null !== self::$census) {
            return self::$census;
        }
        $texts = new ArtefactFiles();
        $census = ['ranks' => 0, 'partial' => 0, 'said' => 0, 'posed' => [], 'dons' => [], 'marks' => [], 'ends' => [],
            'forms' => []];
        [$at, $index] = [null, 0];
        foreach (DraftRanks::all() as [$pair, $seed, $before, $after, $fact]) {
            $game = $pair . ' #' . $seed;
            [$index, $at] = [$game === $at ? $index + 1 : 1, $game];
            $moves = StepMoves::of($before, $after, $fact, self::power(), $texts);
            ++$census['ranks'];
            $census['partial'] += $moves->partial ? 1 : 0;
            $where = sprintf('%s, rank %d', $game, $index);
            $posed = false;
            foreach ($moves->moves as $move) {
                $form = self::form($move->kind->value, $move->verb, $move->fields);
                if (null !== $form) {
                    $census['forms'][$form] = ($census['forms'][$form] ?? 0) + 1;
                    $posed = true;
                }
                if ('expire' === $move->kind->value && !$moves->partial) {
                    $census['ends'][] = [$where, $move->fields];
                }
            }
            $rank = [$where, $before, $after, $fact, $moves];
            if ($posed && !$moves->partial) {
                $census['posed'][] = $rank;
            }
            if (!$moves->partial && [] !== self::dons($moves, null)) {
                $census['dons'][] = $rank;
            }
            $fields = array_map(static fn (StepMove $move): array => $move->fields, $moves->moves);
            if (in_array('once_per_turn', array_column($fields, 'modifies'), true)) {
                $census['marks'][] = [$where, $moves->partial, $moves->served(new StepNames(null))];
            }
        }

        return self::$census = $census;
    }

    /**
     * The form of a move this fiche poses — `power/this_turn`, `mark:keyword:rush/this_turn`, `rest` —, null for any
     * other (a `rest` of an attack, the Counter's `power`, an `[Once Per Turn]`).
     *
     * @param array<string, mixed> $fields
     */
    private static function form(string $kind, ?string $verb, array $fields): ?string
    {
        $used = 'once_per_turn' === ($fields['modifies'] ?? null);
        if (null === $verb || !in_array($kind, self::POSED, true) || $used) {
            return null;
        }

        return match ($kind) {
            'mark' => 'mark:' . $fields['modifies'] . ':' . $fields['name'] . '/' . $fields['until'],
            'power' => 'power/' . $fields['until'],
            default => $kind,
        };
    }

    /** @return list<array<string, mixed>> the moves this fiche poses, as `$viewer` is served them */
    private static function posed(StepMoves $moves, ?int $viewer): array
    {
        return array_values(array_filter(
            $moves->served(new StepNames($viewer)),
            static fn (array $move): bool => in_array($move['kind'], self::POSED, true)
                && 'once_per_turn' !== ($move['modifies'] ?? null),
        ));
    }

    /**
     * A real imposed rank said in full where an effect is at work, its Leader on the field: the base of the arranged
     * ranks — the state before, after, the card, its seat.
     *
     * @return array{GameState, GameState, string, int}
     */
    private static function base(): array
    {
        foreach (self::census()['posed'] as [, $before, $after, $fact]) {
            $seat = (int) $after->activeSeat;
            if (null === $fact && null === $after->battle && [] !== $after->seat($seat)->zone(ZoneKind::Hand)->ids()) {
                return [$before, $after, sprintf('s%d-c00', $seat), $seat];
            }
        }
        self::fail('No base rank.');
    }

    /** `$after` with `$effect` posed at the end of its effects in progress. */
    private static function posing(GameState $before, GameState $after, ActiveEffect $effect): GameState
    {
        return StateEffects::replaced($after, $after->effects->with($effect));
    }

    /** @return list<array<string, mixed>> the moves of `$kind` the rank serves without a seat, the last one first */
    private static function said(GameState $before, GameState $after, string $kind): array
    {
        $moves = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial, $kind);
        $served = array_values(array_filter(
            $moves->served(new StepNames(null)),
            static fn (array $move): bool => $kind === $move['kind'],
        ));

        return array_reverse($served);
    }

    /** @return list<string> the line `$key` of the rank, its card `X`, English then French */
    private static function line(GameState $before, GameState $after, string $key): array
    {
        $moves = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles());
        foreach (RankLines::of(1, $before, $moves, null, self::NAMES, $after) as $line) {
            if ($key === $line->key) {
                return self::texts(self::first($line, false));
            }
        }
        self::fail('No line ' . $key);
    }

    /**
     * A real rank that ends a turn and starts the next, said in full, the next active seat's Leader on its field.
     *
     * @return array{GameState, GameState}
     */
    private static function turn(): array
    {
        foreach (DraftRanks::all() as [, , $before, $after, $fact]) {
            if (null === $fact && Phase::End === $before->phase && $after->turn === $before->turn + 1
                && Phase::Main === $after->phase && [] !== $after->seat(1)->zone(ZoneKind::Hand)->ids()
                && !StepMoves::of($before, $after, null, self::power(), new ArtefactFiles())->partial) {
                return [$before, $after];
            }
        }
        self::fail('No turn.');
    }

    /** The line, its subject the first seat's, its card `X`, an amount `N` unless kept. */
    private static function first(JournalEntry $line, bool $amount = true): JournalEntry
    {
        $value = (string) ($line->params['amount'] ?? '');

        return new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, [
            ...$line->params,
            ...isset($line->params['subject']) ? ['subject' => self::NAMES[0]] : [],
            ...isset($line->params['number']) ? ['cardname' => 'X'] : [],
            ...$amount && isset($line->params['amount']) ? ['amount' => $value[0] . 'N'] : [],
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

    /**
     * @return list<array<string, mixed>> the `don` moves of the DON!! an effect moves (E5/4.22), as `$viewer` is
     *     served them — not those of a card that leaves the field
     */
    private static function dons(StepMoves $moves, ?int $viewer): array
    {
        $served = $moves->served(new StepNames($viewer));
        $dons = [];
        foreach ($moves->moves as $index => $move) {
            if (StepMoveKind::Don === $move->kind && str_starts_with((string) $move->verb, 'don_')) {
                $dons[] = $served[$index];
            }
        }

        return $dons;
    }

    /**
     * `$state`, the first DON!! of `$seat` set to `$states` — a given one to `$holder` —, the others as they are.
     *
     * @param list<DonState> $states
     */
    private static function donning(GameState $state, int $seat, array $states, string $holder): GameState
    {
        $dons = $state->seat($seat)->dons;
        foreach ($states as $index => $one) {
            $id = $dons[$index]->id;
            $dons[$index] = DonState::Given === $one ? new DonCard($id, $one, $holder) : new DonCard($id, $one);
        }

        return $state->withSeat($state->seat($seat)->withDons(array_values($dons)));
    }

    /** @return list<array<string, mixed>> the `don` moves of `$seat` the arranged rank serves, said in full */
    private static function theirs(GameState $before, GameState $after, int $seat): array
    {
        $moves = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles());
        self::assertFalse($moves->partial);

        return array_values(array_filter(self::dons($moves, null), static fn (array $move): bool
            => $seat === $move['seat']));
    }

    /** @return list<string> the first line `$key` of the arranged rank, English then French */
    private static function donLine(GameState $before, GameState $after, string $key): array
    {
        $moves = StepMoves::of($before, $after, null, self::power(), new ArtefactFiles());
        foreach (RankLines::of(1, $before, $moves, null, self::NAMES, $after) as $line) {
            if ($key === $line->key) {
                return self::texts($line);
            }
        }
        self::fail('No line ' . $key);
    }

    /** The line, its subject the first seat's, its card `X`, its count `N`. */
    private static function counted(JournalEntry $line): JournalEntry
    {
        return new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, [
            ...$line->params,
            'subject' => self::NAMES[0],
            'count' => 'N',
            ...isset($line->params['number']) ? ['cardname' => 'X'] : [],
        ]);
    }

    private static function power(): CurrentPower
    {
        return self::$power ??= Readers::of(self::corpus(), new ArtefactFiles())->power;
    }

    private static function corpus(): TrackedCorpus
    {
        return SetupGames::corpus(); // the one corpus of the suite: a second copy weighs on its memory
    }
}
