<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.10, ADR 0257 — « [Once Per Turn] This effect can be activated when your opponent attacks. Up to 1 of your
 * [Prisoner of Impel Down] cards gains [Blocker] during this turn. » (OP16-048, Buggy), on REAL cards and their REAL
 * artefacts: at each attack of the opponent, its player is ASKED by the `choice` of an optional action (8.1.2) —
 * declined, not activated and its `[Once Per Turn]` not spent, asked again at the next attack of the same turn; done,
 * spent, and the [Blocker] it gives serves at the Block step of THAT attack (7.1.1.3, then 7.1.2: the window opens
 * before the Block step). Once spent, no more asking that turn (10.2.13.3).
 *
 * The Prisoner of Impel Down (OP16-042) prints one rule text the AST does not read (« Under the rules of this game,
 * you may have any number of this card in your deck. », `resolved: false`): on the field, `Interference` skips every
 * effect of the field with cause `ast` — in a game, Buggy's included (the last test). The first test leaves that one
 * text out (`WithoutEffectTexts`), so that Buggy's effect is read as the compiler wrote it.
 */
final class DeclaredWindowTest extends TestCase
{
    private const string BUGGY = 'OP16-048';
    private const string PRISONER = 'OP16-042';   // « Prisoner of Impel Down », no [Blocker] printed
    private const string CHARACTER = 'OP16-042';  // the attackers of seat 0: any Character that can attack
    private const string VANILLA = 'EB01-018';    // no text, 7000 power or more: K.O.'s Buggy (6000) in battle

    public function test_declined_then_activated_on_the_next_attack_and_its_blocker_blocks_that_attack(): void
    {
        $referee = DraftRules::referee(SetupGames::corpus(), new WithoutEffectTexts(self::PRISONER, 't0'));
        [$game, $buggy, $prisoner, $first, $second] = self::board();

        // The first attack: asked, declined — not activated by 8.1.2, nothing retained.
        $asked = self::attack($game, 's0-c00', $referee);
        self::assertSame([RequestKind::Choice, 1, [$buggy]], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($asked, $referee));
        $declined = ResolveGames::answer($asked, 'decline_effect', $referee);
        self::assertSame([[$buggy, 't1', EffectOutcome::NOT_ACTIVATED, '8.1.2']], self::outcomes($declined));
        self::assertSame([], $declined->state->resolution->activated, '10.2.13.1: a declined effect is not spent');
        self::assertNotContains('block:' . $prisoner, self::blockIds($declined, $referee), 'no [Blocker] given');
        $after = self::battleEnds($declined, $referee);

        // The second attack of the same turn: asked again, done — the Prisoner chosen, [Blocker] for the turn.
        $again = self::attack($after, $first, $referee);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($again, $referee), 'asked again');
        $applied = ResolveGames::answer($again, 'apply_effect', $referee);
        self::assertSame([['card' => $buggy, 'effect' => 't1']], $applied->state->resolution->activated);
        self::assertSame(['choose_nothing', 'choose_target:' . $prisoner], ResolveGames::ids($applied, $referee));
        $given = ResolveGames::answer($applied, 'choose_target:' . $prisoner, $referee);
        self::assertSame(RequestKind::Block, $given->state->pending?->kind, '7.1.2 follows the window it opened');
        self::assertContains('block:' . $prisoner, ResolveGames::ids($given, $referee));
        $blocked = ResolveGames::answer($given, 'block:' . $prisoner, $referee);
        self::assertSame($prisoner, $blocked->state->battle?->target, '10.1.4.1: the blocker takes its place');
        $after = self::battleEnds($blocked, $referee);

