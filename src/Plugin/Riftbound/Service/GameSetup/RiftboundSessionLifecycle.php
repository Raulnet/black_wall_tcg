<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Contract\GameSessionLifecycleInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Repository\GameSnapshotRepository;

/**
 * Quand une partie de Riftbound a le droit de commencer — la règle 118, répondue depuis l'état.
 *
 * **La condition est la règle 117, et elle se lit dans le snapshot, pas dans la session.** Une
 * partie commence quand chaque siège a résolu son Mulligan ; `Boardgame::seatsAwaitingMulligan()`
 * porte la file, dans l'ordre du tour que 117 impose. Rien d'autre n'a l'information : 117.2
 * repioche autant de cartes que 117.1 en a écartées, donc une main fait quatre cartes des deux
 * côtés de la décision et le compte des cartes ne dit rien.
 *
 * **Le dernier snapshot fait foi, pas la colonne `status`.** C'est ce qui rend la garde utile
 * plutôt que tautologique : demander à `SessionStatus` si la partie peut commencer reviendrait à
 * lui demander de se répondre à elle-même. `.agent/database.md` pose la même règle pour tout
 * l'état de partie — le snapshot est autonome, la session porte ce qui ne change pas.
 *
 * C'est aussi le premier endroit du plugin qui **lit** un snapshot, là où
 * `RiftboundStartGameSession` ne faisait qu'en écrire un. Le Core ne peut pas le faire à sa
 * place : `GameSnapshot::$state` lui est opaque par contrat, et seul ce plugin sait le relire.
 */
final readonly class RiftboundSessionLifecycle implements GameSessionLifecycleInterface
{
    public const SLUG = 'riftbound';

    public function __construct(
        private GameSnapshotRepository $snapshots,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::SLUG;
    }

    /**
     * @return list<string>
     */
    public function blockersToBeginPlay(GameSession $session): array
    {
        $snapshot = $this->snapshots->findLatest($session);
        if ($snapshot === null) {
            // Ne devrait pas arriver — le montage écrit le snapshot 0 avant de valider — mais le
            // dire vaut mieux que laisser commencer une partie dont aucun état n'existe.
            return ['This session has no snapshot, so nothing says its Setup Process ran.'];
        }

        $awaiting = Boardgame::fromArray($snapshot->getState())->seatsAwaitingMulligan();
        if ($awaiting === []) {
            return [];
        }

        return [sprintf(
            'Rule 117: seat%s %s %s not performed their Mulligan yet.',
            count($awaiting) > 1 ? 's' : '',
            implode(' and ', $awaiting),
            count($awaiting) > 1 ? 'have' : 'has',
        )];
    }

    /**
     * Rien ne peut conclure une partie aujourd'hui, et le refus est la réponse juste.
     *
     * La règle 474 fait de la victoire un contrôle de nettoyage : `Boardgame::isGameOver()` ne
     * devient vrai que si quelque chose a marqué des points ou concédé, ce qui demande le moteur
     * de tour. Répondre « oui » ici pour rendre la transition franchissable produirait des
     * parties finies que personne n'a jouées.
     *
     * @return list<string>
     */
    public function blockersToConclude(GameSession $session): array
    {
        $snapshot = $this->snapshots->findLatest($session);
        if ($snapshot === null) {
            return ['This session has no snapshot, so nothing says how it ended.'];
        }

        if (Boardgame::fromArray($snapshot->getState())->isGameOver()) {
            return [];
        }

        return ['Rule 474: no player has met the victory condition in the latest snapshot.'];
    }
}
