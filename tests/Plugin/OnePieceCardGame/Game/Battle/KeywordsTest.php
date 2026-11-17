<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Effect\EffectGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.3 — the effect keywords of the decks (10.1), each on a REAL card: the card placed on a board arranged from a
 * real game (a card of the deck renamed: the identity stays, the number changes), every answer accepted, every state
 * checked against the invariants and re-read to the same bytes (`PlayGames::answer()`).
 *
 * The numbers live here, never under `Game/` (`NothingPerCardTest`).
 */
final class KeywordsTest extends TestCase
{
    private const string KAIDO = ResolveGames::KAIDO;
    private const string ROBIN = ResolveGames::ROBIN;
    private const string YAMATO = 'OP17-074';     // [Blocker], power 1000, no [Trigger]
    private const string TEACH = 'OP09-093';      // [Blocker], power 12000
    private const string SHANKS = 'OP17-022';     // [Rush]
    private const string QUEEN = 'OP17-065';      // [Banish]
    private const string HANCOCK = 'OP16-032';    // [Unblockable] (démonstration Luffy)
    private const string ZORO_LONG = 'OP07-032';  // [Rush: Character] in its long form — the schema's witness
    private const string GLORIOSA = 'EB05-052';   // [Trigger] Draw 2 cards and trash 1 card from your hand.
    private const string RAYLEIGH = 'OP14-108';   // [Trigger] Activate this card's [On Play] effect.
    private const string NAMI = 'EB05-055';       // [Your Turn] [On Play]

    /**
     * 10.1.4.1, 7.1.2.1 — the attacked seat is asked `block` with each ACTIVE [Bloqueur] other than the card attacked;
     * the blocker is rested, becomes the target, and the step goes on: one [Bloqueur] per battle, the other stays
     * active. Teach (12000) blocks a 5000 Leader: the attack is lost, no Life card moves.
     */
    public function test_a_blocker_takes_the_place_of_the_card_attacked_once_per_battle(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game, $teach] = self::put($game, $defender, self::TEACH);
        [$game, $yamato] = self::put($game, $defender, self::YAMATO);
        [$game, $rested] = self::put($game, $defender, self::YAMATO, Orientation::Rested->value);
        $life = $game->state->seat($defender)->zone(ZoneKind::Life)->ids();

        $asked = self::attack($game, $attacker, self::leader($defender));

        self::assertSame(RequestKind::Block, $asked->state->pending?->kind);
        self::assertSame($defender, $asked->state->pending->seat);
        self::assertSame(['block:' . $teach, 'block:' . $yamato, 'no_block'], PlayGames::ids($asked));
        self::assertNotContains('block:' . $rested, PlayGames::ids($asked), 'a rested card is not activated');

        $done = PlayGames::answer($asked, 'block:' . $teach);

        self::assertSame(
            ['seat' => $defender, 'kind' => 'block', 'cards' => [$teach], 'answers' => 'block:' . $teach],
            $done->log->facts[$done->log->count() - 1]->toArray(),
        );
        self::assertNull($done->state->battle);
        self::assertSame([RequestKind::Main, $attacker], [$done->state->pending?->kind, $done->state->pending?->seat]);
        self::assertSame(Orientation::Rested, self::card($done->state, $defender, $teach)->orientation);
        self::assertSame(Orientation::Active, self::card($done->state, $defender, $yamato)->orientation, 'only one');
        self::assertSame($life, $done->state->seat($defender)->zone(ZoneKind::Life)->ids(), 'the Leader is not hit');
        self::assertSame(1, self::facts($done, 'block'));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The blocker attacked by a weaker card is the new target: it takes the battle, and is K.O. when it loses. */
    public function test_the_blocker_is_the_card_the_battle_compares(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game, $yamato] = self::put($game, $defender, self::YAMATO);

        $done = PlayGames::answer(self::attack($game, $attacker, self::leader($defender)), 'block:' . $yamato);

