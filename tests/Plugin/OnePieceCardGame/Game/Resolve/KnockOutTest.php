<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoProtections;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.4 — the K.O. and the windows it opens (10.2.1, 10.2.17, 8.1.3.1.1), on REAL cards of the decks: an
 * `[On K.O.]` by a battle and by an effect, resolved from the trash before the End of the battle; « When one of your
 * Characters … is K.O.'d »; what is NOT a K.O. (10.2.1.3).
 */
final class KnockOutTest extends TestCase
{
    /**
     * OP09-083 Van Augur « [On K.O.] Draw 1 card. » K.O.'d in a battle (7.1.4.1.2): the card is on top of its trash,
     * its owner draws 1 — the effect activated on the field, resolved while the card is in the trash (10.2.17.1).
     * Robin's « When one of YOUR Characters … is K.O.'d » does not open for an opposing Character.
     */
    public function test_an_on_ko_opened_by_a_battle_resolves_from_the_trash(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        [$game, $augur] = FieldGames::place($game, 1, 'OP09-083', 'rested');
        $game = BattleGames::withoutCounters($game, 1);
        [$game] = FieldGames::give($game, 0, 's0-c00'); // 6000 against 6000: the attacker wins (7.1.4.1)

        $done = BattleGames::attack($game, 's0-c00', $augur);

        $side = $done->state->seat(1);
        self::assertSame($augur, $side->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(1, $side->zone(ZoneKind::Hand)->count(), 'its owner drew 1');
        self::assertSame(
            [['OP09-083', 'on_ko', EffectOutcome::EXECUTED]],
            self::outcomes($done),
            'no `when` of Robin: the K.O.\'d Character is not one of hers',
        );
        self::assertNull($done->state->battle);
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * PRB02-015 Shiryu « [On K.O.] If your Leader has the {Blackbeard Pirates} type, K.O. up to 1 of your opponent's
     * Characters with a base cost of 4 or less. » K.O.'d in a battle: its effect asks its owner while the battle stands
     * at its End, not yet ended (8.6.2, 7.1.5). The Character it K.O.s — Ripley, <Wisdom>, no [Blocker] — opens
     * EB05-010 Robin's « [Once Per Turn] When one of your Characters with the <Wisdom> attribute and without [Blocker]
     * is K.O.'d, add up to 1 card from the top of your deck to the top of your Life cards. » (a K.O. by an EFFECT).
     */
    public function test_an_on_ko_by_battle_then_a_ko_by_effect_opens_when_one_of_your_characters_is_ko(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        [$game, $shiryu] = FieldGames::place($game, 1, 'PRB02-015', 'rested');
        [$game, $ripley] = FieldGames::place($game, 0, 'EB05-047');
        $game = BattleGames::withoutCounters($game, 1);
        $life = $game->state->seat(0)->zone(ZoneKind::Life)->count();

        $asked = ResolveGames::answer(ResolveGames::answer($game, 'declare_attack:s0-c00'), 'attack_target:' . $shiryu);

        self::assertSame($shiryu, $asked->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(RequestKind::Target, $asked->state->pending?->kind);
        self::assertSame(1, $asked->state->pending->seat, 'the player of the [On K.O.] chooses');
        self::assertSame(BattleStep::End, $asked->state->battle?->step, 'resolved before the End of the battle');
        self::assertSame(['choose_nothing', 'choose_target:' . $ripley], ResolveGames::ids($asked));

        $robin = ResolveGames::answer($asked, 'choose_target:' . $ripley);
        self::assertSame($ripley, $robin->state->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(RequestKind::Target, $robin->state->pending?->kind);
        self::assertSame(0, $robin->state->pending->seat, 'Robin\'s effect, her player chooses');
        $top = $robin->state->seat(0)->zone(ZoneKind::Deck)->ids()[0];

        $done = ResolveGames::answer($robin, 'choose_target:' . $top);
        self::assertSame($life + 1, $done->state->seat(0)->zone(ZoneKind::Life)->count());
        self::assertSame($top, $done->state->seat(0)->zone(ZoneKind::Life)->ids()[0], 'on top of the Life');
        self::assertNull($done->state->battle);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * EB05-010 Robin's window reads its subject on the K.O.'d Character as it was on the field: ST27-005 Teach
     * « [Activate: Main] You may rest this Character: K.O. up to 1 Character with a cost of 3 or less. » on EB05-050
     * Atlas (<Wisdom>, no [Blocker]) opens it — a K.O. by the OPPONENT's effect, no cause printed —; on OP17-016 Rakuyo
     * (<Strike>), one of hers too, it does not.
     */
    public function test_when_ko_reads_the_subject_as_it_was_on_the_field(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);
        [$game, $teach] = FieldGames::place($game, 0, 'ST27-005');
        [$game, $atlas] = FieldGames::place($game, 1, 'EB05-050');
        [$game, $rakuyo] = FieldGames::place($game, 1, 'OP17-016');

        $asked = ResolveGames::answer($game, 'activate_effect:' . $teach . '=0');
        $wisdom = ResolveGames::answer($asked, 'choose_target:' . $atlas);
        self::assertSame($atlas, $wisdom->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(1, $wisdom->state->pending?->seat, 'Robin\'s window opened: she is asked');
        self::assertSame(RequestKind::Target, $wisdom->state->pending->kind);

        $other = ResolveGames::answer($asked, 'choose_target:' . $rakuyo);
        self::assertSame($rakuyo, $other->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(RequestKind::Main, $other->state->pending?->kind, 'no window: not <Wisdom>');
        self::assertSame(0, $other->state->pending->seat);
    }

    /**
     * EB04-031 King « If this Character would be K.O.'d, you may return 1 DON!! card from your field to your DON!! deck
     * instead. » — a replacement of a battle K.O. the engine does not read (fiche 3.6.5): the battle still K.O.s King,
     * and the replacement is written as SKIPPED, named, so that the trace counts it. Another Character of the same side
     * K.O.'d in battle is not « this Character »: nothing is written.
     */
    public function test_a_battle_ko_a_card_in_play_may_replace_is_counted_not_changed(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $king] = FieldGames::place($game, 1, 'EB04-031', 'rested');
        [$game, $rakuyo] = FieldGames::place($game, 1, 'OP17-016', 'rested');
        $game = BattleGames::withoutCounters($game, 1);
        [$game] = FieldGames::give($game, 0, 's0-c00');
        [$game] = FieldGames::give($game, 0, 's0-c00'); // 7000 against 7000

        $done = BattleGames::attack($game, 's0-c00', $king);
        self::assertSame($king, $done->state->seat(1)->zone(ZoneKind::Trash)->ids()[0], 'the battle is not changed');
        $unread = array_values(array_filter(
            $done->state->resolution->outcomes,
            static fn (EffectOutcome $outcome): bool => 'EB04-031' === $outcome->number,
        ));
        self::assertCount(1, $unread);
        self::assertSame(['t0', 'replacement', EffectOutcome::SKIPPED, KoProtections::MISSING], [$unread[0]->effect,
            $unread[0]->window, $unread[0]->status, $unread[0]->missing]);

        $other = BattleGames::attack($game, 's0-c00', $rakuyo);
        self::assertSame($rakuyo, $other->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertNotContains('EB04-031', array_column(self::outcomes($other), 0), 'not « this Character »');
    }

    /**
     * A K.O. by an EFFECT opens `[On K.O.]` too: ST27-005 Teach « K.O. up to 1 Character with a cost of 3 or less »
     * (no owner: both fields) on its own OP09-090 Doc Q « [On K.O.] Draw 1 card. » — Doc Q to the trash, its owner
     * draws 1 once Teach's effect has resolved (8.6.3).
     */
    public function test_an_on_ko_opened_by_an_effect(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);
        [$game, $teach] = FieldGames::place($game, 0, 'ST27-005');
        [$game, $docQ] = FieldGames::place($game, 0, 'OP09-090');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $asked = ResolveGames::answer($game, 'activate_effect:' . $teach . '=0');
        self::assertSame(['choose_nothing', 'choose_target:' . $docQ], ResolveGames::ids($asked));
        $done = ResolveGames::answer($asked, 'choose_target:' . $docQ);

        self::assertSame($docQ, $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame($hand + 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count(), 'Doc Q\'s owner drew 1');
        self::assertContains(['OP09-090', 'on_ko', EffectOutcome::EXECUTED], self::outcomes($done));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * 10.2.1.3, 3.7.6.1 — a Character trashed for a sixth one is not « mise KO »: OP09-083 Van Augur goes to the trash,
     * its `[On K.O.]` does not open, nothing is drawn.
     */
    public function test_a_character_trashed_for_a_sixth_opens_no_on_ko(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);
        [$game, $augur] = FieldGames::place($game, 0, 'OP09-083');
        foreach (['OP09-086', 'OP09-086', 'OP11-083', 'OP11-083'] as $number) {
            [$game] = FieldGames::place($game, 0, $number);
        }
        [$game, $docQ] = ResolveGames::inHand($game, 0, 'OP09-090');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $asked = ResolveGames::play($game, $docQ);
        self::assertSame(RequestKind::DiscardCharacter, $asked->state->pending?->kind);
        $done = ResolveGames::answer($asked, 'discard_character:' . $augur);

        self::assertSame($augur, $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        $after = $done->state->seat(0)->zone(ZoneKind::Hand)->count();
        self::assertSame($hand - 1, $after, 'Doc Q played, nothing drawn');
        self::assertNotContains('on_ko', array_column(self::outcomes($done), 1));
    }

    /**
     * 10.2.1.3 — a Character trashed by a COST is not « mise KO ». OP09-089 « [Activate: Main] You may trash 1 card
     * from your hand and trash this Character: … » is the decks' one Character a cost trashes, and it prints no
     * `[On K.O.]`: its text is given Van Augur's « [On K.O.] Draw 1 card. » (a replaced text — no card of the decks
     * carries both), and paying the cost opens nothing.
     */
    public function test_a_character_trashed_by_a_cost_opens_no_on_ko(): void
    {
        $referee = DraftRules::referee(SetupGames::corpus(), self::withOnKo('OP09-089'));
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);
        [$game, $jesus] = FieldGames::place($game, 0, 'OP09-089');

        $activated = ResolveGames::answer($game, 'activate_effect:' . $jesus . '=0', $referee);
        while (RequestKind::Target === ResolveGames::offerKind($activated, $referee)) {
            $activated = ResolveGames::answer($activated, ResolveGames::ids($activated, $referee)[1], $referee);
        }
        if (RequestKind::Pay === ResolveGames::offerKind($activated, $referee)) {
            $activated = ResolveGames::answer($activated, 'pay_cost', $referee);
        }

        self::assertContains($jesus, $activated->state->seat(0)->zone(ZoneKind::Trash)->ids());
        self::assertNotContains('on_ko', array_column(self::outcomes($activated), 1));
        self::assertSame([], GameStateInvariants::violations($activated->state));
    }

    /** @return list<array{0: string, 1: string, 2: string}> number, window and status of the last fact's outcomes */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->number, $outcome->window, $outcome->status],
            $game->state->resolution->outcomes,
        );
    }

    /** The real artefacts, `$number` given OP09-083's `[On K.O.]` as one more effect. */
    private static function withOnKo(string $number): CompiledTexts
    {
        return new class ($number) implements CompiledTexts {
            private CompiledTexts $texts;

            public function __construct(private string $number)
            {
                $this->texts = new ArtefactFiles();
            }

            public function windows(string $number): array
            {
                return $this->texts->windows($number);
            }

            public function effects(string $number): array
            {
                $effects = $this->texts->effects($number);
                if ($number !== $this->number) {
                    return $effects;
                }
                foreach ($this->texts->effects('OP09-083') as $effect) {
                    if ($effect->opensOn('on_ko')) {
                        $data = $effect->node->data;
                        $data['id'] = 't9';
                        $effects[] = new CompiledEffect($number, CompiledEffect::TEXT, new Node($data));
                    }
                }

                return $effects;
            }
        };
    }
}
