<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyAnswer;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;
use App\Plugin\OnePieceCardGame\Game\Policy\SeatPolicy;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;

/**
 * A CPU seat answers its request, ONE fact long (one-piece E5/4.4) — the loop of `Run/DraftGame`, cut at the fact.
 *
 * <a id="un-geste"></a>
 * **A CPU pays in one gesture, inside the request** (ADR 0224): its play opens the payment buffer, the buffer's `pay`
 * request is asked of the same seat, and the policy answers it (`pay_cost` or declining) with the same chance, until a
 * fact is recorded. The buffer never outlives this call. A play declined records nothing and leaves the game as it
 * was: the seat is asked again, and answers again, in the same call — what the Draft does between two of its answers.
 *
 * **The offer a CPU sees is `CpuAnswers::of()`**, the engine's offer without the gestures of the buffer, as in the
 * Draft; an offer left with nothing a CPU may answer, an answer of its own offer refused, or an exception of the engine
 * is a defect, refused with the engine's own words (`engine_defect`), never retried.
 *
 * <a id="face-a-un-humain"></a>
 * **Who holds the opposing seat is told by the caller** (`$againstCpu`, read from the session's seats by
 * `OnePieceSessionAdvance`): a CPU resets the count of the turns passed at the limit against a CPU only (ADR 0481,
 * point 2; `Game/Policy/CpuAnswers#face-a-un-humain`) — the seat's controller never enters `Game/` (ADR 0065).
 */
final class OnePieceCpuAnswer
{
    /** More answers than any request of the 70 measured games asked before its fact (`bufferAnswers`, fiche 5.1). */
    private const int LIMIT = 256;

    /** @throws SessionActionRefusedException */
    public static function answer(
        Referee $referee,
        LiveGame $game,
        Offer $offer,
        SeatPolicy $policy,
        PolicyChance $chance,
        bool $againstCpu,
    ): OnePieceCpuDecision {
        $seat = $offer->request->seat;
        $answers = [];
        for ($asked = 0; $asked < self::LIMIT; ++$asked) {
            $cpu = CpuAnswers::of($offer) ?? throw self::defect(sprintf(
                'The `%s` request offers no answer but gestures of the buffer, which a CPU seat never makes.',
                $offer->request->kind->value,
            ), $offer->request->kind->rule());
            // ADR 0469, 0481: taken at once at the limit and against a CPU only, never drawn
            $reset = CpuAnswers::atTheLimit($offer, IdleTurns::passed($game->state), $againstCpu);
            $chosen = null === $reset ? $policy->choose($cpu, $chance) : new PolicyAnswer($reset, $chance);
            $chance = $chosen->chance;
            $answers[] = $chosen->actionId;
            $game = self::ruled($referee, $game, $seat, $chosen->actionId);
            if (0 < $game->log->count()) {
                return new OnePieceCpuDecision($game, $answers, $chance);
            }
            $offer = self::offer($referee, $game);
        }

        throw self::defect(sprintf('Seat %d answered %d times without a fact.', $seat, self::LIMIT), 'ADR 0224');
    }

    /** @throws SessionActionRefusedException */
    private static function ruled(Referee $referee, LiveGame $game, int $seat, string $actionId): LiveGame
    {
        try {
            $ruling = $referee->answer($game, $seat, $actionId);
        } catch (\LogicException|\RuntimeException $exception) {
            throw self::defect(sprintf('%s answering "%s": %s', $exception::class, $actionId, $exception->getMessage()));
        }
        if (null === $ruling->verdict->action) {
            throw self::defect(sprintf(
                'The referee refused "%s", an action of its own offer: %s',
                $actionId,
                (string) $ruling->verdict->reason,
            ), (string) $ruling->verdict->rule);
        }

        return $ruling->game;
    }

    /** @throws SessionActionRefusedException */
    private static function offer(Referee $referee, LiveGame $game): Offer
    {
        return $referee->offer($game) ?? throw self::defect('No request is pending after an answer without a fact.');
    }

    private static function defect(string $message, string $rule = 'ADR 0364'): SessionActionRefusedException
    {
        return new SessionActionRefusedException($message, $rule, OnePieceRefusal::EngineDefect->value);
    }
}