        // The third attack: spent this turn — not activated by 10.2.13.3, no request.
        $third = self::attack($after, $second, $referee);
        self::assertNotSame(RequestKind::Choice, $third->state->pending?->kind);
        self::assertSame([[$buggy, 't1', EffectOutcome::NOT_ACTIVATED, '10.2.13.3']], self::outcomes($third));
        self::assertSame(SetupGames::bytes($third->state), SetupGames::bytes($referee->replay($third->log)));
    }

    /**
     * E5-8 — the check comes BEFORE the request: the Prisoner's rule text, unread by the AST, is on the field;
     * `Interference` cannot evaluate it and skips Buggy's effect with cause `ast`, and nothing is asked.
     */
    public function test_an_effect_the_engine_would_skip_is_not_asked(): void
    {
        [$game, $buggy] = self::board();

        $attacked = self::attack($game, 's0-c00', SetupGames::referee());

        self::assertNotSame(RequestKind::Choice, $attacked->state->pending?->kind);
        $outcome = array_values(array_filter(
            $attacked->state->resolution->outcomes,
            static fn (EffectOutcome $outcome): bool => $buggy === $outcome->card,
        ))[0] ?? null;
        self::assertSame([EffectOutcome::SKIPPED, 'ast'], [$outcome?->status, $outcome?->cause]);
    }

    /**
     * 10.2.13.4 — the card left the field: what it activated is forgotten. Buggy, rested, its `[Once Per Turn]` effect
     * activated at the attack declared on it, is K.O.'d in that battle: the K.O. (`Resolve/KnockOut`, the one place a
     * K.O. by battle — `DamageStep` — and by effect — `FieldVerbs` — moves the card) must keep the resolution the move
     * purged. It re-installed the one read BEFORE the move, the activation of a card in the trash remembered (fiche
     * E4/5.1.5: the invariant broke in the 70 games once `OP16-001` gave [Rush] to an attacker).
     */
    public function test_a_card_knocked_out_after_its_once_per_turn_effect_forgets_it(): void
    {
        $referee = DraftRules::referee(SetupGames::corpus(), new WithoutEffectTexts(self::PRISONER, 't0'));
        [$game, $buggy] = self::board();
        [$game, $attacker] = CostGames::onField($game, 0, self::VANILLA);
        $game = PlayGames::arranged($game, 1, static function (array $data) use ($buggy): array {
            foreach ($data['zones']['character'] as $k => $card) {
                $data['zones']['character'][$k]['state'] = $buggy === $card['id'] ? 'rested' : $card['state'];
            }

            return $data;
        });

        $declared = ResolveGames::answer($game, 'declare_attack:' . $attacker, $referee);
        $asked = ResolveGames::answer($declared, 'attack_target:' . $buggy, $referee);
        $applied = ResolveGames::answer($asked, 'apply_effect', $referee);
        self::assertSame([['card' => $buggy, 'effect' => 't1']], $applied->state->resolution->activated);
        $after = self::battleEnds(ResolveGames::answer($applied, 'choose_nothing', $referee), $referee);

        self::assertContains($buggy, $after->state->seat(1)->zone(ZoneKind::Trash)->ids(), 'K.O.\'d in battle');
        self::assertSame([], $after->state->resolution->activated, '10.2.13.4: forgotten with the card');
        self::assertSame([], GameStateInvariants::violations($after->state));
    }

    /** @return array{0: LiveGame, 1: string, 2: string, 3: string, 4: string} */
    private static function board(): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        [$game, $buggy] = CostGames::onField($game, 1, self::BUGGY);
        [$game, $prisoner] = CostGames::onField($game, 1, self::PRISONER);
        [$game, $first] = CostGames::onField($game, 0, self::CHARACTER);
        [$game, $second] = CostGames::onField($game, 0, self::CHARACTER);

        return [$game, $buggy, $prisoner, $first, $second];
    }

    /** The attack of `$attacker` on the opponent's Leader declared and aimed. */
    private static function attack(LiveGame $game, string $attacker, Referee $referee): LiveGame
    {
        $declared = ResolveGames::answer($game, 'declare_attack:' . $attacker, $referee);

        return ResolveGames::answer($declared, 'attack_target:s1-c00', $referee);
    }

    /** The battle ended by refusing what the defender is asked, until the active player's Main phase is back. */
    private static function battleEnds(LiveGame $game, Referee $referee): LiveGame
    {
        while (RequestKind::Main !== $game->state->pending?->kind) {
            $refusal = match ($game->state->pending?->kind) {
                RequestKind::Block => 'no_block',
                RequestKind::Counter => 'no_counter',
                RequestKind::Trigger => 'add_to_hand:' . ($game->state->pending->about[0] ?? ''),
                default => null,
            };
            self::assertNotNull($refusal, 'a battle asks only to block, to counter, or a [Trigger]');
            $game = ResolveGames::answer($game, $refusal, $referee);
        }

        return $game;
    }

    /** @return list<string> the block answers offered, or none when the Block step is not asked */
    private static function blockIds(LiveGame $game, Referee $referee): array
    {
        return RequestKind::Block === $game->state->pending?->kind ? ResolveGames::ids($game, $referee) : [];
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string|null}> */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->card, $outcome->effect, $outcome->status,
                $outcome->missing],
            array_values(array_filter(
                $game->state->resolution->outcomes,
                static fn (EffectOutcome $outcome): bool => self::BUGGY === $outcome->number,
            )),
        );
    }
}
