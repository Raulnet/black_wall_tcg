<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\ActivatedEffects;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\UnofferedActivations;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\HeadCondition;
use App\Plugin\OnePieceCardGame\Game\Resolve\Interference;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.5 — the Counter step (7.1.3), on REAL cards of the decks: Kaido against Robin at turn 3, the attacked seat's
 * hand made of the cards each test names. The numbers live here, never under `Game/`.
 *
 * - `EB05-033` Nico Robin — a Character, Counter 2000; `EB05-016` Nico Robin — Counter 1000;
 * - `OP09-089` — a Character whose printed power is « - », read as 0 (ADR 0253);
 * - `OP17-098` Gum-Gum Kong Gun — an Event, cost 1, « [Counter] Your Leader gains +3000 power during this battle. »;
 * - `OP07-076` Slow-Slow Beam Sword — an Event, cost 2, `[Counter]` `DON!! −1`, an « up to 1 » target;
 * - `OP14-118`, `OP16-058` — Events `[Counter]` printed cost « - » (`DashReadAsZeroTest` plays the two); OP16-058's
 *   « your [Buggy] » is read on the field since ADR 0256 (fiche 3.6.9).
 */
final class CounterTest extends TestCase
{
    private const string ROBIN_2000 = 'EB05-033';
    private const string ROBIN_1000 = 'EB05-016';
    private const array NO_PAYMENT = ['rest' => 0, 'return' => [], 'cards' => []];

