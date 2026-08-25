<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **Combien de Might a cet objet** — la seule chose que la 142.4.b demande et que le plateau ne
 * sait pas dire.
 *
 * ```
 * 142.4.b. Lethal Damage for a Unit is a non-zero amount greater than or equal to that Unit's
 *          Might.
 * ```
 *
 * <a id="pourquoi-une-couture"></a>
 * ## Pourquoi une interface, et pas un champ sur `CardInstance`
 *
 * Parce que la règle ne compare pas au Might **imprimé** mais au Might **courant**, et que
 * l'exemple de la 142.4.b ne dit rien d'autre : « *A unit has 5 [M] and 3 damage marked on it.
 * Frigid Touch is played targeting that unit. When it resolves, the unit's Might becomes 3, and it
 * will have lethal damage marked on it.* » Un nombre rangé sur l'instance serait donc le nombre que
 * la règle n'utilise pas, et `CardInstance` refuse déjà de porter des statistiques résolues par
 * couches (473-480, `PROJECT_GUIDELINES` §7.3) pour cette raison exacte.
 *
 * **C'est donc l'emplacement du futur `LayersResolver`**, pas un contournement en attendant : le
 * jour où il existe, il implémente cette interface et les modificateurs entrent par là sans qu'un
 * seul appelant du Cleanup change.
 *
 * <a id="il-existe"></a>
 * ## Il existe depuis le 2026-08-25, et la phrase ci-dessus a tenu mot pour mot
 *
 * `LayersResolver` (task-23, tranche 0) est la **seule** implémentation de moteur de cette
 * interface, et ni `Cleanup::outstandingBoardState()` ni `CombatProcess::totalMight()`/`assign()`
 * n'ont changé d'une ligne — c'était la prédiction, et c'est la recette de la tranche. Ce qui
 * était derrière l'interface s'est dédoublé : la question **de sortie** reste ici (« combien de
 * Might a cet objet »), la question **d'entrée** est partie dans `PrintedCharacteristics`
 * `#couche-zero` (« qu'est-ce que la carte imprime »), avec ses deux sources — le corpus
 * (`RiftboundPrintedCharacteristics`) et la map d'un scénario (`DeclaredCharacteristics`).
 *
 * L'interface **n'a pas déménagé dans `Game/Layers/`**, et c'est délibéré : elle est la question
 * que la 142.4.b pose au Cleanup, et deux lecteurs la nomment depuis leur propre dossier. Ce qui
 * la déplacerait serait un troisième lecteur qui ne soit ni le Cleanup ni le Combat, pas un
 * rangement.
 *
 * <a id="le-plateau-entre"></a>
 * ## Elle prend le PLATEAU depuis le 2026-08-25, et c'était inévitable
 *
 * La tranche 2 de la task-23 fait entrer les effets à durée (« *A unit gets +2 [M] this turn* »),
 * et le ⚖️ n°1 les range sur `Boardgame::$activeEffects` — parce qu'un effet « *units you control
 * here* » n'a pas **une** cible et que §7.3 refuse que l'instance porte ce qui se résout par
 * couches. La Might courante d'un objet dépend donc de l'état de la partie, et une signature qui ne
 * prendrait qu'une `CardInstance` ne pourrait plus y répondre.
 *
 * Le cadrage l'avait écrit avant la première ligne de code — « *le résolveur est une fonction pure
 * de (Boardgame, lecteur d'imprimés)* » —, donc ce n'est pas une reprise mais l'arrivée du second
 * argument annoncé. **Aucun lecteur n'a changé de rôle** : les quatre appels du dépôt avaient déjà
 * un `Boardgame` sous la main, le Cleanup parce qu'il en constate un, le Combat parce qu'il en
 * déroule un, la projection parce qu'elle en décrit un.
 *
 * <a id="frontiere"></a>
 * ## Ce que ça dit de la frontière `Game/` ↔ `Service/`
 *
 * L'interface vit ici, l'implémentation qui lit le corpus vit dehors — la dépendance pointe vers
 * l'intérieur, comme `MulliganCriterion` ou `PaymentPolicy`. C'est la même frontière que `CardCost`
 * `#source` (« que **coûte** cette carte » est une donnée imprimée que l'appelant résout), à une
 * différence près qui justifie l'interface plutôt qu'un paramètre : un coût se résout **une fois**,
 * au moment où un siège joue une carte, là où un Cleanup se produit à onze endroits du moteur et
 * n'a jamais d'appelant qui sache quoi lui passer.
 *
 * <a id="null"></a>
 * ## `null` veut dire « ce n'est pas une Unit », jamais « je ne sais pas »
 *
 * Une rune, un battlefield, un gear, une Legend n'ont pas de Might imprimé, et la 142.4.b ne parle
 * que des **Units** : rien d'autre ne peut porter de Lethal Damage. Une carte que le corpus ne
 * connaît pas rend donc `null` elle aussi, ce qui la met hors de portée du 323.5 — même stance que
 * `RiftboundTriggerDetector` `#introuvable` : ne pas savoir décrire un objet n'autorise pas à agir
 * dessus.
 *
 * @see \App\Plugin\Riftbound\Game\Layers\LayersResolver           la seule implémentation de moteur
 * @see \App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics   ce qu'elle interroge (la couche 0)
 * @see \App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics  pour les chemins sans corpus
 * @see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics pour celui qui l'a
 */
interface UnitMight
{
    /**
     * 142.4.b / 473-480 — le Might de cet objet, ou `null` si ce n'est pas une Unit (`#null`).
     *
     * @param Boardgame $game l'état d'où sortent les effets qui s'appliquent (`#le-plateau-entre`)
     */
    public function of(Boardgame $game, CardInstance $card): ?int;
}
