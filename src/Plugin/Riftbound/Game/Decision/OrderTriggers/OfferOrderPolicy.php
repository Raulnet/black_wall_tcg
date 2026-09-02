<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\OrderTriggers;

/**
 * **383.3.d** — le premier ordre offert, c'est-à-dire celui que le moteur prenait tout seul.
 *
 * <a id="aveu"></a>
 * ## Le nom est un aveu, et c'est le plus littéral des huit
 *
 * `offer_order` dit exactement ce que la classe fait : elle prend la tête d'une liste dont le
 * premier élément est l'**identité** — l'ordre dans lequel `RiftboundTriggerDetector::collect()` a
 * trouvé les capacités, c'est-à-dire la lecture des zones puis le rang de la capacité. C'est,
 * **mot pour mot**, l'ordre que ce moteur appliquait sans demander avant la task-40
 * (`RiftboundTriggerDetector` `#l-ecart-est-ferme`).
 *
 * <a id="rien-n-a-change-pour-une-machine"></a>
 * ## Ce qui rend cet aveu-là différent des sept autres : il ne déplace RIEN
 *
 * `first_card_in_hand` jette une carte qu'une autre politique garderait ; `first_legal_target` vise
 * une unité qu'une autre épargnerait. Celle-ci reproduit **exactement** le comportement d'avant, et
 * c'est vérifiable plutôt que promis : une partie CPU contre CPU jouée avant et après cette tranche
 * doit être identique graine par graine, ce que la remesure de la task-40 mesure
 * (`.agent/mesures.md#duree-cpu-40-2`). L'attente est donc **ouverte pour un humain** sans qu'une
 * machine change d'avis — ce qui est exactement ce qu'un producteur d'attente doit faire quand la
 * règle qu'il applique était jusque-là tranchée arbitrairement.
 *
 * <a id="pire-cas"></a>
 * **Elle ordonne à l'envers aussi souvent qu'à l'endroit**, et il faut le savoir avant de lire une
 * partie : la 340.1 résout la Chain du plus **récent** au plus ancien, donc le premier placé résout
 * en dernier. Une machine qui « garde l'ordre de détection » place donc ses capacités dans l'ordre
 * du plateau et les fait résoudre dans l'ordre inverse. Ce n'est pas un défaut à corriger ici par
 * un `array_reverse` — « résoudre dans l'ordre du plateau » est déjà une heuristique, et l'écrire
 * en passant est ce que ce chantier refuse.
 *
 * **Ce que le nom permet, et qui est le point** : une mesure qui compare deux comportements CPU
 * peut lire `session_decisions.decided_by` et savoir qu'elle ne compare rien. Un nom neutre
 * (`default_order`, `smart_order`) aurait laissé croire l'inverse.
 */
final readonly class OfferOrderPolicy implements OrderTriggersPolicy
{
    public const NAME = 'offer_order';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(OrderTriggersView $view): string
    {
        return $view->first();
    }
}
