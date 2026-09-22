<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

use App\Core\Contract\FeatureScorerInterface;

/**
 * **Le classement d'une offre**, partagé par les trois politiques `best_score` — et l'unique
 * endroit où un choix se décide.
 *
 * <a id="un-seul-classement"></a>
 * ## Choisir et expliquer sont le MÊME calcul, pas deux
 *
 * ⚖️ n°2 (Raulnet, 2026-08-25) fait entrer les scores de chaque alternative dans
 * `session_decisions.detail`, donc deux questions se posent au même instant : *laquelle prend-on*
 * et *pourquoi*. Les faire répondre par deux passages serait le défaut que
 * `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#showdown-ne-se-refermait-pas` a coûté une fois — deux listes recopiées qui
 * finissent par diverger, et un journal qui expliquerait un choix que la politique n'a pas fait.
 *
 * Ici il n'y a qu'un `rank()` : `best()` en prend la tête, `explain()` le sérialise. Un désaccord
 * entre le geste consigné et le score consigné est **impossible à écrire**, pas interdit par un
 * commentaire — c'est `#jamais-deux-listes` transposé au jugement.
 *
 * <a id="egalite"></a>
 * ## L'aveu qui reste : l'égalité se départage par l'ordre de l'offre
 *
 * Deux options au même score sont départagées par **leur rang dans l'énumération du moteur**,
 * c'est-à-dire exactement ce que `first_play_then_first_move` et `first_legal_target` font de
 * *toutes* leurs décisions. La différence est de degré et elle est mesurable : ces politiques-là
 * avouent tout, celle-ci n'avoue que les ex æquo, et le journal dit lesquels (deux entrées de même
 * `score`).
 *
 * **Ce n'est pas un tirage au sort**, et ça ne doit jamais le devenir : `Boardgame::randomizerFor()`
 * rendrait le départage reproductible, et le rendrait aussi **invisible** — une mesure ne pourrait
 * plus distinguer « le score a tranché » de « le hasard a tranché ». L'ordre d'offre est arbitraire
 * et **lisible**, ce qui est la propriété qu'on veut.
 */
final readonly class ActionScoring
{
    public function __construct(
        private FeatureScorerInterface $scorer,
        private SeatWeights $weights,
    ) {
    }

    /**
     * L'identifiant retenu — le meilleur score, l'ordre de l'offre départageant (`#egalite`).
     *
     * @param list<ScoredCandidate> $candidates dans l'ordre où le moteur les a énumérées
     */
    public function best(array $candidates): ?string
    {
        $bestId = null;
        $bestScore = null;

        foreach ($this->rank($candidates) as $option) {
            // `>` strict : le premier de l'ordre d'offre garde la place à égalité (`#egalite`).
            if ($bestScore === null || $option->score > $bestScore) {
                $bestId = $option->id;
                $bestScore = $option->score;
            }
        }

        return $bestId;
    }

    /**
     * Ce que le journal consigne — un score et sa lecture déterminante par option.
     *
     * <a id="clefe-par-action"></a>
     * **Clefé par identifiant d'action**, comme `alternatives` l'est déjà : c'est ce qui permet à
     * une relecture de rapprocher les deux listes sans les recompter. Le Core stocke ce tableau
     * sans le lire (`.agent/database.md`), donc les noms de features y sont des identifiants du
     * plugin, exactement comme `kind`, `rule` et `decided_by`.
     *
     * @param list<ScoredCandidate> $candidates
     *
     * @return array<string, array{score: float, decisive: string|null}>
     */
    public function explain(array $candidates): array
    {
        $detail = [];
        foreach ($this->rank($candidates) as $option) {
            $detail[$option->id] = ['score' => $option->score, 'decisive' => $option->decisive];
        }

        return $detail;
    }

    /**
     * Le classement lui-même, **dans l'ordre de l'offre** et jamais trié par score : c'est cet ordre
     * qui départage, donc le réordonner ici ferait perdre l'information qui tranche.
     *
     * @param list<ScoredCandidate> $candidates
     *
     * @return list<ScoredOption>
     */
    private function rank(array $candidates): array
    {
        $ranked = [];
        foreach ($candidates as $candidate) {
            $ranked[] = new ScoredOption(
                $candidate->id,
                $this->scorer->score($candidate->features, $this->weights->weights),
                $this->scorer->decisive($candidate->features, $this->weights->weights),
            );
        }

        return $ranked;
    }
}
