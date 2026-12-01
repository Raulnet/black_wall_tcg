<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Declared\DeclarationRefused;
use App\Plugin\OnePieceCardGame\Game\Declared\Undeclared;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;

/**
 * The policy of a CPU seat whose answers are declared (one-piece E5/5.4, ADR 0495, point 4): it draws nothing, it
 * answers the next identifier of its declaration (`Declared/Declaration#les-reponses`). Its rank is the counter of the
 * seat's policy chance (`PolicyChance::$picks`, written into the state by `State/StatePolicy`), one per `choose()`:
 * a state taken back by a rewind resumes the declaration at the answer it had reached.
 *
 * <a id="juge"></a>
 * **A declared answer is judged by the offer it is handed, as a human's** (`Offer::judge()`): an identifier it does not
 * hold THROWS `DeclarationRefused` with the offer's rule and reason; an answer past the declaration THROWS
 * `Undeclared` (point 2: a declared game is declared for ever). The offer is the CPU's
 * ({@see CpuAnswers::declared()}): no gesture of the buffer — a CPU pays in one gesture —, and the reset of the turns
 * passed kept, a declared answer like any other (point 5).
 *
 * Built by `Service/GameSetup/OnePieceDeclaredGames` alone, in the `test` environment alone (point 3).
 */
#[Draft]
final readonly class DeclaredAnswers implements SeatPolicy
{
    /** @param list<string> $answers by rank */
    public function __construct(
        private int $seat,
        private array $answers,
    ) {
    }

    public function name(): PolicyName
    {
        return PolicyName::Declared;
    }

    public function choose(Offer $offer, PolicyChance $chance): PolicyAnswer
    {
        $rank = $chance->picks;
        if ($this->seat !== $chance->seat) {
            throw new \LogicException(sprintf('Seat %d\'s answers asked for seat %d.', $this->seat, $chance->seat));
        }
        $answer = $this->answers[$rank] ?? throw Undeclared::answer($this->seat, $rank);
        $verdict = $offer->judge($offer->request->seat, $answer);
        if (null === $verdict->action) {
            throw new DeclarationRefused(sprintf(
                'Answer %d of seat %d, "%s", is refused: %s',
                $rank,
                $this->seat,
                $answer,
                (string) $verdict->reason,
            ), (string) $verdict->rule);
        }

        return new PolicyAnswer($answer, new PolicyChance($chance->seed, $chance->seat, $rank + 1));
    }
}