        self::assertSame($yamato, $done->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0], '1000 < 5000: K.O.');
        self::assertNull($done->state->battle);
    }

    /** With no card able to block — none, or a rested one — no `block` request is posed: one answer is no question. */
    public function test_no_block_request_without_a_possible_blocker(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game] = self::put($game, $defender, self::YAMATO, Orientation::Rested->value);
        $game = self::lifeTop($game, $defender, self::YAMATO);
        $hand = $game->state->seat($defender)->zone(ZoneKind::Hand)->count();

        $done = self::attack($game, $attacker, self::leader($defender));

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(0, self::facts($done, 'block'));
        self::assertSame($hand + 1, $done->state->seat($defender)->zone(ZoneKind::Hand)->count());
    }

    /** 10.1.7.1 — an attacker with [Imblocable]: the active [Bloqueur] of the attacked seat cannot be activated. */
    public function test_an_unblockable_attacker_leaves_no_blocker(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game, $hancock] = self::put($game, $attacker, self::HANCOCK);
        [$game] = self::put($game, $defender, self::YAMATO);
        $game = self::lifeTop($game, $defender, self::YAMATO);

        $done = self::attack($game, $attacker, self::leader($defender), $hancock);

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(0, self::facts($done, 'block'));
    }

    /** 10.1.1.1 lifts 3.7.4: [Initiative] attacks on the turn it arrives, a Character without it does not. */
    public function test_rush_attacks_on_the_turn_it_arrives(): void
    {
        [$game, $attacker, $defender] = self::board();
        $turn = $game->state->turn;
        [$game, $shanks] = self::put($game, $attacker, self::SHANKS, arrived: $turn);
        [$game, $yamato] = self::put($game, $attacker, self::YAMATO, arrived: $turn);

        $attackers = PlayGames::of($game, ActionKind::DeclareAttack);

        self::assertContains('declare_attack:' . $shanks, $attackers);
        self::assertNotContains('declare_attack:' . $yamato, $attackers, '3.7.4');
        $declared = PlayGames::answer($game, 'declare_attack:' . $shanks);
        self::assertSame(['attack_target:' . self::leader($defender)], PlayGames::ids($declared), 'any target');
    }

    /** 6.5.6.1 is not lifted: « Aucun des joueurs ne peut combattre au cours de son premier tour ». */
    public function test_rush_does_not_lift_the_first_turn(): void
    {
        $game = BattleGames::atTurn(3, self::KAIDO, self::ROBIN, 1);
        $seat = BattleGames::active($game);
        [$game] = self::put($game, $seat, self::SHANKS, arrived: 1);

        self::assertSame([], PlayGames::of($game, ActionKind::DeclareAttack));
    }

    /**
     * 10.1.6.1 — [Initiative : Personnage], here in its LONG form (« This Character can attack Characters on the turn in
     * which it is played », `longForm: true`, ADR 0221 — the same keyword): on its turn of arrival it attacks an
     * opposing Character, never the Leader, and is not offered with no rested Character to attack.
     */
    public function test_rush_character_attacks_only_a_character(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game, $zoro] = self::put($game, $attacker, self::ZORO_LONG, arrived: $game->state->turn);
        self::assertNotContains('declare_attack:' . $zoro, PlayGames::of($game, ActionKind::DeclareAttack));

        [$game, $rested] = self::put($game, $defender, self::YAMATO, Orientation::Rested->value);
        $declared = PlayGames::answer($game, 'declare_attack:' . $zoro);

        self::assertSame(['attack_target:' . $rested], PlayGames::ids($declared), 'not the Leader');
    }

    /**
     * A keyword GRANTED (an effect in progress whose modification is the keyword) reads as a keyword carried, and ends
     * with its duration (6.6.1.2).
     */
    public function test_a_granted_keyword_reads_as_a_carried_one_until_it_ends(): void
    {
        [$game, $attacker] = self::board();
        [$game, $yamato] = self::put($game, $attacker, self::YAMATO, arrived: $game->state->turn);
        $game = EffectGames::with($game, self::granted($attacker, $yamato, 'rush'));

        self::assertContains('declare_attack:' . $yamato, PlayGames::of($game, ActionKind::DeclareAttack));
        self::assertSame(
            ['seat' => $attacker, 'source' => ['card' => self::leader($attacker), 'effect' => 't0.i0'],
                'modifies' => 'keyword', 'keyword' => 'rush', 'cards' => [$yamato], 'until' => 'this_turn'],
            $game->state->effects->toArray()[0],
        );

        $ended = PlayGames::answer($game, 'end_main_phase');
        self::assertTrue($ended->state->effects->isEmpty(), '6.6.1.2: « during this turn » ends');
    }

    /**
     * 10.1.5.1, 10.1.5.3, 8.6.2.1 — a Life card with a [Déclenchement] taken: the `trigger` request; « Révéler et
     * activer » puts the card in NO zone while its effect resolves (the invariants hold, the seat keeps its 51 cards),
     * the effect is executed (draw 2, then a `target` request to trash 1), then the card goes on top of the trash and
     * the battle ends. The game replays to the byte, and a rewind finds the card in no zone again.
     */
    public function test_a_trigger_activated_resolves_with_its_card_in_no_zone(): void
    {
        [$game, $attacker, $defender] = self::board();
        $game = self::lifeTop($game, $defender, self::GLORIOSA);
        $card = $game->state->seat($defender)->zone(ZoneKind::Life)->ids()[0];
        $hand = $game->state->seat($defender)->zone(ZoneKind::Hand)->count();

        $asked = self::attack($game, $attacker, self::leader($defender));

        self::assertSame([RequestKind::Trigger, $defender, [$card]], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        self::assertSame(['add_to_hand:' . $card, 'reveal_trigger:' . $card], PlayGames::ids($asked));
        self::assertSame($card, $asked->state->seat($defender)->zone(ZoneKind::Life)->ids()[0], 'on the Life until then');

        $resolving = PlayGames::answer($asked, 'reveal_trigger:' . $card);

        self::assertSame('activate', $resolving->log->facts[$resolving->log->count() - 1]->option);
        self::assertSame(RequestKind::Target, $resolving->state->pending?->kind, 'trash 1 card from the hand');
        self::assertSame($defender, $resolving->state->pending->seat);
        self::assertSame([$card], array_map(
            static fn ($held): string => $held->id,
            $resolving->state->resolution->outside,
        ));
        self::assertArrayNotHasKey($card, $resolving->state->seat($defender)->cardsById(), 'in no zone');
        self::assertSame([], GameStateInvariants::violations($resolving->state));
        self::assertSame($hand + 2, $resolving->state->seat($defender)->zone(ZoneKind::Hand)->count(), 'drawn');
        self::assertSame([['seat' => $defender, 'card' => $card, 'number' => self::GLORIOSA, 'effect' => 'g0',
            'window' => 'trigger', 'status' => 'executed']], self::outcomes($resolving));

        $done = PlayGames::answer($resolving, PlayGames::ids($resolving)[0]);

        self::assertSame($card, $done->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0], '10.1.5.3');
        self::assertSame($hand + 1, $done->state->seat($defender)->zone(ZoneKind::Hand)->count());
        self::assertTrue($done->state->resolution->isEmpty());
        self::assertNull($done->state->battle);
        self::assertSame([RequestKind::Main, $attacker], [$done->state->pending?->kind, $done->state->pending?->seat]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
        $back = SetupGames::referee()->rewind($done, $resolving->log->count());
        self::assertSame(SetupGames::bytes($resolving->state), SetupGames::bytes($back->state));
    }

    /** 10.1.5.2 — « Ajouter à ma main »: the card goes to the hand face down, nothing is revealed, no effect opens. */
    public function test_a_trigger_declined_adds_the_card_to_the_hand(): void
    {
        [$game, $attacker, $defender] = self::board();
        $game = self::lifeTop($game, $defender, self::GLORIOSA);
        $card = $game->state->seat($defender)->zone(ZoneKind::Life)->ids()[0];

        $done = PlayGames::answer(self::attack($game, $attacker, self::leader($defender)), 'add_to_hand:' . $card);

        $fact = $done->log->facts[$done->log->count() - 1];
        self::assertSame(['respond_to_trigger', [$card], 'decline'], [$fact->kind->value, $fact->cards, $fact->option]);
        $hand = $done->state->seat($defender)->zone(ZoneKind::Hand)->cards;
        $last = $hand[count($hand) - 1] ?? null;
        self::assertNotNull($last);
        self::assertSame($card, $last->id);
        self::assertFalse($last->faceUp);
        self::assertTrue($done->state->resolution->isEmpty());
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
    }

    /** A Life card without [Déclenchement] poses no request: it goes to the hand, as before the keywords. */
    public function test_a_life_card_without_trigger_asks_nothing(): void
    {
        [$game, $attacker, $defender] = self::board();
        $game = self::lifeTop($game, $defender, self::YAMATO);

        $done = self::attack($game, $attacker, self::leader($defender));

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(0, self::facts($done, 'respond_to_trigger'));
    }

    /**
     * A [Déclenchement] activated whose effect the engine does not execute (« Activate this card's [On Play] effect »:
     * the [On Play] it activates — « If your Leader is multicolored … » — is read by the AST since E4/5.1.3, its
     * condition `is` `multicolored` not by the engine; `EB05-050`, the card first used here, executes since its reveal
     * has its source, E4/5.1.2): the choice stays the player's, the effect is SKIPPED with its cause — the gap of the
     * effect activated, naming both —, the card follows 10.1.5.3 all the same.
     */
    public function test_a_trigger_the_engine_skips_still_sends_its_card_to_the_trash(): void
    {
        [$game, $attacker, $defender] = self::board();
        $game = self::lifeTop($game, $defender, self::RAYLEIGH);
        $card = $game->state->seat($defender)->zone(ZoneKind::Life)->ids()[0];

        $done = PlayGames::answer(self::attack($game, $attacker, self::leader($defender)), 'reveal_trigger:' . $card);

        self::assertSame(
            [['seat' => $defender, 'card' => $card, 'number' => self::RAYLEIGH, 'effect' => 'g0',
            'window' => 'trigger', 'status' => 'skipped', 'cause' => 'moteur',
            'missing' => 'condition `is` — dans l\'effet activé `t0`', 'node' => 't0.i0.c.c0']],
            self::outcomes($done),
        );
        self::assertSame($card, $done->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
    }

    /** 10.1.3.1 — [Exil]: the Life card taken is trashed instead of added to the hand, its [Déclenchement] not asked. */
    public function test_banish_trashes_the_life_card_without_a_request(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game, $queen] = self::put($game, $attacker, self::QUEEN);
        $game = self::lifeTop($game, $defender, self::GLORIOSA);
        $card = $game->state->seat($defender)->zone(ZoneKind::Life)->ids()[0];
        $hand = $game->state->seat($defender)->zone(ZoneKind::Hand)->ids();

        $done = self::attack($game, $attacker, self::leader($defender), $queen);

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(0, self::facts($done, 'respond_to_trigger'));
        self::assertSame($card, $done->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame($hand, $done->state->seat($defender)->zone(ZoneKind::Hand)->ids());
    }

    /**
     * 10.1.2.1, 7.1.4.1.1.3 — [Double attaque] (granted: no card of the decks carries it in a form the engine reads):
     * two damages, two `trigger` requests one after the other, never a double one.
     */
    public function test_double_attack_deals_two_damages_one_trigger_request_each(): void
    {
        [$game, $attacker, $defender] = self::board();
        $game = self::lifeTop($game, $defender, self::GLORIOSA, 1);
        $game = self::lifeTop($game, $defender, self::GLORIOSA);
        $life = $game->state->seat($defender)->zone(ZoneKind::Life)->ids();
        $game = EffectGames::with($game, self::granted($attacker, self::leader($attacker), 'double_attack'));

        $first = self::attack($game, $attacker, self::leader($defender));
        self::assertSame([RequestKind::Trigger, [$life[0]]], [$first->state->pending?->kind, $first->state->pending?->about]);
        self::assertSame(1, $first->state->battle?->damages, 'one damage still to deal');

        $second = PlayGames::answer($first, 'add_to_hand:' . $life[0]);
        self::assertSame([RequestKind::Trigger, [$life[1]]], [$second->state->pending?->kind, $second->state->pending?->about]);

        $done = PlayGames::answer($second, 'add_to_hand:' . $life[1]);
        self::assertSame(array_slice($life, 2), $done->state->seat($defender)->zone(ZoneKind::Life)->ids());
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
    }

    /** [Double attaque] on a Leader with ONE Life card: the second damage finds no Life, and the game ends (9.2.1.1). */
    public function test_double_attack_on_one_life_card_wins_the_game(): void
    {
        [$game, $attacker, $defender] = self::board();
        $game = ResolveGames::keep($game, $defender, 'life', 1);
        $game = self::lifeTop($game, $defender, self::YAMATO);
        $game = EffectGames::with($game, self::granted($attacker, self::leader($attacker), 'double_attack'));

        $done = self::attack($game, $attacker, self::leader($defender));

        self::assertSame($attacker, $done->state->outcome?->winner);
        self::assertSame(EndCause::LeaderDamagedWithoutLife, $done->state->outcome->cause);
    }

    /**
     * Relevé de la 0.1 — a Character played during the OPPONENT's turn (by a [Déclenchement] « play this card ») does not
     * activate an `[On Play]` restricted to `[Your Turn]`: the executor writes it not activated (8.3.2.4).
     */
    public function test_a_your_turn_on_play_in_the_opponent_s_turn_is_not_activated(): void
    {
        [$game, , $defender] = self::board();
        [$game, $nami] = self::put($game, $defender, self::NAMI);
        $queued = new QueuedEffect($defender, $nami, self::NAMI, 't0', 'on_play');
        $state = StateResolution::replaced($game->state->withPending(null), (new EffectResolution())->queued($queued));

        $after = SetupGames::referee()->start($state)->state;

        self::assertSame([['seat' => $defender, 'card' => $nami, 'number' => self::NAMI, 'effect' => 't0',
            'window' => 'on_play', 'status' => 'not_activated', 'missing' => '8.3.2.4']], array_map(
                static fn ($outcome): array => $outcome->toArray(),
                $after->resolution->outcomes,
            ));
    }

    /** @return array{0: LiveGame, 1: int, 2: int} a real game at turn 3, the seat asked `main`, and the other */
    private static function board(): array
    {
        $game = BattleGames::atTurn(3, self::KAIDO, self::ROBIN, 3);
        $attacker = BattleGames::active($game);

        return [BattleGames::withoutCounters($game, 1 - $attacker), $attacker, 1 - $attacker];
    }

    /**
     * The first card of `$seat`'s deck renamed `$number` and placed in its Character area.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function put(
        LiveGame $game,
        int $seat,
        string $number,
        string $orientation = 'active',
        int $arrived = 0,
    ): array {
        $id = $game->state->seat($seat)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number, $orientation, $arrived) {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $number, 'arrived' => $arrived,
                'state' => $orientation];

            return $data;
        });

        return [$game, $id];
    }

    /** The Life card at `$position` (0, the top) of `$seat` renamed `$number`. */
    private static function lifeTop(LiveGame $game, int $seat, string $number, int $position = 0): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($number, $position): array {
            $data['zones']['life'][$position]['card'] = $number;

            return $data;
        });
    }

    private static function attack(LiveGame $game, int $seat, string $target, ?string $attacker = null): LiveGame
    {
        $declared = PlayGames::answer($game, 'declare_attack:' . ($attacker ?? self::leader($seat)));

        return BattleGames::leaderActionDeclined(PlayGames::answer($declared, 'attack_target:' . $target));
    }

    private static function granted(int $seat, string $card, string $keyword): ActiveEffect
    {
        return new ActiveEffect(
            $seat,
            new Modification(ModifiedValue::Keyword, self::leader($seat), 't0.i0', keyword: $keyword),
            [$card],
            EffectDuration::ThisTurn,
        );
    }

    private static function leader(int $seat): string
    {
        return sprintf('s%d-c00', $seat);
    }

    private static function card(GameState $state, int $seat, string $id): \App\Plugin\OnePieceCardGame\Game\State\CardInstance
    {
        $card = $state->seat($seat)->cardsById()[$id] ?? null;
        self::assertNotNull($card);

        return $card;
    }

    private static function facts(LiveGame $game, string $kind): int
    {
        return count(array_filter($game->log->facts, static fn ($fact): bool => $kind === $fact->kind->value));
    }

    /** @return list<array<string, mixed>> */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(static fn ($outcome): array => $outcome->toArray(), $game->state->resolution->outcomes);
    }
}
