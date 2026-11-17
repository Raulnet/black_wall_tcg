<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Play\CurrentCost;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Effect\EffectGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.1.1 — ADR 0253: a power or a cost printed « - » is ZERO, on the REAL cards of the lists that print one —
 * the corpus is not rewritten, its reading is zero. Kaido against Robin at turn 3, every answer accepted, every state
 * checked against the invariants and re-read to the same bytes (`PlayGames::answer()`).
 *
 * - `EB05-057` Nojiko, `OP09-106` Nico Olvia, `OP09-089` Stronger — Characters printed power « - »;
 * - `OP06-115` « [Counter] You may trash 1 card from your hand: Up to 1 of your Leader or Character cards gains +3000
 *   power during this battle. » — an Event printed cost « - »; `EB05-016` Nico Robin, Counter 1000;
 * - `OP15-078` « [Main] DON!! −2: Draw 1 card. Then, rest up to 1 of your opponent's Characters with 5000 power or
 *   less. [Counter] … » — an Event printed cost « - », whose `[Main]` the engine skips (8.3.1.6, a question).
 *
 * The numbers live here, never under `Game/` (`NothingPerCardTest`).
 */
final class DashReadAsZeroTest extends TestCase
{
    private const string NOJIKO = 'EB05-057';
    private const string OLVIA = 'OP09-106';
    private const string STRONGER = 'OP09-089';
    private const string DISAPPEAR = 'OP06-115';
    private const string MAMARAGAN = 'OP15-078';
    private const string ROBIN_1000 = 'EB05-016';

    /** 2.6, 7.1.4.1: a Character printed « - » attacks at 0, at 1000 with a DON!! given (6.5.5.2), and loses. */
    public function test_a_character_printed_dash_attacks_at_zero_and_at_1000_with_a_don(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game, $nojiko] = self::put($game, $attacker, self::NOJIKO);
        self::assertNull(SetupGames::corpus()->card(self::NOJIKO)->power, 'the corpus still prints « - »');
        self::assertSame(0, self::power($game->state, $attacker, $nojiko));
        self::assertContains('declare_attack:' . $nojiko, PlayGames::ids($game));

        $given = PlayGames::answer($game, 'give_don:' . $nojiko . '=1');
        self::assertSame(1000, self::power($given->state, $attacker, $nojiko));
        $life = BattleGames::lifeOf($given->state, $defender);

        $done = BattleGames::attack($given, $nojiko, self::leader($defender));

        self::assertSame($life, BattleGames::lifeOf($done->state, $defender), '1000 < 5000: the attack is lost');
        self::assertNull($done->state->battle);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** 7.1.1.2, 7.1.4.1.2: a rested Character printed « - » is a target, and a 5000 Leader K.O.s it (5000 ≥ 0). */
    public function test_a_character_printed_dash_is_attacked_and_loses(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game, $olvia] = self::put($game, $defender, self::OLVIA, 'rested');
        $declared = PlayGames::answer($game, 'declare_attack:' . self::leader($attacker));
        self::assertContains('attack_target:' . $olvia, PlayGames::ids($declared));

        $done = BattleGames::attack($game, self::leader($attacker), $olvia);

