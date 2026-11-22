<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.16, ADR 0294 — the symbol ① before an AUTOMATIC effect is an optional cost: OP01-093 « [On Play] ① (You
 * may rest the specified number of DON!! cards in your cost area.): Add up to 1 DON!! card from your DON!! deck and rest
 * it. » The player is asked (pay or not), then pays; with no active DON!!, nothing is asked (8.3.1.3).
 */
final class RestSymbolTest extends TestCase
{
    public function test_the_symbol_one_is_asked_then_paid_by_resting_a_don(): void
    {
        [$asked, $card] = $this->asked();
        $active = count($asked->state->seat(0)->donsIn(DonState::Active));
        $inDeck = count($asked->state->seat(0)->donsIn(DonState::Deck));

        $paying = ResolveGames::answer($asked, 'apply_effect');
        $offer = SetupGames::referee()->offer($paying);
        self::assertNotNull($offer);
        self::assertSame([RequestKind::Pay, 1, 0], [$offer->request->kind, $paying->buffer->dueRest,
            $paying->buffer->dueReturn], 'the ① paid by resting one DON!! (8.3.1.5)');
        $pays = array_values(array_filter(
            array_map(static fn ($action): string => $action->id, CpuAnswers::of($offer)->actions ?? []),
            static fn (string $id): bool => str_starts_with($id, 'pay_cost'),
        ));
        $done = ResolveGames::answer($paying, $pays[0] ?? 'pay_cost');
        if (RequestKind::Target === $done->state->pending?->kind) { // « up to 1 »: the player chooses
            $ids = ResolveGames::ids($done);
            $done = ResolveGames::answer($done, $ids[count($ids) - 1]);
        }

        $fact = $done->log->facts[1]->toArray();
        self::assertSame(['respond_to_effect', 'apply', 1], [$fact['kind'], $fact['option'] ?? null,
            $fact['payment']['rest'] ?? null]);
        self::assertCount($active - 1, $done->state->seat(0)->donsIn(DonState::Active), 'one rested, none added active');
        self::assertCount($inDeck - 1, $done->state->seat(0)->donsIn(DonState::Deck), 'one added from the DON!! deck');
        $added = $done->log->facts[2]->cards[0] ?? '';
        $rested = array_map(static fn ($don): string => $don->id, $done->state->seat(0)->donsIn(DonState::Rested));
        self::assertContains($added, $rested, 'the DON!! added, rested');
        self::assertSame(RequestKind::Main, $done->state->pending?->kind, 'executed in full');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    public function test_declined_the_effect_is_not_activated(): void
    {
        [$asked, $card] = $this->asked();

        $declined = ResolveGames::answer($asked, 'decline_effect');

        self::assertSame([EffectOutcome::NOT_ACTIVATED, '8.3.1.4'], [$this->outcome($declined, $card)?->status,
            $this->outcome($declined, $card)?->missing]);
        self::assertSame($asked->state->seat(0)->dons, $declined->state->seat(0)->dons, 'nothing rested, nothing added');
    }

    public function test_with_no_active_don_nothing_is_asked(): void
    {
        [$asked, $card] = $this->asked();
        $declined = ResolveGames::answer($asked, 'decline_effect');
        $rested = PlayGames::arranged($declined, 0, static function (array $data): array {
            foreach (array_keys($data['don']) as $index) {
                if ('active' === $data['don'][$index]['state']) {
                    $data['don'][$index]['state'] = 'rested';
                }
            }

            return $data;
        })->state;
        $opened = StateResolution::replaced(
            $rested->withPending(null),
            $rested->resolution->queued(new QueuedEffect(0, $card, 'OP01-093', 't0', 'on_play')),
        );

        $unpayable = SetupGames::referee()->start($opened);

        self::assertSame(RequestKind::Main, $unpayable->state->pending?->kind, 'no request (8.3.1.3)');
        $outcomes = $unpayable->state->resolution->outcomes;
        self::assertSame([EffectOutcome::NOT_ACTIVATED, '8.3.1.3'], [$outcomes[count($outcomes) - 1]->status,
            $outcomes[count($outcomes) - 1]->missing]);
    }

    /** @return array{0: LiveGame, 1: string} OP01-093 played by seat 0 (Kaido) at turn 5, its `[On Play]` asking */
    private function asked(): array
    {
        [$game, $card] = ResolveGames::inHand(
            ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN),
            0,
            'OP01-093',
        );
        $asked = ResolveGames::play($game, $card);

        self::assertSame([RequestKind::Choice, 0, [$card]], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($asked), 'pay the ① or not');

        return [$asked, $card];
    }

    private function outcome(LiveGame $game, string $card): ?EffectOutcome
    {
        foreach ($game->state->resolution->outcomes as $outcome) {
            if ($outcome->card === $card && 'on_play' === $outcome->window) {
                return $outcome;
            }
        }

        return null;
    }
}
