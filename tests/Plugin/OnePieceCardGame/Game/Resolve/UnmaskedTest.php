<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.8 — what the AST of the decks unmasked, on REAL cards of the decks and their REAL artefacts: the event
 * « your opponent attacks » of a declared window (OP16-048), `other_than` with no value — « other than this
 * Character » (OP01-094) —, and the alternative and the request of its branch (OP16-118).
 */
final class UnmaskedTest extends TestCase
{
    private const string BUGGY = 'OP16-048';   // This effect can be activated when your opponent attacks. …
    private const string KAIDO = 'OP01-094';   // [On Play] DON!! −6: … K.O. all Characters other than this Character.
    private const string ACE = 'OP16-118';     // [On Play]/[On K.O.] Look at 5 …; reveal up to 1 [Monkey.D.Luffy] or …
    private const string ROBIN_CHARACTER = 'EB04-018';
    private const string LUFFY = 'OP17-093';   // named Monkey.D.Luffy, no « Whitebeard Pirates » type
    private const string IZO = 'EB01-002';     // type « Whitebeard Pirates »
    private const string OTHER = 'OP14-108';   // neither

    /**
     * 7.1.1.3, 10.2.16.1 — OP16-048 on the field of the ATTACKED seat: its `when` window whose event is « your opponent
     * attacks » opens once the target is chosen, with the [Attaque adverse] of that seat, and is SKIPPED with the
     * question of its « can be activated » (8.1.2 against 8.1.3.1.1). On the field of the ATTACKING seat it never
     * opens. Since ADR 0257 its player is asked whether to activate it (fiche 3.6.10, `DeclaredWindowTest`).
     */
    public function test_your_opponent_attacks_opens_on_the_attacked_side_only_and_asks_its_player(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        [$game, $attacked] = CostGames::onField($game, 1, self::BUGGY);
        [$game, $attacking] = CostGames::onField($game, 0, self::BUGGY);

        $declared = ResolveGames::answer($game, 'declare_attack:s0-c00');
        $aimed = ResolveGames::answer($declared, 'attack_target:s1-c00');

        self::assertSame([RequestKind::Choice, 1, [$attacked]], [$aimed->state->pending?->kind,
            $aimed->state->pending?->seat, $aimed->state->pending?->about], 'the attacking seat\'s copy does not open');
        self::assertSame([$attacked, 't1', WindowEvents::WHEN], [$aimed->state->resolution->current?->effect->card,
            $aimed->state->resolution->current?->effect->effect, $aimed->state->resolution->current?->effect->window]);
        self::assertSame([], $aimed->state->resolution->queue);
        self::assertNotSame($attacking, $attacked);
        self::replayed($aimed);
    }

