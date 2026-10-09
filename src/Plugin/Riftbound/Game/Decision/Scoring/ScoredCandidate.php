<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * Une option à noter : **un identifiant opaque et ce qu'on en a lu**.
 *
 * <a id="le-denominateur-commun"></a>
 * Les trois genres notés — une action de Main Phase (411.1), une cible (355.8), une carte à
 * défausser (423.1.a) — n'ont en commun que ces deux champs, et c'est ce qui permet à
 * {@see ActionScoring} d'être écrit **une fois**. Tout le reste (le genre d'action, le rang
 * d'instruction, la règle) sert à *offrir* l'option et n'entre dans aucun score.
 *
 * **`id` reste opaque**, la règle que `OfferedAction` `#id-opaque` pose depuis la task-07 : la
 * politique le rend tel quel, et le découper ici serait une seconde définition du format d'action.
 *
 * **`features` est déjà calculé** quand cet objet naît. C'est ce qui garde `Game/Decision/`
 * étanche : la lecture du plateau vit dans `RiftboundActionFeatures`, sous `Service/GameSetup/`, et
 * `PolicyViewIsolationTest` vérifie sur les signatures qu'aucune politique ne reçoit un `Boardgame`.
 */
final readonly class ScoredCandidate
{
    /**
     * @param array<string, float> $features clefés par {@see ActionFeature::value}, une lecture
     *                                       absente valant « la question ne se posait pas »
     *                                       ({@see ActionFeature} `#absente`)
     */
    public function __construct(
        public string $id,
        public array $features,
    ) {
    }
}
