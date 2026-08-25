<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * Ce qu'une politique qui **note** sait dire en plus de son nom : *ce qu'elle a pensé de chaque
 * option*.
 *
 * <a id="pourquoi-une-seule"></a>
 * ## Une interface pour les trois genres, et c'est `ScoredCandidate` qui le permet
 *
 * `NamedPolicy` `#pourquoi` explique pourquoi les sept genres d'attente ne partagent aucune méthode
 * de décision : « *les cinq attentes ne posent pas la même question* », donc une signature commune
 * demanderait un type union que personne ne pourrait honorer. Celle-ci en partage une quand même,
 * parce qu'elle ne pose **aucune** question de jeu : noter une liste d'options réduites à
 * `(identifiant, lectures)` est la même opération pour une action de Main Phase, une cible et une
 * défausse ({@see ScoredCandidate} `#le-denominateur-commun`).
 *
 * La contravariance de PHP interdisait l'autre montage — trois interfaces prenant chacune leur
 * `*View` — sans écrire trois fois le même corps. Ce qui l'évite est que les trois vues savent
 * rendre leurs candidates.
 *
 * <a id="pourquoi-pas-un-etat"></a>
 * ## Elle ne mémorise RIEN, et c'est la propriété qui rend le journal fiable
 *
 * `explain()` ne rend pas « les scores du dernier choix » : il **recalcule**, sur les mêmes
 * candidates, la même fonction pure que `choose()` a utilisée. Une politique qui garderait son
 * dernier classement cesserait d'être un objet sans état — ce que
 * `RiftboundSeatPolicyResolver::profile()` exige pour pouvoir la construire au `new` — et un
 * appelant qui l'interrogerait au mauvais moment consignerait l'explication d'un **autre** pas,
 * sans qu'aucune ligne ne plante.
 *
 * L'appelant passe donc les candidates de la vue qu'il a lui-même tendue à `choose()`
 * (`RiftboundAdvanceSession` `#scores-au-journal`), et un test vérifie que le geste consigné est
 * bien celui de meilleur score.
 */
interface ScoringPolicy extends NamedPolicy
{
    /**
     * Le score et la lecture déterminante de chaque option, clefés par identifiant d'action.
     *
     * @param list<ScoredCandidate> $candidates dans l'ordre de l'offre — c'est lui qui départage
     *                                          les ex æquo ({@see ActionScoring} `#egalite`)
     *
     * @return array<string, array{score: float, decisive: string|null}>
     */
    public function explain(array $candidates): array;
}