        self::assertSame($olvia, $done->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0], '5000 ≥ 0: K.O.');
        self::assertSame([], $done->state->seat($defender)->zone(ZoneKind::Character)->ids());
    }

    /**
     * 10.1.4.1: a Character printed « - » that carries [Bloqueur] blocks — granted here by an effect in progress, no
     * Character of the lists printing both — and, the target now, loses the battle at 0.
     */
    public function test_a_character_printed_dash_blocks_at_zero(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game, $stronger] = self::put($game, $defender, self::STRONGER);
        $game = EffectGames::with($game, new ActiveEffect(
            $defender,
            new Modification(ModifiedValue::Keyword, self::leader($defender), 't0.i0', keyword: 'blocker'),
            [$stronger],
            EffectDuration::ThisTurn,
        ));
        $declared = PlayGames::answer($game, 'declare_attack:' . self::leader($attacker));
        $asked = BattleGames::leaderActionDeclined(PlayGames::answer(
            $declared,
            'attack_target:' . self::leader($defender),
        ));
        self::assertSame(RequestKind::Block, $asked->state->pending?->kind);
        self::assertContains('block:' . $stronger, PlayGames::ids($asked));

        $done = PlayGames::answer($asked, 'block:' . $stronger);

        self::assertSame($stronger, $done->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0], '5000 ≥ 0: K.O.');
        self::assertNull($done->state->battle);
    }

    /**
     * The filters read « - » as 0: OP15-078's own « with 5000 power or less » holds a Character printed « - », a
     * « 1000 power or more » does not; « cost of 0 » holds the two Events printed « - » of a hand, and the base values
     * read the same; an Event has no power, so no power filter holds it.
     */
    public function test_the_filters_read_a_dash_as_zero(): void
    {
        [$game, , $defender] = self::board();
        [$game, $olvia] = self::put($game, $defender, self::OLVIA, 'rested');
        $filters = FieldGames::readers()->filters;
        $five = self::mamaraganFilter();
        $field = static fn (array $filter): array => $filters->candidates(
            $game->state,
            $defender,
            ZoneKind::Character,
            new Node(['categories' => ['card'], 'filters' => [$filter]]),
        );
        self::assertSame(
            ['filter' => 'power', 'comparator' => 'or_less', 'value' => 5000],
            array_intersect_key($five, ['filter' => 1, 'comparator' => 1, 'value' => 1]),
        );
        self::assertContains($olvia, $field($five));
        self::assertNotContains($olvia, $field(['filter' => 'power', 'comparator' => 'or_more', 'value' => 1000]));
        self::assertContains($olvia, $field(['filter' => 'base_power', 'value' => 0]));

        $hand = ResolveGames::keep($game, $defender, 'hand', 0);
        $hand = PlayGames::arranged($hand, $defender, static function (array $data): array {
            foreach ([self::DISAPPEAR, self::MAMARAGAN] as $number) {
                $card = array_shift($data['zones']['deck']);
                $card['card'] = $number;
                $data['zones']['hand'][] = $card;
            }

            return $data;
        });
        $ids = $hand->state->seat($defender)->zone(ZoneKind::Hand)->ids();
        $inHand = static fn (array $filter): array => $filters->candidates(
            $hand->state,
            $defender,
            ZoneKind::Hand,
            new Node(['categories' => ['event'], 'filters' => [$filter]]),
        );
        self::assertSame($ids, $inHand(['filter' => 'cost', 'value' => 0]));
        self::assertSame($ids, $inHand(['filter' => 'base_cost', 'comparator' => 'or_less', 'value' => 0]));
        self::assertSame([], $inHand(['filter' => 'power', 'comparator' => 'or_less', 'value' => 5000]));
        $cost = new CurrentCost(SetupGames::corpus());
        self::assertSame(0, $cost->of($hand->state, EffectGames::card($hand->state, $ids[0])));
    }

    /**
     * 7.1.3.1.2, 2.7.3 — OP06-115 activated at the Counter step without resting a DON!!: its card cost is 0, its
     * EFFECT's cost (« You may trash 1 card from your hand ») is paid — ONE fact `counter`, its payment naming the
     * card trashed and resting nothing —, then its +3000 on the Leader for the battle.
     */
    public function test_an_event_printed_dash_counters_without_a_don_and_pays_its_effect_cost(): void
    {
        $numbers = [self::DISAPPEAR, self::ROBIN_1000, self::ROBIN_1000];
        [$game, $attacker, $defender, $hand] = self::counterBoard($numbers);
        $leader = self::leader($defender);
        $printed = (int) self::power($game->state, $defender, $leader);
        $active = count($game->state->seat($defender)->donsIn(DonState::Active));
        $asked = BattleGames::leaderActionDeclined(PlayGames::answer(
            PlayGames::answer($game, 'declare_attack:' . self::leader($attacker)),
            'attack_target:' . $leader,
        ));
        self::assertSame(RequestKind::Counter, $asked->state->pending?->kind);
        self::assertContains('counter_event:' . $hand[0], PlayGames::ids($asked));
        $facts = $asked->log->count();

        $paid = PlayGames::answer($asked, 'counter_event:' . $hand[0]);
        while ($paid->log->count() === $facts) {
            $paid = PlayGames::answer($paid, self::firstOf($paid, ['choose_target:', 'pay_cost']));
        }

        $fact = $paid->log->facts[$facts]->toArray();
        self::assertSame(['counter', [$hand[0]], 0, [$hand[1]]], [$fact['kind'], $fact['cards'],
            $fact['payment']['rest'], $fact['payment']['cards']]);
        self::assertCount($active, $paid->state->seat($defender)->donsIn(DonState::Active), 'no DON!! rested');
        self::assertSame([$hand[1], $hand[0]], array_slice(
            $paid->state->seat($defender)->zone(ZoneKind::Trash)->ids(),
            0,
            2,
        ), 'the Event, then the card its cost trashed on top');
        self::assertSame(RequestKind::Target, $paid->state->pending?->kind, '« Up to 1 of your Leader or Character »');
        $aimed = PlayGames::answer($paid, 'choose_target:' . $leader);
        self::assertSame(RequestKind::Counter, $aimed->state->pending?->kind, 'posed again: a Counter 1000 is left');
        self::assertSame($printed + 3000, self::power($aimed->state, $defender, $leader));
        $replayed = SetupGames::referee()->replay($aimed->log);
        self::assertSame(SetupGames::bytes($aimed->state), SetupGames::bytes($replayed));
    }

    /**
     * OP15-078 « [Counter] Up to 1 of your Leader or Character cards gains +1000 power during this battle. Then, if you
     * have 6 or less DON!! cards on your field, draw 1 card. » — no cost at all: the fact `counter` is written at once,
     * resting nothing; +1000 on the Leader; the « if » read on the DON!! of the field (draws at 6 or less, not at 7).
     */
    public function test_an_event_printed_dash_counters_for_free_and_reads_its_if(): void
    {
        foreach ([6 => 1, 7 => 0] as $field => $drawn) {
            [$game, $attacker, $defender, $hand] = self::counterBoard([self::MAMARAGAN, self::ROBIN_1000]);
            $game = self::donsOnField($game, $defender, $field);
            $leader = self::leader($defender);
            $printed = (int) self::power($game->state, $defender, $leader);
            $asked = BattleGames::leaderActionDeclined(PlayGames::answer(
                PlayGames::answer($game, 'declare_attack:' . self::leader($attacker)),
                'attack_target:' . $leader,
            ));
            $cards = $asked->state->seat($defender)->zone(ZoneKind::Hand)->count();
            $facts = $asked->log->count();

            $paid = PlayGames::answer($asked, 'counter_event:' . $hand[0]);

            $fact = $paid->log->facts[$facts]->toArray();
            self::assertSame(['counter', [$hand[0]], ['rest' => 0, 'return' => [], 'cards' => []]], [$fact['kind'],
                $fact['cards'], $fact['payment']]);
            $aimed = PlayGames::answer($paid, 'choose_target:' . $leader);
            self::assertSame($printed + 1000, self::power($aimed->state, $defender, $leader), $field . ' DON!!');
            self::assertSame(
                $cards - 1 + $drawn,
                $aimed->state->seat($defender)->zone(ZoneKind::Hand)->count(),
                $field . ' DON!! on the field',
            );
        }
    }

    /**
     * 6.5.3.1, 2.7.3 — OP15-078 is offered and activated in the Main phase with every DON!! of its seat rested: a cost
     * of 0 opens no payment and records ONE fact `play_card` resting nothing. Its `[Main]` costs `DON!! −2` without
     * « You may » on an effect that is not automatic — a question of rule outside ADR 0251 —, so the effect is SKIPPED
     * with that gap and the Event stays in the trash: the conduct of every `[Main]` Event the engine skips.
     */
    public function test_an_event_printed_dash_is_played_in_the_main_phase_without_a_don(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        $seat = BattleGames::active($game);
        $game = PlayGames::arranged($game, $seat, static function (array $data): array {
            $card = array_shift($data['zones']['deck']);
            $card['card'] = self::MAMARAGAN;
            $data['zones']['hand'][] = $card;
            foreach ($data['don'] as $index => $don) {
                if (DonState::Active->value === $don['state']) {
                    $data['don'][$index] = ['id' => $don['id'], 'state' => 'rested'];
                }
            }

            return $data;
        });
        $ids = $game->state->seat($seat)->zone(ZoneKind::Hand)->ids();
        $card = (string) end($ids);
        self::assertSame([], $game->state->seat($seat)->donsIn(DonState::Active));
        self::assertContains('play_card:' . $card, PlayGames::ids($game));
        $facts = $game->log->count();

        $played = PlayGames::answer($game, 'play_card:' . $card);

        self::assertSame($facts + 1, $played->log->count(), 'no payment opened: one fact at once');
        self::assertSame(['seat' => $seat, 'kind' => 'play_card', 'cards' => [$card],
            'payment' => ['rest' => 0, 'return' => [], 'cards' => []]], array_diff_key(
                $played->log->facts[$facts]->toArray(),
                ['answers' => true],
            ));
        self::assertSame($card, $played->state->seat($seat)->zone(ZoneKind::Trash)->ids()[0]);
        $outcome = $played->state->resolution->outcomes[0] ?? null;
        self::assertSame(
            ['main', EffectOutcome::SKIPPED, EffectOutcome::CAUSE_ENGINE],
            [$outcome?->window, $outcome?->status, $outcome?->cause],
        );
        self::assertStringContainsString('DON!! −X', (string) $outcome?->missing);
        self::assertSame(
            SetupGames::bytes($played->state),
            SetupGames::bytes(SetupGames::referee()->replay($played->log)),
        );
    }

    /** @return array{0: LiveGame, 1: int, 2: int} Kaido against Robin at turn 3, the attacked seat without counters */
    private static function board(): array
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);

        return [BattleGames::withoutCounters($game, 1 - $attacker), $attacker, 1 - $attacker];
    }

    /**
     * The same board, the attacked seat's hand made of `$numbers`.
     *
     * @param list<string> $numbers
     *
     * @return array{0: LiveGame, 1: int, 2: int, 3: list<string>}
     */
    private static function counterBoard(array $numbers): array
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        $game = PlayGames::arranged($game, $defender, static function (array $data) use ($numbers): array {
            $hand = $data['zones']['hand'];
            $kept = array_slice($hand, 0, count($numbers));
            foreach ($numbers as $position => $number) {
                $kept[$position]['card'] = $number;
            }
            $data['zones']['deck'] = [...$data['zones']['deck'], ...array_slice($hand, count($numbers))];
            $data['zones']['hand'] = $kept;

            return $data;
        });

        return [$game, $attacker, $defender, $game->state->seat($defender)->zone(ZoneKind::Hand)->ids()];
    }

    /**
     * The first card of `$seat`'s deck renamed `$number` and placed in its Character area, arrived on turn 0.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function put(LiveGame $game, int $seat, string $number, string $orientation = 'active'): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number, $orientation): array {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $number, 'arrived' => 0,
                'state' => $orientation];

            return $data;
        });

        return [$game, $id];
    }

    /** `$seat` with exactly `$count` DON!! on its field, all active in the cost area, the rest in its deck. */
    private static function donsOnField(LiveGame $game, int $seat, int $count): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($count): array {
            foreach ($data['don'] as $index => $don) {
                $data['don'][$index] = ['id' => $don['id'], 'state' => $index < $count ? 'active' : 'deck'];
            }

            return $data;
        });
    }

    /** @return array<string, mixed> OP15-078's own power filter, read from its artefact */
    private static function mamaraganFilter(): array
    {
        foreach ((new ArtefactFiles())->effects(self::MAMARAGAN) as $effect) {
            if ('t0' === $effect->id()) {
                return $effect->instructions()[1]->node('target')?->nodes('filters')[0]->data ?? [];
            }
        }
        self::fail('OP15-078 prints its [Main] as t0');
    }

    /** @param list<string> $prefixes */
    private static function firstOf(LiveGame $game, array $prefixes): string
    {
        foreach (PlayGames::ids($game) as $id) {
            foreach ($prefixes as $prefix) {
                if (str_starts_with($id, $prefix)) {
                    return $id;
                }
            }
        }
        self::fail('no answer among ' . implode(', ', PlayGames::ids($game)));
    }

    private static function power(GameState $state, int $seat, string $id): ?int
    {
        return (new CurrentPower(SetupGames::corpus()))->of($state, $seat, $state->seat($seat)->cardsById()[$id]);
    }

    private static function leader(int $seat): string
    {
        return sprintf('s%d-c00', $seat);
    }
}
