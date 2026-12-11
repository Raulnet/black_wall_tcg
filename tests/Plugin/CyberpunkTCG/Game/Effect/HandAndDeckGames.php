<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The games of the verbs of the hand and the deck — cyberpunk E8/2.14: the instructions of `unit-0-play` written as
 * the CardAst prints them, the requests they ask answered as written, the rest by `baseline`.
 */
final class HandAndDeckGames
{
    /** @param list<string> $cards seat 0's deck, from the top, each `s0-m{21+i}` of the slug given */
    public static function deck(GameState $state, array $cards): GameState
    {
        $deck = [];
        foreach ($cards as $i => $card) {
            $deck[] = new CardInstance(sprintf('s0-m%d', 21 + $i), $card, 0);
        }

        return $state->withSeat($state->seat(0)->withCards(ZoneKind::Deck, $deck));
    }

    /**
     * Plays `unit-0-play`, then every step until the Main Phase is open again, each request answered by the first
     * action of `$answers` the offer holds — else by `baseline`.
     *
     * @param list<string> $answers
     *
     * @return array{GameState, list<array{int, string, list<string>}>} the state at rest, and each request: the seat
     *                                                                  asked, the answer, the actions offered
     */
    public static function run(Referee $referee, GameState $state, array $answers = []): array
    {
        $state = EffectGames::play($referee, $state)->state;
        $asked = [];
        for ($guard = 0; $guard < 20; ++$guard) {
            $state = $referee->settle($state)->state;
            if (null !== $state->result || RequestKind::MainPhase === $state->request?->kind) {
                break;
            }
            $offer = $referee->offer($state);
            if (null === $offer || null === $state->request) {
                break;
            }
            $ids = array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
            $chosen = array_values(array_intersect($answers, $ids))[0]
                ?? CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
            $asked[] = [$state->request->seat, $chosen, $ids];
            $state = $referee->answer($state, $state->request->seat, $chosen)->state;
        }

        return [$state, $asked];
    }

    /** @return list<string> */
    public static function zone(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }
}
