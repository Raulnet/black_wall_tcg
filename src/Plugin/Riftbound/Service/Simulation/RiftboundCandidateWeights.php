<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeightsCatalog;

/**
 * **Le vecteur qu'un optimiseur fait jouer**, posé devant le catalogue de la base — la troisième
 * implémentation de {@see SeatWeightsCatalog} après la lecture en base et le catalogue déclaré.
 *
 * <a id="pourquoi-il-est-mutable"></a>
 * ## Il est MUTABLE, et c'est la seule chose de ce dossier qui le soit
 *
 * Un run évalue des centaines de vecteurs, et chacun doit atteindre `RiftboundSeatPolicyResolver` —
 * qui reçoit son catalogue **au constructeur**. Trois issues étaient possibles, et deux étaient
 * mauvaises :
 *
 * - **écrire chaque candidat en base** sous un nom temporaire : des centaines d'écritures dans
 *   `heuristic_weights`, dont aucune n'a été mesurée, sous une colonne `provenance` qui existe
 *   précisément pour certifier qu'un poids l'a été ;
 * - **reconstruire tout le graphe** (résolveur, `RiftboundAdvanceSession` et ses dix
 *   collaborateurs) par individu : c'est la seconde liste que `#jamais-deux-listes` refuse, et elle
 *   divergerait au premier service ajouté au moteur ;
 * - **poser le candidat devant le catalogue**, ce qui est écrit ici.
 *
 * <a id="hors-du-graphe-http"></a>
 * ## Ce qui rend la mutabilité tenable : il n'est PAS dans le graphe HTTP
 *
 * Ce service n'est câblé que sous `riftbound.simulation.seat_policies`, le résolveur du **second**
 * `RiftboundAdvanceSession` (`services.yaml` `#le-second-advance`). L'alias par défaut de
 * `SeatWeightsCatalog` reste `RiftboundSeatWeights`, donc `POST /api/sessions/{id}/advance` ne peut
 * pas l'atteindre : un candidat en cours d'évaluation ne peut pas fuir dans la partie que quelqu'un
 * joue.
 *
 * **Et le run est SYNCHRONE** (⚖️ n°2 de la task-36, option A), donc un seul candidat est offert à
 * la fois. Le jour où Messenger arrivera, c'est cette classe qu'il faudra reprendre en premier —
 * c'est nommé ici plutôt que découvert là-bas.
 *
 * <a id="il-ne-cache-rien"></a>
 * ## Il AJOUTE, il ne remplace jamais
 *
 * Les profils de la base restent lisibles à travers lui : un run pourrait vouloir opposer son
 * candidat à `uniform` sans se recâbler. Et le nom d'un candidat est **réservé**
 * ({@see self::CANDIDATE}), donc il ne peut pas masquer un profil réel par accident — un run qui
 * s'appellerait `uniform` ferait jouer autre chose que `uniform` sous son nom, exactement le
 * mensonge que `decided_by` existe pour empêcher.
 */
final class RiftboundCandidateWeights implements SeatWeightsCatalog
{
    /**
     * Le nom sous lequel un candidat est offert — donc le `behaviour` qu'un siège reçoit pendant
     * un run : `best_score:__candidate__`.
     *
     * Les deux soulignés doubles ne sont pas décoratifs : `DesignedProfiles` et `WeightUpdater`
     * écrivent des noms lisibles, donc cette forme ne peut collisionner avec aucun profil réel. Un
     * run consigne ce nom dans `session_decisions.decided_by` s'il consignait quoi que ce soit —
     * ce qu'il ne fait pas ({@see \App\Core\Session\Service\DiscardedDecisionJournal}), ce qui est
     * une raison de plus pour que le nom ne prétende à rien.
     */
    public const CANDIDATE = '__candidate__';

    private ?SeatWeights $candidate = null;

    public function __construct(
        private readonly SeatWeightsCatalog $base,
    ) {
    }

    /** Le vecteur que la prochaine partie jouera — il remplace le précédent, jamais ne s'y ajoute. */
    public function offer(SeatWeights $candidate): void
    {
        $this->candidate = $candidate;
    }

    /**
     * Retire le candidat courant.
     *
     * Appelé à la fin d'un run plutôt qu'entre deux individus : un catalogue qui garderait un
     * vecteur après la fin ferait résoudre `best_score:__candidate__` sur un plateau que plus rien
     * ne mesure, et un test qui l'appellerait deux fois lirait le candidat du précédent.
     */
    public function forget(): void
    {
        $this->candidate = null;
    }

    public function named(string $profile): ?SeatWeights
    {
        if ($profile === self::CANDIDATE) {
            return $this->candidate;
        }

        return $this->base->named($profile);
    }

    public function all(): array
    {
        $all = $this->base->all();
        if ($this->candidate !== null) {
            $all[self::CANDIDATE] = $this->candidate;
        }

        return $all;
    }

    public function describe(string $profile): ?array
    {
        if ($profile !== self::CANDIDATE) {
            return $this->base->describe($profile);
        }

        return $this->candidate === null ? null : [
            'label' => 'Candidat',
            'description' => 'Un vecteur en cours d’évaluation par l’optimiseur — il n’existe que le '
                . 'temps d’un run et n’est écrit nulle part.',
        ];
    }
}
