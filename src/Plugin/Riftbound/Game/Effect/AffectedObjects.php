<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **355.10.d — les objets qu'une instruction affecte SANS que personne ne les ait choisis.**
 *
 * ```
 * 355.10.   A game object … is a target UNLESS any of the following are true:
 * 355.10.d. It is programmatically selected based on its characteristics rather than chosen by the
 *           spell or ability's controller. e.g., "Kill all units at battlefields" doesn't target
 *           anything.
 * 355.10.d.1. This exception applies solely to objects for which no choice is ever possible.
 * ```
 *
 * <a id="pourquoi-une-interface"></a>
 * ## Pourquoi une interface dans `Game/`, et pas un appel direct à la vue
 *
 * L'ensemble se lit **à la résolution** (⚖️ n°2 de la task-56), donc c'est `EffectExecutor` qui le
 * demande — et il vit sous `Game/`, qui ne lit jamais le corpus (§7.3). Or décider si une carte est
 * une « unité » demande sa classification, que seul le corpus porte. C'est exactement la frontière
 * qu'`UnitMight` a tracée la première et que `PrintedCharacteristics` a reprise : **l'interface est
 * ici, l'implémentation qui lit le corpus est dans `Service/`**, et la dépendance pointe vers
 * l'intérieur.
 *
 * <a id="le-meme-evaluateur"></a>
 * ## Le MÊME évaluateur que les candidates d'une cible — jamais un second
 *
 * L'unique implémentation de production est `RiftboundTargetView`, celle qui énumère déjà les
 * candidates de la 355.8. Elle ne recopie rien : la collecte des zones (141.1.a.1), le filtre de
 * Location (359.3.f.1) et le prédicat d'admission (355.9.b) sont **partagés**, et seul le filtre de
 * prix diffère — pour une raison de règle et pas de commodité (`RiftboundTargetView` `#pas-taxe`).
 *
 * C'est `#jamais-deux-listes` appliqué à un ensemble plutôt qu'à une offre : deux façons de dire
 * « quelles unités ennemies sont ici » finiraient par ne plus coïncider, et le désaccord se lirait
 * comme « l'instruction n'a rien fait ».
 *
 * <a id="vide"></a>
 * ## Un ensemble VIDE n'est pas un refus, et ce n'est pas non plus une instruction ignorée
 *
 * ```
 * 359.3.e. [Handling illegal and impossible instructions]
 * ```
 *
 * La 359.3.e décrit ce qui arrive à une instruction dont les **cibles** sont devenues invalides ;
 * un `each` n'en a aucune (355.10.d), donc rien n'y est « ignoré ». « *Deal 1 to each enemy unit* »
 * sur un plateau sans unité ennemie fait simplement **ce que le texte dit** : rien, à personne, et
 * sans erreur. L'implémentation rend `[]`, l'exécuteur ne boucle sur rien, et la résolution
 * continue.
 */
interface AffectedObjects
{
    /**
     * Les objets du Board que cette contrainte décrit, **dans l'ordre du plateau**.
     *
     * <a id="ordre"></a>
     * **Aucune règle n'impose d'ordre d'application** — la 355.10.d dit *quels* objets sont
     * affectés et jamais dans quel ordre —, donc l'ordre rendu est celui du plateau : la Base du
     * siège 0, celle du siège 1, puis les Battlefields dans l'ordre de la 190. C'est le même
     * engagement que `RiftboundTargetView::legalFor()` prend déjà pour les candidates, et il est
     * tenu par la même méthode : deux parties de même graine appliquent le même `each` dans le même
     * ordre, sans quoi deux mesures cesseraient d'être comparables.
     *
     * **L'ensemble est MATÉRIALISÉ avant d'être appliqué**, ce qui décide d'un cas réel : « *Kill
     * all gear* » retire du plateau ce qu'il vient d'énumérer. Le lire une fois puis agir est la
     * lecture de la 355.10.d — les objets sont ceux que l'instruction trouve en s'exécutant — et
     * l'exécuteur revérifie de toute façon chaque objet avant d'agir (`EffectExecutor` `#ignorees`).
     *
     * @param int $seatIndex le **contrôleur de l'item** qui résout, jamais le joueur du tour :
     *                       c'est lui que « friendly » et « enemy » désignent (355.9.b)
     * @param string|null $sourceInstanceId l'objet dont « *here* » parle (359.3.f.1), `null` quand
     *                                      l'appelant n'en a pas
     *
     * @param array<int, string> $chosen 355.15 (task-157) — les cibles figées de l'item, pour une
     *                                  borne qui compare à un objet désigné (« *with less Might than
     *                                  the chosen unit* », `Stare Down`) ; `[]` chez les autres
     *
     * @return list<CardInstance>
     */
    public function matching(
        Boardgame $board,
        int $seatIndex,
        TargetRequirement $requirement,
        ?string $sourceInstanceId = null,
        array $chosen = [],
    ): array;
}
