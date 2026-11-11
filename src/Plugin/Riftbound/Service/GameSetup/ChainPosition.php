<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Evaluation\Term;
use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\ModeParameters;

/**
 * **La position que l'arbitre décide, telle que `ChainViewFactory` la tient** (task E3/3.6) — un objet de l'ARBITRE,
 * jamais de la vue : il porte le plateau et la session, que `ChainView` ne doit pas atteindre
 * (`PolicyViewIsolationTest`).
 * Il évite de passer neuf arguments à chaque pas de la construction (`ChainArrivals`, `ChainGates`).
 */
final readonly class ChainPosition
{
    /**
     * @param array<string, Term> $state    les termes de l'état courant, première passe (sans `D(S)` ni audit)
     * @param list<Play>          $servable `PlayStore::servableFor()->plays` du Playbook du siège, vide sans Playbook
     */
    public function __construct(
        public GameSession $session,
        public Boardgame $board,
        public int $seat,
        public PlayGameContext $context,
        public PublicHistory $history,
        public ModeParameters $mode,
        public ModeClock $clock,
        public array $state,
        public array $servable,
    ) {
    }

    public function opponent(): int
    {
        return $this->board->opponentOf($this->seat)->index;
    }
}