    /**
     * 8.4.4.3, selector.md — OP01-094 « [On Play] DON!! −6 …: If your Leader has the {Animal Kingdom Pirates} type,
     * K.O. all Characters other than this Character. »: Kaido at turn 9 with ten active DON!!, one of its own
     * Characters and two of the opponent's on the field; done, the three are K.O.'d, Kaido stays.
     */
    public function test_other_than_with_no_value_is_other_than_this_card(): void
    {
        $game = TurnGames::heldTurns(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN), 4);
        [$game, $theirs] = CostGames::onField($game, 1, self::ROBIN_CHARACTER);
        [$game, $theirs2] = CostGames::onField($game, 1, self::ROBIN_CHARACTER);
        [$game, $mine] = CostGames::onField($game, 0, self::ROBIN_CHARACTER);
        [$game, $kaido] = ResolveGames::inHand(FieldGames::allDon($game, 0), 0, self::KAIDO);
        $asked = ResolveGames::play($game, $kaido);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($asked), 'ADR 0251: the action asked');

        $paying = ResolveGames::answer($asked, 'apply_effect');
        $pay = array_values(array_filter(
            ResolveGames::ids($paying),
            static fn (string $id): bool => str_starts_with($id, 'pay_cost:'),
        ));
        $done = ResolveGames::answer($paying, $pay[0]);

        self::assertSame([$kaido], $done->state->seat(0)->zone(ZoneKind::Character)->ids(), 'only this Character');
        self::assertSame([], $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertContains($mine, $done->state->seat(0)->zone(ZoneKind::Trash)->ids());
        foreach ([$theirs, $theirs2] as $id) {
            self::assertContains($id, $done->state->seat(1)->zone(ZoneKind::Trash)->ids());
        }
        self::replayed($done);
    }

    /**
     * 8.4.4 — OP16-118 « [On Play]/[On K.O.] Look at 5 cards from the top of your deck; reveal up to 1 [Monkey.D.Luffy]
     * or up to 1 card with a type including "Whitebeard Pirates" and add it to your hand. Then, place the rest at the
     * bottom of your deck in any order. »: the five looked at, the player asked WHICH BRANCH (`choose_option=0`, `=1`),
     * then that branch's `reveal` among the looked cards — the first by the name alone, any category —, the card added,
     * the rest placed at the bottom in the order chosen. Its own first effect, a permanent the AST does not read, is
     * left out (`WithoutEffectTexts`): in a game it makes `Interference` skip both windows, on the field and at the
     * K.O.
     *
     * @return iterable<string, array{0: int, 1: int}> the branch, and the position of the card it offers
     */
    public static function branches(): iterable
    {
        yield 'Monkey.D.Luffy' => [0, 1];
        yield '« Whitebeard Pirates »' => [1, 2];
    }

    #[DataProvider('branches')]
    public function test_an_alternative_asks_the_branch_then_its_reveal(int $branch, int $position): void
    {
        $referee = DraftRules::referee(SetupGames::corpus(), new WithoutEffectTexts(self::ACE, 't0'));
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $ace] = ResolveGames::inHand($game, 0, self::ACE);
        $game = self::deckTop($game, 0, [self::OTHER, self::LUFFY, self::IZO, self::OTHER, self::OTHER]);
        $looked = array_slice($game->state->seat(0)->zone(ZoneKind::Deck)->ids(), 0, 5);

        $asked = ResolveGames::play($game, $ace, $referee);

        self::assertSame([RequestKind::Choice, 0, [$ace]], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        self::assertSame($looked, $asked->state->resolution->current?->designated['t1.i0.target']);
        self::assertSame(['choose_option=0', 'choose_option=1'], ResolveGames::ids($asked, $referee));
        $revealing = ResolveGames::answer($asked, 'choose_option=' . $branch, $referee);
        $offered = ['choose_nothing', 'choose_target:' . $looked[$position]];
        self::assertSame($offered, ResolveGames::ids($revealing, $referee));

        $ordering = ResolveGames::answer($revealing, 'choose_target:' . $looked[$position], $referee);

        self::assertContains($looked[$position], $ordering->state->seat(0)->zone(ZoneKind::Hand)->ids());
        $rest = array_values(array_diff($looked, [$looked[$position]]));
        self::assertSame($rest, ResolveGames::arrangements($ordering, $referee)[0]->candidates, 'four left to order');
        $done = ResolveGames::answer($ordering, 'place_in_order:' . implode(',', $rest), $referee);
        self::assertSame($rest, array_slice($done->state->seat(0)->zone(ZoneKind::Deck)->ids(), -4));
        $fact = $done->log->facts[$done->log->count() - 3]->toArray();
        self::assertSame(['respond_to_effect', 'o' . $branch], [$fact['kind'], $fact['option'] ?? null]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes($referee->replay($done->log)));
    }

    /**
     * OP16-118 in a game: its permanent « The counter of … becomes +2000 » is read by the AST since E4/5.1.3 (schema
     * 1.7) — no longer an unread permanent that skips the search, cause `ast`. The search executes; the permanent is
     * the engine's gap, named on the card, never applied.
     */
    public function test_ace_in_a_game_searches_its_permanent_named_by_the_engine(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $ace] = ResolveGames::inHand($game, 0, self::ACE);

        $played = ResolveGames::play($game, $ace);

        $outcome = $played->state->resolution->outcomes[0] ?? null;
        self::assertSame(['t1', EffectOutcome::EXECUTED], [$outcome?->effect, $outcome?->status]);
        $gap = (new EffectCheck(FieldGames::readers()->conditions, new EffectActivation(new ArtefactFiles())))
            ->gap((new ArtefactFiles())->effects(self::ACE)[0]);
        self::assertSame(EffectOutcome::CAUSE_ENGINE, $gap?->cause);
    }

    /** The alternative read: both branches executable, so the effect is (fiche 3.6.7 left the request as its gap). */
    public function test_an_alternative_whose_branches_are_executable_is_no_gap(): void
    {
        $check = new EffectCheck(FieldGames::readers()->conditions, new EffectActivation(new ArtefactFiles()));
        foreach ((new ArtefactFiles())->effects(self::ACE) as $effect) {
            if ('t1' === $effect->id()) {
                self::assertNull($check->gap($effect));
            }
        }
    }

    private static function replayed(LiveGame $game): void
    {
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes(SetupGames::referee()->replay($game->log)));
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
}
