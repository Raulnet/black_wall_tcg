<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Seen;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\StealsFewer;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\UnreadableState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The forms of the written verbs — cyberpunk E8/2.23.1: each instruction written as the CardAst of the corpus prints
 * it (the card named on each test), resolved on the board of {@see EffectGames}: seat 0's Eddies `s0-m8` ready and
 * `s0-m9` spent, its Units `s0-m5` (a Gear equipped), `s0-m6`, `s0-m7` (spent), seat 1's `s1-m1` (spent) and `s1-m2`.
 */
final class WrittenFormsTest extends TestCase
{
    private const string LISTEN = 'unit-3-listen';

    /** Evelyn Parker: « ready 1 Eddie » — one of the controller's Eddies (5.8.1.1), never one already ready (10.5). */
    public function test_an_eddie_is_readied_among_the_spent_ones(): void
    {
        $state = EffectGames::state();
        $ready = self::node('{"kind":"instruction","verb":"ready","target":{"count":1,"types":["eddie"],'
            . '"text":"1 Eddie"},"text":"ready 1 Eddie"}');
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [$ready])]);
        [$after, $asked] = HandAndDeckGames::run($referee, $state);

        self::assertSame(['choose_targets:s0-m9'], $asked[0][2]);
        self::assertSame(Readiness::Ready, $after->seat(0)->cards(ZoneKind::Eddies)[1]->readiness);
    }

    /**
     * Sandayu Oda: « Spend a rival Unit for each friendly value-pair of Gigs » — one pair, one rival Unit, ready or
     * already spent (ADR 0803).
     */
    public function test_a_rival_unit_is_spent_for_each_value_pair(): void
    {
        $spend = self::node('{"kind":"instruction","verb":"spend","target":{"quantifier":"a","allegiance":"rival",'
            . '"types":["unit"],"text":"a rival Unit"},"forEach":{"quantifier":"each","allegiance":"friendly",'
            . '"types":["value_pair"],"text":"each friendly value-pair of Gigs"},"countedAt":"resolution",'
            . '"text":"Spend a rival Unit for each friendly value-pair of Gigs"}');
        $pair = EffectGames::state(3, [2, 2]);
        $referee = EffectGames::referee($pair, [LineAbilities::play(0, [$spend])]);
        [$after, $asked] = HandAndDeckGames::run($referee, $pair, ['choose_targets:s1-m2']);
        $none = EffectGames::state(3, [1, 2]);
        [, $nothing] = HandAndDeckGames::run(EffectGames::referee($none, [LineAbilities::play(0, [$spend])]), $none);

        self::assertSame(['choose_targets:s1-m1', 'choose_targets:s1-m2'], $asked[0][2], 's1-m1, spent, offered too');
        self::assertSame(Readiness::Spent, $after->seat(1)->cards(ZoneKind::Field)[1]->readiness);
        self::assertSame([], $nothing, 'no pair, no Unit to choose');
    }

    /** Dum Dum: « Give a friendly Unit +1 power this turn for each of its equipped Gear » — `s0-m5` holds one. */
    public function test_the_power_given_counts_the_gear_its_target_holds(): void
    {
        $give = self::node('{"kind":"instruction","verb":"give","target":{"quantifier":"a","allegiance":"friendly",'
            . '"types":["unit"],"text":"a friendly Unit"},"power":{"value":1},"forEach":{"quantifier":"each",'
            . '"ref":"its","states":["equipped"],"types":["gear"],"antecedent":{"at":"effects.0.target",'
            . '"role":"target","verbs":["give"],"quantifier":"a","allegiance":"friendly","types":["unit"],'
            . '"text":"a friendly Unit"},"text":"each of its equipped Gear"},"duration":"this_turn",'
            . '"countedAt":"resolution","text":"Give a friendly Unit +1 power this turn for each …"}');
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [$give])]);
        [$after] = HandAndDeckGames::run($referee, $state, ['choose_targets:s0-m5']);

        $lasting = $after->effects->lasting;
        self::assertSame([['s0-m5'], 1], [end($lasting)->cards ?? null, end($lasting)->amount ?? null]);
    }

    /** Over the Edge: « a Unit with power equal to or less than the value of a friendly d20 » — FAQ A201. */
    public function test_a_unit_is_compared_with_the_value_of_a_friendly_d20(): void
    {
        $defeat = self::node('{"kind":"instruction","verb":"defeat","target":{"quantifier":"a","filters":[{'
            . '"property":"power","comparison":"le","reference":{"property":"value","of":{"quantifier":"a",'
            . '"allegiance":"friendly","dice":["d20"],"text":"a friendly d20"},"text":"the value of a friendly d20"},'
            . '"text":"power equal to or less than the value of a friendly d20"}],"types":["unit"],"text":"a Unit"},'
            . '"text":"Defeat a Unit with power equal to or less than the value of a friendly d20"}');
        $state = self::rivals(EffectGames::state(3, [1, 1, 1, 1, 1, 5]));
        [, $asked] = HandAndDeckGames::run(EffectGames::referee($state, [LineAbilities::play(0, [$defeat])]), $state);
        $none = self::rivals(EffectGames::state(3, [4]));
        [, $nothing] = HandAndDeckGames::run(EffectGames::referee($none, [LineAbilities::play(0, [$defeat])]), $none);

        self::assertContains('choose_targets:s1-a', $asked[0][2]);
        self::assertNotContains('choose_targets:s1-b', $asked[0][2]);
        self::assertSame([], $nothing, 'a d4 is no d20: no target (FAQ A201)');
    }

    /** Carnage at the Colosseum: « a rival Unit with less power than a friendly Unit » — `s0-m5` has 5. */
    public function test_a_rival_unit_is_compared_with_a_friendly_unit(): void
    {
        $defeat = self::node('{"kind":"instruction","verb":"defeat","target":{"quantifier":"a","filters":[{'
            . '"property":"power","comparison":"lt","reference":{"property":"power","of":{"quantifier":"a",'
            . '"allegiance":"friendly","types":["unit"],"text":"a friendly Unit"},"text":"a friendly Unit"},'
            . '"text":"less power than a friendly Unit"}],"allegiance":"rival","types":["unit"],"text":"a rival Unit"},'
            . '"text":"Defeat a rival Unit with less power than a friendly Unit"}');
        $origin = self::rivals(EffectGames::state());
        $state = self::placed($origin, 's0-m5', 'unit-3-p5');
        [, $asked] = HandAndDeckGames::run(EffectGames::referee($state, [LineAbilities::play(0, [$defeat])]), $state);

        self::assertSame(['choose_targets:s1-a'], $asked[0][2]);
    }

    /**
     * El Sombrerón: « this Unit gains power equal to a friendly max Gig this turn » — the Gig measured asked (FAQ A89),
     * its value fixed (A90), bound at `effects.1.measured`: a place of the contract 1.12.
     */
    public function test_the_gig_measured_is_asked_and_its_value_fixed(): void
    {
        $gain = self::node('{"kind":"instruction","verb":"gain_power","actor":{"ref":"this","types":["unit"],'
            . '"text":"this Unit"},"amount":{"equalTo":{"property":"value","of":{"quantifier":"a",'
            . '"allegiance":"friendly","states":["max"],"types":["gig"],"text":"a friendly max Gig"},'
            . '"text":"a friendly max Gig"}},"duration":"this_turn","countedAt":"resolution",'
            . '"text":"this Unit gains power equal to a friendly max Gig this turn"}');
        $state = EffectGames::state(3, [4]);
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [$gain])]);
        [$after, $asked] = HandAndDeckGames::run($referee, $state);

        self::assertCount(1, $asked);
        $lasting = $after->effects->lasting;
        self::assertSame([[EffectGames::PLAYED], 4], [end($lasting)->cards ?? null, end($lasting)->amount ?? null]);

        $paused = $referee->settle(EffectGames::play($referee, $state)->state)->state;
        $answered = $referee->answer($paused, 0, $asked[0][1])->state;
        $stored = json_decode((string) json_encode($answered->toArray()), true);
        self::assertIsArray($stored);
        self::assertContains('effects.0.measured', array_column($stored['effects']['resolving']['done'], 'at'));
        self::assertEquals($answered, GameStateVersion::read(GameStateVersion::CURRENT, $stored));
        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage('since 1.12');
        GameStateVersion::read(GameStateVersion::HOLDER_PLACE, $stored);
    }

    /**
     * Misty Olszewski: « choose a card type. Then, reveal the top card of your deck. If it's the chosen type, add it
     * to your hand and ready 1 Eddie. Otherwise, trash it. » — a Unit chosen, a Unit revealed; a Gear, trashed.
     */
    public function test_the_chosen_card_type_is_asked_then_compared(): void
    {
        $state = EffectGames::state();
        $lines = [LineAbilities::play(0, self::misty())];
        [$kept, $asked] = HandAndDeckGames::run(EffectGames::referee($state, $lines), $state, ['choose_option:unit']);
        [$trashed] = HandAndDeckGames::run(EffectGames::referee($state, $lines), $state, ['choose_option:gear']);

        $types = ['choose_option:legend', 'choose_option:unit', 'choose_option:gear', 'choose_option:program'];
        self::assertSame($types, $asked[0][2], 'FAQ A176: Legend is a card type');
        self::assertContains('s0-m21', EffectGames::hand($kept));
        self::assertSame(Readiness::Ready, $kept->seat(0)->cards(ZoneKind::Eddies)[1]->readiness);
        self::assertSame(['s0-m21'], HandAndDeckGames::zone($trashed, 0, ZoneKind::Trash));
        self::assertSame(Readiness::Spent, $trashed->seat(0)->cards(ZoneKind::Eddies)[1]->readiness);
    }

    /**
     * Three Mouths, One Desire: « Add 1 to your hand. You may add 1 more for each friendly min Gig. » — a d4 at 1 is
     * a min Gig (6.3.1): two cards; none, one.
     */
    public function test_one_more_card_is_added_for_each_min_gig(): void
    {
        $lines = [LineAbilities::play(0, self::threeMouths())];
        $min = EffectGames::state(3, [1]);
        [$two] = HandAndDeckGames::run(EffectGames::referee($min, $lines), $min, ['apply_effect']);
        $none = EffectGames::state(3, [2]);
        [$one] = HandAndDeckGames::run(EffectGames::referee($none, $lines), $none, ['apply_effect']);

        self::assertCount(\count(EffectGames::hand($min)) + 1, EffectGames::hand($two), 'the Unit played, two added');
        self::assertCount(\count(EffectGames::hand($none)), EffectGames::hand($one), 'the Unit played, one added');
    }

    /**
     * Live With the Aftermath: « Each player defeats one of their Units » — each chooses among their own, the turn
     * player first (10.33), both defeated.
     */
    public function test_each_player_defeats_one_of_their_units(): void
    {
        $defeat = self::node('{"kind":"instruction","verb":"defeat","actor":{"quantifier":"each","players":["player"],'
            . '"text":"Each player"},"target":{"quantifier":"one_of","owner":"their","types":["unit"],'
            . '"text":"one of their Units"},"text":"Each player defeats one of their Units"}');
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [$defeat])]);
        [$after, $asked] = HandAndDeckGames::run($referee, $state, ['choose_targets:s0-m7', 'choose_targets:s1-m2']);

        self::assertSame([0, 1], array_column($asked, 0));
        self::assertNotContains('choose_targets:s1-m1', $asked[0][2], 'one of THEIR Units');
        self::assertContains('choose_targets:s1-m1', $asked[1][2]);
        self::assertSame(ZoneKind::Trash, $after->seat(0)->zoneOf('s0-m7'));
        self::assertSame(ZoneKind::Trash, $after->seat(1)->zoneOf('s1-m2'));
    }

    /**
     * Shattered Memories: « Each player discards their hand and may draw 5. » then, its second line, « If the total
     * number of discarded cards equals the value of a friendly Gig, draw 2. » — the memory of a Program.
     */
    public function test_a_program_s_second_line_counts_what_its_first_discarded(): void
    {
        $first = self::node('{"kind":"instruction","verb":"discard","actor":{"quantifier":"each",'
            . '"players":["player"],"text":"Each player"},"target":{"ref":"their","zone":"hand","antecedent":{'
            . '"at":"effects.0.actor","role":"actor","verbs":["discard"],"quantifier":"each","players":["player"],'
            . '"text":"Each player"},"text":"their hand"},"text":"Each player discards their hand"}');
        $draw = LineAbilities::draw(5, ['modality' => 'may', 'actor' => [
            'quantifier' => 'each', 'players' => ['player'], 'text' => 'Each player',
        ]]);
        $second = LineAbilities::draw(2, ['condition' => self::node('{"kind":"condition","test":"compare","left":{'
            . '"property":"count","of":{"quantifier":"all","verb":"discard","types":["card"],"text":"discarded cards"},'
            . '"text":"the total number of discarded cards"},"comparison":"eq","right":{"property":"value","of":{'
            . '"quantifier":"a","allegiance":"friendly","types":["gig"],"text":"a friendly Gig"},'
            . '"text":"the value of a friendly Gig"},"text":"…"}')]);
        [$state, $referee] = self::program([[$first, $draw], [$second]], EffectGames::state(20, [4]));
        $played = $referee->answer($state, 0, 'play_program:s0-m4')->state;
        [$after, $asked] = self::answered($referee, $played, ['decline_effect', 'decline_effect']);

        self::assertSame([[0, 'decline_effect'], [1, 'decline_effect']], $asked, 'each its own « may », 10.33');
        self::assertCount(2, EffectGames::hand($after), 'four discarded (s0-m1, s0-m2, s0-m3, s0-m12): draw 2');
        self::assertSame([], EffectGames::hand($after, 1));
    }

    /** Maelstrom Zealots: « When this Unit loses a fight, defeat the opposing rival Unit » — its event binds it. */
    public function test_the_opposing_unit_of_a_fight_is_bound(): void
    {
        $line = ['index' => 0, 'text' => 'When this Unit loses a fight', 'genre' => 'triggered', 'rule' => '10.16',
            'status' => 'read', 'ability' => ['triggers' => [self::node('{"kind":"text","timing":"when","event":{'
                . '"kind":"event","verbs":["lose_fight"],"actor":{"ref":"this","types":["unit"],"text":"this Unit"},'
                . '"text":"this Unit loses a fight"},"text":"When this Unit loses a fight"}')], 'quick' => false,
                'cost' => null, 'condition' => null, 'effects' => [self::node('{"kind":"instruction","verb":"defeat",'
                . '"target":{"ref":"opposing","allegiance":"rival","types":["unit"],"text":"the opposing rival Unit"},'
                . '"text":"defeat the opposing rival Unit"}')]]];
        $state = self::placed(TurnStates::main(), 's0-m5', self::LISTEN);
        $engine = new EffectEngine(new SlugCharacteristics(), new LineAbilities([self::LISTEN => [$line]]));
        $lost = new Occurrence('lose_fight', 0, new Seen('s0-m5', self::LISTEN, 0), new Seen('s1-m2', 'unit-3', 1));

        [$heard] = $engine->heard($state, $lost);

        $bound = $heard->effects->pending[0]->bound;
        self::assertEquals([new Binding('triggers.0.event.target', ['s1-m2'])], array_values(array_filter(
            $bound,
            static fn (Binding $b): bool => 'triggers.0.event.target' === $b->at,
        )));
    }

    /**
     * Rogue Amendiares, Preem Solo: « When a friendly Legend steals a Gig, if its value is even, draw 1. » — the value
     * of the Gig its event bound, read where the die is now (11.5.1.2); 3 is odd.
     */
    public function test_the_value_of_the_gig_stolen_is_read(): void
    {
        $its = '{"property":"value","of":{"ref":"its","antecedent":{"at":"triggers.0.event.target",'
            . '"role":"target","verbs":["steal"],"quantifier":"a","types":["gig"],"text":"a Gig"},'
            . '"text":"its"},"text":"its value"}';
        $line = ['index' => 0, 'text' => 'When a friendly Unit steals a Gig', 'genre' => 'triggered',
            'rule' => '10.16', 'status' => 'read', 'ability' => ['triggers' => [self::node('{"kind":"text",'
                . '"timing":"when","event":{"kind":"event","verbs":["steal"],"actor":{"quantifier":"a",'
                . '"allegiance":"friendly","types":["unit"],"text":"a friendly Unit"},"target":{'
                . '"quantifier":"a","types":["gig"],"text":"a Gig"},"text":"…"},"text":"When …"}')],
                'quick' => false, 'cost' => null, 'condition' => null, 'effects' => [LineAbilities::draw(1, [
                    'condition' => self::node('{"kind":"condition","test":"compare","left":' . $its . ','
                        . '"comparison":"even","text":"its value is even"}'),
                ])]]];
        $abilities = new LineAbilities([self::LISTEN => [$line]]);
        $state = self::placed(TurnStates::main(), 's0-m6', self::LISTEN);
        $hand = \count(EffectGames::hand($state));
        $drawn = [];
        foreach ([4, 3] as $value) {
            $gig = $state->seat(1)->withDice(ZoneKind::Gig, [new GigDie(1, DieShape::D4, $value)]);
            $stolen = $state->withSeat($gig);
            $dice = [['die' => new DieIdentity(1, DieShape::D4), 'value' => $value, 'seat' => 1]];
            $steal = new Occurrence('steal', 0, new Seen('s0-m5', 'unit-3', 0), null, $dice);
            [$heard] = (new EffectEngine(new SlugCharacteristics(), $abilities))->heard($stolen, $steal);
            $referee = Referee::for($heard, null, new SlugCharacteristics(), $abilities);
            [$after] = self::answered($referee, $heard->withRequest(null), []);
            $drawn[] = \count(EffectGames::hand($after)) - $hand;
        }

        self::assertSame([1, 0], $drawn);
    }

    /**
     * Take Control: « A rival Unit steals 1 fewer Gig this turn » — a lasting effect on the Unit chosen
     * ({@see StealsFewer}), counted wherever a steal is counted (FAQ A254).
     */
    public function test_a_unit_steals_one_fewer_gig_this_turn(): void
    {
        $fewer = self::node('{"kind":"instruction","verb":"steal","actor":{"quantifier":"a","allegiance":"rival",'
            . '"types":["unit"],"text":"A rival Unit"},"amount":{"value":1,"fewer":true},"target":{"types":["gig"],'
            . '"text":"Gig"},"duration":"this_turn","text":"A rival Unit steals 1 fewer Gig this turn"}');
        $state = EffectGames::state();
        $lines = [LineAbilities::play(0, [$fewer])];
        $referee = EffectGames::referee($state, $lines);
        [$after, $asked] = HandAndDeckGames::run($referee, $state, ['choose_targets:s1-m2']);
        $reader = new AbilityCharacteristics(Corpus::tracked(), new LineAbilities([EffectGames::CARD => $lines]));

        self::assertSame(['choose_targets:s1-m1', 'choose_targets:s1-m2'], $asked[0][2]);
        self::assertSame(1, StealsFewer::of($reader, $after, 's1-m2'));
        self::assertSame(0, StealsFewer::of($reader, $after, 's1-m1'));
        self::assertSame(0, StealsFewer::of(new SlugCharacteristics(), $after, 's1-m2'), 'no CardAst read, none');
    }

    /**
     * Overwatch, Panam's Gift: « 1 €$, {Spend} » of a Gear's inherited line spends its holder (`spends:
     * equipped_card_and_gear`, ADR 0559) — read only on a line its holder bears (`bearer.by: equipped_card`).
     */
    public function test_a_gear_s_inherited_spend_cost_is_read_on_its_holder_s_line(): void
    {
        $line = ['index' => 1, 'text' => '{Quick} 1 €$, {Spend} Discard 1.', 'genre' => 'activated', 'rule' => '10.18',
            'status' => 'read', 'ability' => ['triggers' => [], 'quick' => true, 'cost' => ['eddies' => 1,
                'spend' => true, 'spends' => 'equipped_card_and_gear', 'text' => '1 €$, {Spend}'], 'condition' => null,
                'effects' => [self::node('{"kind":"instruction","verb":"discard","target":{"count":1,'
                    . '"text":"1"},"text":"Discard 1"}')]]];
        $borne = (new LineAbilities(['g' => [[...$line, 'bearer' => ['by' => 'equipped_card',
            'because' => 'head_keyword']]]]))->abilities('g')->lines[0];
        $own = (new LineAbilities(['g' => [$line]]))->abilities('g')->lines[0];

        self::assertNull(Handlers::standard()->unread($borne));
        self::assertNotNull(Handlers::standard()->unread($own));
    }

    /** @return array<string, mixed> */
    private static function node(string $json): array
    {
        $node = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($node);

        return $node;
    }

    /** Seat 1's field: `s1-a` of power 4, `s1-b` of power 7. */
    private static function rivals(GameState $state): GameState
    {
        return $state->withSeat($state->seat(1)->withCards(ZoneKind::Field, [
            new CardInstance('s1-a', 'unit-3-p4', 1, true, Readiness::Ready),
            new CardInstance('s1-b', 'unit-3-p7', 1, true, Readiness::Ready),
        ]));
    }

    private static function placed(GameState $state, string $id, string $card): GameState
    {
        $owner = $state->seat(0);

        return $state->withSeat($owner->withCards(ZoneKind::Field, array_map(
            static fn (CardInstance $one): CardInstance => $id === $one->id
                ? new CardInstance($id, $card, 0, true, $one->readiness, $one->lag, $one->equippedTo)
                : $one,
            $owner->cards(ZoneKind::Field),
        )));
    }

    /**
     * `s0-m4` becomes a Program of cost 1 printing `$lines`, one line each; seat 1 holds no hand.
     *
     * @param list<list<array<string, mixed>>> $lines
     *
     * @return array{GameState, Referee}
     */
    private static function program(array $lines, GameState $state): array
    {
        $owner = $state->seat(0);
        $state = $state->withSeat($owner->withCards(ZoneKind::Hand, array_map(
            static fn (CardInstance $card): CardInstance => 's0-m4' === $card->id
                ? new CardInstance('s0-m4', 'program-1-text', 0)
                : $card,
            $owner->cards(ZoneKind::Hand),
        )));
        $written = [];
        foreach ($lines as $index => $effects) {
            $written[] = ['index' => $index, 'text' => 'program line', 'genre' => 'program_effect', 'rule' => '4.14',
                'status' => 'read', 'ability' => ['triggers' => [], 'quick' => false, 'cost' => null,
                    'condition' => null, 'effects' => $effects]];
        }
        $abilities = new LineAbilities(['program-1-text' => $written]);

        return [$state, Referee::for($state, null, new SlugCharacteristics(), $abilities)];
    }

    /**
     * Settles and answers in turn until the main phase is back: an answer of `$answers` when it is offered, else
     * `baseline`'s (the order of the Program's lines, 10.13).
     *
     * @param list<string> $answers
     *
     * @return array{GameState, list<array{int, string}>} the state at rest, and each effect request: its seat, answer
     */
    private static function answered(Referee $referee, GameState $state, array $answers): array
    {
        $asked = [];
        for ($guard = 0; $guard < 20; ++$guard) {
            $state = $referee->settle($state)->state;
            $offer = $referee->offer($state);
            $request = $state->request;
            if (null === $request || null === $offer || RequestKind::MainPhase === $request->kind) {
                break;
            }
            $ids = array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
            $chosen = array_values(array_intersect($answers, $ids))[0]
                ?? CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
            if (null !== $state->effects->resolving) {
                $asked[] = [$request->seat, $chosen];
            }
            $state = $referee->answer($state, $request->seat, $chosen)->state;
        }

        return [$state, $asked];
    }

    /** @return list<array<string, mixed>> Misty Olszewski's second line, as its CardAst prints it */
    private static function misty(): array
    {
        $it = '{"ref":"it","antecedent":{"at":"effects.1.target","role":"target","verbs":["reveal"],"quantifier":"the",'
            . '"count":1,"owner":"you","types":["card"],"text":"the top card of your deck"},"text":"it"}';
        $chosen = '{"kind":"condition","test":"is","subject":' . $it . ',"object":{"ref":"chosen",'
            . '"types":["card_type"],"text":"the chosen type"},"text":"it\'s the chosen type"}';

        return [
            self::node('{"kind":"instruction","verb":"choose","target":{"quantifier":"a","types":["card_type"],'
                . '"text":"a card type"},"text":"choose a card type"}'),
            self::node('{"kind":"instruction","verb":"reveal","target":{"quantifier":"the","count":1,'
                . '"types":["card"],"zone":"deck","owner":"you","position":"top","text":"the top card of your deck"},'
                . '"text":"reveal the top card of your deck","link":"then"}'),
            self::node('{"kind":"instruction","verb":"add","target":' . $it . ',"to":"hand",'
                . '"text":"add it to your hand","condition":' . $chosen . '}'),
            self::node('{"kind":"instruction","verb":"ready","target":{"count":1,"types":["eddie"],'
                . '"text":"1 Eddie"},"text":"ready 1 Eddie","condition":' . $chosen . '}'),
            self::node('{"kind":"instruction","verb":"trash","target":' . $it . ',"text":"trash it",'
                . '"link":"otherwise"}'),
        ];
    }

    /** @return list<array<string, mixed>> Three Mouths, One Desire, as its CardAst prints it */
    private static function threeMouths(): array
    {
        $top = '{"quantifier":"the","count":3,"types":["card"],"zone":"deck","owner":"you","position":"top",'
            . '"text":"the top 3 cards of your deck"}';

        return [
            self::node('{"kind":"instruction","verb":"search","target":' . $top . ',"text":"Search"}'),
            self::node('{"kind":"instruction","verb":"add","target":{"count":1,"text":"1"},"to":"hand",'
                . '"text":"Add 1 to your hand","source":' . $top . '}'),
            self::node('{"kind":"instruction","verb":"add","target":{"count":1,"text":"1"},"amount":{"more":true},'
                . '"forEach":{"quantifier":"each","allegiance":"friendly","states":["min"],"types":["gig"],'
                . '"text":"each friendly min Gig"},"modality":"may","countedAt":"resolution",'
                . '"text":"You may add 1 more for each friendly min Gig","source":' . $top . '}'),
            self::node('{"kind":"instruction","verb":"bottom_deck","target":{"ref":"the_rest","text":"the rest"},'
                . '"order":"random","text":"Bottom-deck the rest"}'),
        ];
    }
}
