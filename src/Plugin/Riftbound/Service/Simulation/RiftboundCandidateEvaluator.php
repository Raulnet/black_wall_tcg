<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Core\Contract\GameSimulatorInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Optimizer\CandidateEvaluator;
use App\Core\Optimizer\EvaluatedCandidate;
use App\Core\Session\SeatRequest;
use App\Core\Simulation\SimulationRequest;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;

/**
 * **Ce qui transforme un vecteur en taux de victoire** — tout ce que l'optimiseur ne sait pas faire.
 *
 * <a id="le-siege-0-est-optimise"></a>
 * ## Le SIÈGE 0 note, le siège 1 est l'aveu — et l'axe est celui de la task-31
 *
 * Un run oppose le candidat à `deck_plan`, c'est-à-dire à `first_play_then_first_move` et à ses
 * politiques d'aveu. Ce n'est pas un adversaire arbitraire : c'est **le défaut du dépôt**, et la
 * question que la task-31 a laissée ouverte en mesurant que `best_score:uniform` fait pire
 * (13-17 contre 20-10). L'aptitude répond donc exactement à « *quel vecteur bat
 * `first_play_then_first_move` ?* ».
 *
 * **Le siège n'est pas alterné**, et c'est un écart nommé plutôt qu'un oubli : la task-31 a mesuré
 * que le côté compte (`.agent/mesures.md#pas-un-effet-de-siege` — le même profil gagne deux parties
 * en siège 1 et en perd sept en siège 0), donc alterner mélangerait deux mesures dans un seul
 * nombre. Ce qu'il faudrait est **deux** aptitudes, une par côté, et la question de savoir laquelle
 * pèse — c'est-à-dire un second ⚖️ que cette task n'a pas.
 *
 * <a id="il-noffre-quun-vecteur-a-la-fois"></a>
 * ## Il pose le candidat, joue, et le retire
 *
 * `RiftboundCandidateWeights` `#pourquoi-il-est-mutable` est la seule mutabilité de ce dossier, et
 * cette méthode est son unique appelant. Le candidat est offert avant les parties et **oublié**
 * après : un catalogue qui garderait le dernier vecteur ferait résoudre
 * `best_score:__candidate__` hors de tout run.
 *
 * <a id="les-graines-sont-imposees"></a>
 * **Les graines viennent de l'appelant**, jamais d'ici : deux individus d'une même génération
 * doivent jouer les **mêmes** parties, sans quoi l'écart mesuré serait celui du hasard
 * ({@see CandidateEvaluator::evaluate()}).
 */
final readonly class RiftboundCandidateEvaluator implements CandidateEvaluator
{
    /** Le siège dont on règle les poids — voir `#le-siege-0-est-optimise`. */
    public const OPTIMISED_SEAT = 0;

    public function __construct(
        private GameSimulatorInterface $simulator,
        private RiftboundCandidateWeights $candidates,
        private Game $game,
        private Deck $deckOne,
        private Deck $deckTwo,
    ) {
    }

    /**
     * Le vocabulaire fermé du plugin, dans l'ordre stable de l'enum
     * ({@see CandidateEvaluator::features()} `#features`).
     *
     * Il vient d'`ActionFeature` et **jamais d'une liste recopiée** : une huitième lecture entrera
     * dans un run le jour où elle entrera dans le moteur, sans qu'on y pense — ce que
     * `ActionFeature::uniform()` obtient déjà de son côté par la même exhaustivité.
     *
     * @return list<string>
     */
    public function features(): array
    {
        return array_map(
            static fn (ActionFeature $feature): string => $feature->value,
            ActionFeature::cases(),
        );
    }

    public function evaluate(array $weights, array $seeds): EvaluatedCandidate
    {
        $this->candidates->offer(SeatWeights::named(RiftboundCandidateWeights::CANDIDATE, $weights));

        $wins = 0;
        $turns = 0;
        try {
            foreach ($seeds as $seed) {
                $match = $this->simulator->simulate(new SimulationRequest(
                    $this->game,
                    $this->seats(),
                    $seed,
                ));

                $wins += $match->wonBy(self::OPTIMISED_SEAT) ? 1 : 0;
                $turns += $match->turns;
            }
        } finally {
            // `finally` et pas une ligne après la boucle : une partie qui lève — un plafond atteint
            // (`RiftboundGameSimulator` `#plafond`) — ne doit pas laisser un candidat offert
            // derrière elle (`#il-noffre-quun-vecteur-a-la-fois`).
            $this->candidates->forget();
        }

        return new EvaluatedCandidate(
            weights: $weights,
            wins: $wins,
            matches: count($seeds),
            // Publiée à côté du taux et JAMAIS pesée dans l'aptitude (⚖️ n°3).
            averageTurns: $seeds === [] ? 0.0 : $turns / count($seeds),
            seeds: $seeds,
        );
    }

    /**
     * Le candidat en siège 0, le défaut du plugin en face.
     *
     * Les deux `SeatRequest` sont reconstruits à chaque partie plutôt que gardés : ce sont des
     * objets immuables et sans coût, et les partager ferait dépendre deux parties d'un même objet
     * pour aucun bénéfice.
     *
     * @return array<int, SeatRequest>
     */
    private function seats(): array
    {
        return [
            0 => SeatRequest::cpu(
                0,
                RiftboundSeatPolicyResolver::SCORED . RiftboundCandidateWeights::CANDIDATE,
                $this->deckOne,
                'Candidate',
            ),
            1 => SeatRequest::cpu(
                1,
                RiftboundSeatPolicyResolver::DEFAULT,
                $this->deckTwo,
                'Default',
            ),
        ];
    }
}