    /**
     * 7.1.3.1.1 — a battle the attacked Leader loses (6000 against 5000) is won by trashing a Counter 2000 for it: the
     * card on top of the trash, no Life card taken, and the +2000 gone with the battle (7.1.5.4). Declined, the same
     * battle takes a Life card.
     */
    public function test_a_lost_battle_is_won_by_a_counter_that_ends_with_the_battle(): void
    {
        [$game, $attacker, $defender, $hand] = self::board([self::ROBIN_2000], 1);
        $leader = self::leader($defender);
        $life = BattleGames::lifeOf($game->state, $defender);
        self::assertGreaterThanOrEqual(self::power($game->state, $defender, $leader), self::power(
            $game->state,
            $attacker,
            self::leader($attacker),
        ), 'the attacker wins this battle as it stands');
        $asked = self::attack($game, $attacker, $leader);
        $facts = $asked->log->count() - 2; // the next fact at `$facts + 2`, past Kaido's action declined (ADR 0251)
        self::assertSame([RequestKind::Counter, $defender, []], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        self::assertSame(['counter_character:' . $hand[0] . ',' . $leader, 'no_counter'], PlayGames::ids($asked));

        $countered = PlayGames::answer($asked, 'counter_character:' . $hand[0] . ',' . $leader);

        self::assertSame(
            ['seat' => $defender, 'kind' => 'counter', 'cards' => [$hand[0], $leader],
            'payment' => self::NO_PAYMENT, 'answers' => 'counter_character:' . $hand[0] . ',' . $leader],
            $countered->log->facts[$facts + 2]->toArray(),
        );
        self::assertSame($facts + 3, $countered->log->count(), 'declare, aim, counter: three facts');
        self::assertNull($countered->state->battle);
        self::assertSame(RequestKind::Main, $countered->state->pending?->kind);
        self::assertSame($life, BattleGames::lifeOf($countered->state, $defender), 'the battle is won');
        self::assertSame($hand[0], $countered->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame([], $countered->state->effects->toArray(), '7.1.5.4: it ended with the battle');
        self::assertSame(
            self::power($game->state, $defender, $leader),
            self::power($countered->state, $defender, $leader),
        );
        self::assertSame(SetupGames::bytes($countered->state), SetupGames::bytes(
            SetupGames::referee()->replay($countered->log),
        ));

        $declined = BattleGames::declined(PlayGames::answer($asked, 'no_counter'));
        self::assertSame(
            ['seat' => $defender, 'kind' => 'counter', 'cards' => [], 'payment' => self::NO_PAYMENT,
            'answers' => 'no_counter'],
            $declined->log->facts[$facts + 2]->toArray(),
        );
        self::assertSame($life - 1, BattleGames::lifeOf($declined->state, $defender), 'no Counter: a Life card');
    }

    /**
     * « autant de fois qu'il le souhaite » — after one Counter the request is posed again while something is left to
     * counter with; the Counters add up (7000 then 8000 against 7000): the first leaves a tie the attacker wins, the
     * second wins it. Each is an effect in progress of the countering seat, `power`, `this_battle`.
     */
    public function test_several_counters_add_up_and_the_request_is_posed_again(): void
    {
        [$game, $attacker, $defender, $hand] = self::board([self::ROBIN_2000, self::ROBIN_1000], 2);
        $leader = self::leader($defender);
        $life = BattleGames::lifeOf($game->state, $defender);
        $printed = self::power($game->state, $defender, $leader);
        $asked = self::attack($game, $attacker, $leader);

        $once = PlayGames::answer($asked, 'counter_character:' . $hand[0] . ',' . $leader);

        self::assertSame(RequestKind::Counter, $once->state->pending?->kind, 'posed again');
        self::assertSame('counter', $once->state->battle?->step->value);
        self::assertSame(
            [['seat' => $defender, 'source' => ['card' => $hand[0], 'effect' => 'counter'],
            'modifies' => 'power', 'amount' => 2000, 'cards' => [$leader], 'until' => 'this_battle']],
            $once->state->effects->toArray(),
        );
        self::assertSame($printed + 2000, self::power($once->state, $defender, $leader));
        self::assertNotContains('counter_character:' . $hand[0] . ',' . $leader, PlayGames::ids($once), 'trashed');

        $twice = PlayGames::answer($once, 'counter_character:' . $hand[1] . ',' . $leader);

        self::assertNull($twice->state->battle, 'nothing left to counter with: the step goes on by itself');
        self::assertSame($life, BattleGames::lifeOf($twice->state, $defender), '8000 > 7000');
        $trash = $twice->state->seat($defender)->zone(ZoneKind::Trash)->ids();
        self::assertSame([$hand[1], $hand[0]], array_slice($trash, 0, 2), 'the last trashed on top');
        self::assertSame([], $twice->state->effects->toArray());
    }

    /** With nothing to counter with — no Character with a Counter, no Event to activate — no request is posed. */
    public function test_no_counter_request_without_anything_to_counter_with(): void
    {
        [$game, $attacker, $defender] = self::board([], 1);
        $done = BattleGames::declined(self::attack($game, $attacker, self::leader($defender)));

        self::assertSame(0, self::facts($done, 'counter'));
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
    }

    /**
     * 7.1.3.1.1 names « son Leader ou 1 de ses cartes Personnage »: any of them, not only the card attacked — here a
     * Character whose printed power is « - », which receives the bonus on its power of 0 (ADR 0253). The Leader attacked keeps its power and loses its Life card.
     */
    public function test_a_counter_may_go_to_any_character_even_one_whose_power_is_not_printed(): void
    {
        [$game, $attacker, $defender, $hand] = self::board([self::ROBIN_2000], 1);
        $game = PlayGames::arranged($game, $defender, static function (array $data): array {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => 'OP09-089', 'arrived' => 1,
                'state' => 'active'];

            return $data;
        });
        $unknown = $game->state->seat($defender)->zone(ZoneKind::Character)->ids()[0];
        $life = BattleGames::lifeOf($game->state, $defender);
        $asked = self::attack($game, $attacker, self::leader($defender));
        self::assertContains('counter_character:' . $hand[0] . ',' . $unknown, PlayGames::ids($asked));

        $done = BattleGames::declined(PlayGames::answer($asked, 'counter_character:' . $hand[0] . ',' . $unknown));

        self::assertSame($life - 1, BattleGames::lifeOf($done->state, $defender));
        self::assertSame(0, self::power($done->state, $defender, $unknown), 'the +2000 gone with the battle');
    }

    /**
     * 7.1.3.1.2 — `OP17-098` « [Counter] Your Leader gains +3000 power during this battle. », its REAL text: cost 1 paid
     * through the buffer by the ATTACKED seat during the opponent's turn — opening the payment and each gesture record
     * nothing, paying records ONE fact `counter` carrying the payment; one of the defender's DON!! rested; the Event on
     * top of the trash; its effect resolved from there (window `counter`) into an effect in progress `this_battle` on
     * the Leader, which ends with the battle (7.1.5.4). A CPU paying it is offered `pay_cost` or the refusal.
     */
    public function test_a_real_event_counter_is_paid_through_the_buffer_and_writes_one_fact(): void
    {
        [$game, $attacker, $defender, $hand] = self::board(['OP17-098', self::ROBIN_1000], 1);
        $leader = self::leader($defender);
        $life = BattleGames::lifeOf($game->state, $defender);
        $printed = self::power($game->state, $defender, $leader);
        $active = count($game->state->seat($defender)->donsIn(DonState::Active));
        $asked = self::attack($game, $attacker, $leader);
        self::assertContains('counter_event:' . $hand[0], PlayGames::ids($asked));
        $facts = $asked->log->count();

        $paying = PlayGames::answer($asked, 'counter_event:' . $hand[0]);

        self::assertSame($facts, $paying->log->count(), 'opening a payment is not a fact');
        self::assertSame(SetupGames::bytes($asked->state), SetupGames::bytes($paying->state));
        $offer = SetupGames::referee()->offer($paying);
        self::assertNotNull($offer);
        self::assertSame([RequestKind::Pay, $defender, 1], [$offer->request->kind, $offer->request->seat,
            $offer->request->amount]);
        $cpu = CpuAnswers::of($offer);
        self::assertNotNull($cpu, 'a CPU is never left without an answer');
        self::assertSame(['decline_cost', 'pay_cost'], array_map(
            static fn (LegalAction $action): string => $action->id,
            $cpu->actions,
        ));
        $don = $paying->state->seat($defender)->donsIn(DonState::Active)[0]->id;
        $engaged = PlayGames::answer($paying, 'engage_don:' . $don);
        self::assertSame($facts, $engaged->log->count(), 'a gesture is not a fact');

        $paid = PlayGames::answer($engaged, 'pay_cost');

        self::assertSame($facts + 1, $paid->log->count(), 'ONE fact: the counter with its payment');
        self::assertSame(['seat' => $defender, 'kind' => 'counter', 'cards' => [$hand[0]],
            'payment' => ['rest' => 1, 'return' => [], 'cards' => []]], array_diff_key(
                $paid->log->facts[$facts]->toArray(),
                ['answers' => true],
            ));
        self::assertCount($active - 1, $paid->state->seat($defender)->donsIn(DonState::Active));
        self::assertSame($hand[0], $paid->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0]);
        $outcome = $paid->state->resolution->outcomes[0] ?? null;
        self::assertSame(['counter', EffectOutcome::EXECUTED, $hand[0]], [$outcome?->window, $outcome?->status,
            $outcome?->card]);
        self::assertSame(RequestKind::Counter, $paid->state->pending?->kind, 'posed again: a Counter 1000 is left');
        self::assertSame($printed + 3000, self::power($paid->state, $defender, $leader));
        self::assertSame('this_battle', $paid->state->effects->toArray()[0]['until'] ?? null);

        $done = BattleGames::declined(PlayGames::answer($paid, 'no_counter'));
        self::assertSame($life, BattleGames::lifeOf($done->state, $defender), '6000 < 8000');
        self::assertSame([], $done->state->effects->toArray(), '7.1.5.4');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * `OP07-076` « [Counter] DON!! −1: Up to 1 of your Leader or Character cards gains +2000 power during this battle.
     * Then, rest up to 1 of your opponent's Characters. », its REAL text: the Event's cost 2 and the effect's `DON!! −1`
     * in ONE payment (one `pay_cost` per distribution, a CPU's answer); then, the Event in the trash, its effect asks
     * its `target` DURING the Counter step (8.4.4) — the `counter` request waits for the end of the resolution (8.6.3)
     * and is posed again afterwards; the +2000 is an effect `this_battle` that ends with the battle (7.1.5.4).
     */
    public function test_a_real_event_counter_asks_its_target_during_the_counter_step(): void
    {
        [$game, $attacker, $defender, $hand] = self::board(['OP07-076', self::ROBIN_1000], 1);
        $game = PlayGames::arranged($game, $defender, static function (array $data): array {
            foreach ($data['don'] as $index => $don) {
                if ('deck' === $don['state']) {
                    $data['don'][$index] = ['id' => $don['id'], 'state' => 'active'];
                    break;
                }
            }

            return $data;
        });
        $leader = self::leader($defender);
        $life = BattleGames::lifeOf($game->state, $defender);
        $printed = self::power($game->state, $defender, $leader);
        $field = count($game->state->seat($defender)->donsIn(DonState::Active));
        $asked = self::attack($game, $attacker, $leader);
        $paying = PlayGames::answer($asked, 'counter_event:' . $hand[0]);
        $offer = SetupGames::referee()->offer($paying);
        self::assertNotNull($offer);
        $cpu = CpuAnswers::of($offer);
        self::assertNotNull($cpu, 'a CPU is never left without an answer');
        $pays = array_values(array_filter(
            array_map(static fn (LegalAction $action): string => $action->id, $cpu->actions),
            static fn (string $id): bool => str_starts_with($id, 'pay_cost:'),
        ));
        self::assertNotSame([], $pays, 'a CPU pays a `DON!! −X` in one answer');
        $facts = $paying->log->count();

        $paid = PlayGames::answer($paying, $pays[0]);

        $fact = $paid->log->facts[$facts]->toArray();
        self::assertSame(['counter', [$hand[0]], 2, 1], [$fact['kind'], $fact['cards'], $fact['payment']['rest'],
            count($fact['payment']['return'])]);
        self::assertCount($field - 3, $paid->state->seat($defender)->donsIn(DonState::Active), '2 rested, 1 returned');
        self::assertSame([RequestKind::Target, $defender, 'counter'], [$paid->state->pending?->kind,
            $paid->state->pending?->seat, $paid->state->battle?->step->value], 'asked during the Counter step');
        self::assertContains('choose_target:' . $leader, PlayGames::ids($paid));

        $aimed = PlayGames::effectAnswers(PlayGames::answer($paid, 'choose_target:' . $leader));

        self::assertSame(RequestKind::Counter, $aimed->state->pending?->kind, 'posed again once the effect resolved');
        self::assertSame($printed + 2000, self::power($aimed->state, $defender, $leader));
        $done = BattleGames::declined(PlayGames::answer($aimed, 'no_counter'));
        self::assertSame($life, BattleGames::lifeOf($done->state, $defender), '6000 < 7000');
        self::assertSame([], $done->state->effects->toArray(), '7.1.5.4');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * An Event `[Counter]` whose effect the engine would skip is not offered — the reading of an
     * `[Activation : Principale]` (fiche 3.4) — and is named (`UnofferedActivations::inHand()`): `OP16-058` with its
     * `[Counter]` marked unread here (`unread()`). With its real artefact — « Up to 1 of your [Buggy] gains +4000 »,
     * a name alone read on the field since ADR 0256 — it is offered (`counter_event`), and nothing is named.
     */
    public function test_an_event_counter_the_engine_cannot_execute_or_pay_is_named_not_offered(): void
    {
        [$game, $attacker, $defender, $hand] = self::board(['OP16-058'], 1);
        $cards = SetupGames::corpus();
        $named = [];
        foreach ([self::unread(), new ArtefactFiles()] as $texts) {
            $readers = Readers::of($cards, $texts);
            $check = new EffectCheck($readers->conditions, new EffectActivation($texts));
            $interference = new Interference($texts, new KoGuards($texts));
            $head = new HeadCondition($readers->conditions);
            $activated = new ActivatedEffects($texts, $check, $interference, new CostPlan($cards), $head);
            $named[] = (new UnofferedActivations($texts, $activated))->inHand($game->state, $defender);
        }
        self::assertSame([$hand[0] . ' t1'], array_keys($named[0]));
        self::assertSame(['ast'], array_column($named[0], 'cause'));
        self::assertSame([], $named[1]);

        $referee = DraftRules::referee($cards, self::unread());
        $done = BattleGames::declined(self::attack($game, $attacker, self::leader($defender), $referee));
        self::assertSame(0, self::facts($done, 'counter'), 'alone in the hand and not offered: no request');
        $aimed = self::attack($game, $attacker, self::leader($defender));
        if (RequestKind::Block === PlayGames::kind($aimed)) {
            $aimed = PlayGames::answer($aimed, 'no_block');
        }
        self::assertContains('counter_event:' . $hand[0], PlayGames::ids($aimed));
    }

    /** The real artefacts, OP16-058's `[Counter]` marked unread (`resolved: false`). */
    private static function unread(): CompiledTexts
    {
        return new class () implements CompiledTexts {
            private ArtefactFiles $texts;

            public function __construct()
            {
                $this->texts = new ArtefactFiles();
            }

            public function windows(string $number): array
            {
                return $this->texts->windows($number);
            }

            public function effects(string $number): array
            {
                return array_map(static function (CompiledEffect $effect): CompiledEffect {
                    if ('OP16-058' !== $effect->number || 't1' !== $effect->id()) {
                        return $effect;
                    }

                    return new CompiledEffect($effect->number, $effect->section, new Node(
                        ['resolved' => false] + $effect->node->data,
                    ));
                }, $this->texts->effects($number));
            }
        };
    }

    /**
     * 7.1.1.3 — the effects of an attack open: Kaido's Leader prints « [When Attacking] [On Your Opponent's Attack]… »
     * in ONE effect
     * (`when_attacking`, `on_opponents_attack`); whichever side it is on, its window opens before the Block step and
     * its player is asked whether to do the action (ADR 0251); declined, the effect is not activated (8.3.1.4).
     */
    public function test_the_effects_of_an_attack_open_before_the_block_step(): void
    {
        [$game, $attacker, $defender] = self::board([], 1);
        $kaido = 'OP17-058' === $game->state->seat($attacker)->zone(ZoneKind::Leader)->cards[0]->cardNumber
            ? $attacker
            : $defender;
        $window = $kaido === $attacker ? 'when_attacking' : 'on_opponents_attack';

        $aimed = self::attack($game, $attacker, self::leader($defender), leaderAsked: true);

        self::assertSame([RequestKind::Choice, $kaido, [self::leader($kaido)]], [$aimed->state->pending?->kind,
            $aimed->state->pending?->seat, $aimed->state->pending?->about]);
        $declined = ResolveGames::answer($aimed, 'decline_effect');
        $outcomes = array_values(array_filter(
            $declined->state->resolution->outcomes,
            static fn (EffectOutcome $outcome): bool => $outcome->card === self::leader($kaido),
        ));
        self::assertCount(1, $outcomes);
        self::assertSame([$window, EffectOutcome::NOT_ACTIVATED, '8.3.1.4'], [$outcomes[0]->window,
            $outcomes[0]->status, $outcomes[0]->missing]);
    }

    /**
     * Kaido against Robin at turn 3, the active seat's Leader given `$don` DON!!; the ATTACKED seat's hand becomes the
     * numbers given, the rest of its hand moved to the bottom of its deck.
     *
     * @param list<string> $numbers
     *
     * @return array{0: LiveGame, 1: int, 2: int, 3: list<string>} the game, the attacker, the attacked seat, its hand
     */
    private static function board(array $numbers, int $don): array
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
        $game = PlayGames::answer($game, sprintf('give_don:%s=%d', self::leader($attacker), $don));

        return [$game, $attacker, $defender, $game->state->seat($defender)->zone(ZoneKind::Hand)->ids()];
    }

    /** `$leaderAsked`: the Leader's action asked when the attack is aimed is left pending, not declined. */
    private static function attack(
        LiveGame $game,
        int $seat,
        string $target,
        ?Referee $referee = null,
        bool $leaderAsked = false,
    ): LiveGame {
        $declared = ResolveGames::answer($game, 'declare_attack:' . self::leader($seat), $referee);

        $aimed = ResolveGames::answer($declared, 'attack_target:' . $target, $referee);

        return $leaderAsked ? $aimed : BattleGames::leaderActionDeclined($aimed, $referee);
    }

    private static function power(GameState $state, int $seat, string $id): ?int
    {
        return (new CurrentPower(SetupGames::corpus()))->of($state, $seat, $state->seat($seat)->cardsById()[$id]);
    }

    private static function leader(int $seat): string
    {
        return sprintf('s%d-c00', $seat);
    }

    private static function facts(LiveGame $game, string $kind): int
    {
        return count(array_filter($game->log->facts, static fn ($fact): bool => $kind === $fact->kind->value));
    }
}
