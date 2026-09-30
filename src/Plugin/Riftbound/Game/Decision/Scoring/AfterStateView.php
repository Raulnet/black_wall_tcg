<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * **Ce qu'un siège voit d'une question quand il regarde un pas plus loin** (task-176) : une réponse par
 * candidate, et l'état qu'elle laisse, lu par {@see StateReading}.
 *
 * <a id="masquage"></a>
 * La politique ne reçoit **que des nombres** : l'identifiant opaque de chaque réponse offerte et les lectures de
 * l'état qui suit. Le plateau reste sous `Service/GameSetup/`, où la copie se joue — `PolicyViewIsolationTest`
 * continue de refuser qu'un `Boardgame` atteigne ce dossier.
 *
 * **Une réponse que la copie a refusée n'y figure pas** : elle n'était pas légale, et la noter aurait fait
 * comparer un état qui n'existe pas.
 */
final readonly class AfterStateView
{
    /**
     * @param list<ScoredCandidate> $candidates dans l'ordre de l'offre — c'est lui qui départage les ex æquo
     */
    public function __construct(
        public int $seatIndex,
        public array $candidates,
    ) {
        if ($candidates === []) {
            throw new \LogicException('A look-ahead was raised with no answer left to compare.');
        }
    }
}
