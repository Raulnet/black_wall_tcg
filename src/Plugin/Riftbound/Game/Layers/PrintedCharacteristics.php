<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **Ce que la CARTE porte, avant qu'aucune couche ne s'applique** — la couche 0 du
 * `LayersResolver`, et la seule chose qu'il ne sait pas calculer lui-même.
 *
 * ```
 * 473.  Some effects change the characteristics of objects…
 * 477.  Layers are applied in the following order: Trait-Altering, Ability-Altering, Arithmetic.
 * ```
 *
 * <a id="couche-zero"></a>
 * ## Pourquoi une SECONDE interface, alors que `UnitMight` existe déjà
 *
 * Parce que les deux ne répondent pas à la même question, et que les confondre est exactement ce
 * que la 477 interdit. `UnitMight` demande « **combien de Might a cet objet** » — la valeur
 * courante, celle que la 142.4.b compare aux dégâts marqués ; celle-ci demande « **qu'est-ce qui
 * est imprimé sur cette carte** », c'est-à-dire l'entrée du calcul et non son résultat.
 *
 * Tant que rien ne modifiait un Might, une seule interface suffisait — et
 * `RiftboundPrintedMight` répondait aux deux questions sous le même nom, ce que son propre
 * `#imprime` avouait (« le mot est un aveu »). La séparation est ce qui permet au résolveur de
 * **ne pas savoir d'où viennent les imprimés** : le corpus en partie réelle
 * (`RiftboundPrintedMight`), une map déclarée dans le simulateur (`DeclaredCharacteristics`), et
 * la même arithmétique par-dessus les deux.
 *
 * <a id="frontiere"></a>
 * ## La frontière `Game/` ↔ `Service/` est celle d'`UnitMight`, mot pour mot
 *
 * L'interface vit dans `Game/`, l'implémentation qui lit le corpus vit dans `Service/` : la
 * dépendance pointe vers l'intérieur, et le moteur ne connaît jamais Doctrine. Voir
 * `UnitMight` `#frontiere`, qui l'a écrite en premier — rien n'a bougé, seul le nombre de
 * questions posées à travers elle a changé.
 *
 * <a id="mots-clefs"></a>
 * ## Ce qu'elle ne porte PAS encore, et qui a un nom
 *
 * Les **mots-clefs imprimés à valeur** — `[Assault X]` (807), `[Shield X]` (814) — sont des
 * caractéristiques imprimées au même titre que la Might, et la tranche 1 de la task-23 les lira
 * ici. La méthode n'existe pas aujourd'hui parce qu'aucun lecteur ne l'appellerait : une valeur
 * sans producteur **lève** dans ce dépôt (`.agent/moteur.md`), et une implémentation corpus qui
 * rendrait `[]` en attendant affirmerait « cette carte n'a aucun mot-clef », ce que les 28 + 25
 * porteurs du corpus démentent.
 *
 * `DeclaredCharacteristics` porte déjà le nom de la question au pluriel, pour que la tranche 1
 * soit un ajout et non un renommage de plus.
 *
 * @see \App\Plugin\Riftbound\Game\Cleanup\UnitMight la question de sortie (142.4.b)
 * @see LayersResolver                              ce qui va de l'une à l'autre
 */
interface PrintedCharacteristics
{
    /**
     * La Might **imprimée** de cet objet, ou `null` si ce n'est pas une Unit.
     *
     * `null` garde le sens exact d'`UnitMight` `#null` — « ce n'est pas une Unit », jamais « je ne
     * sais pas quoi répondre » : une carte que la source ne connaît pas rend `null` elle aussi, ce
     * qui la met hors de portée du 323.5. Ne pas savoir décrire un objet n'autorise pas à agir
     * dessus.
     */
    public function mightOf(CardInstance $card): ?int;
}
