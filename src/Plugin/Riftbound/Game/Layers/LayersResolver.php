<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;

/**
 * **Les caractéristiques d'un objet en jeu, recalculées à chaque lecture** — le composant que
 * `UnitMight` `#pourquoi-une-couture` réservait depuis la task-05, et que
 * `docs/PROJECT_GUIDELINES.md` §7.3 décrit depuis le premier jour.
 *
 * ```
 * 473.    Some effects change the characteristics of objects. These are applied in layers.
 * 477.    Layers are applied in the following order:
 * 477.1.      Trait-Altering Effects
 * 477.2.      Ability-Altering Effects
 * 477.3.      Arithmetic
 * 142.4.b Lethal Damage for a Unit is a non-zero amount greater than or equal to that Unit's
 *         Might.
 * ```
 *
 * <a id="vide"></a>
 * ## Il est VIDE, et c'est ce que la tranche 0 livre
 *
 * Il ne connaît aujourd'hui que la **couche 0** — ce que la carte imprime — et rend donc
 * exactement ce que `RiftboundPrintedMight` rendait avant lui. Ce n'est pas une étape ratée : le
 * livrable de cette tranche est la **couture**, et sa preuve est que rien ne bouge. `make test`,
 * les scénarios rejouables et les trente parties CPU vs CPU de `.agent/moteur.md#duree-cpu-16`
 * sont reproduits au chiffre près, ce qui est le seul contrôle capable de dire qu'un branchement
 * n'a rien changé — un test qui affirmerait « la Might vaut 3 » passerait aussi bien avec les
 * deux implémentations et ne prouverait rien du câblage.
 *
 * Les trois couches arrivent ensuite, chacune avec son producteur et dans cet ordre : Assault et
 * Shield (807/814, tranche 1, la seule qui ne demande aucun état), le `modifier` arithmétique à
 * durée (tranche 2, `Boardgame::$activeEffects` et schéma 1.16), les Buffs (701-704, tranche 3),
 * puis `grant_keyword` et le point fixe de la 476 (tranche 4).
 *
 * <a id="pure"></a>
 * ## Une fonction pure, et surtout pas un cache
 *
 * `RiftboundPrintedMight` mémorise par `cardId` **parce que ce qu'il lit est du corpus** — une
 * donnée immuable pendant une requête (`#cache`). Ici il n'y a rien à mémoriser : ce qui entre
 * dans le calcul est l'état du plateau, qui change entre deux lectures et **pendant** un Cleanup
 * — la 322 le rejoue jusqu'au point fixe, et un Kill de la 323.5 modifie précisément ce qu'une
 * lecture suivante doit voir. Un cache y rendrait la valeur d'avant la mort d'une unité, sans
 * erreur et sans trace.
 *
 * C'est aussi ce qui garde les tests de `Game/` **sans base** : le résolveur ne fait aucun aller
 * en base lui-même, il pose une question à une source que l'appelant lui a donnée.
 *
 * <a id="hors-board"></a>
 * ## Hors du Board, la Might est l'imprimée — et c'est déjà le cas
 *
 * ```
 * 711.  While not on the Board, use the printed Might of the object to determine if it is Mighty.
 * ```
 *
 * La 711 le dit de Mighty, et c'est la même raison qui le rend vrai de toute lecture : un effet
 * qui modifie un objet du Board cesse de s'y appliquer quand l'objet en sort (359.3.e.12). Aucune
 * garde n'est écrite ici pour l'obtenir aujourd'hui — le résolveur ne connaît que l'imprimée,
 * donc la 711 est vraie **par vacuité**. La tranche 2 sera la première à devoir la tenir
 * réellement, quand un `+2 [M] this turn` existera et ne devra pas suivre une unité au Trash ;
 * elle nommera dans la foulée le look-back de la 359.3.e.13 (`Death from Below`, « *it had 3 [M]
 * or less* »), qui lit la Might **au moment du Kill** et que l'effet tombé avec l'unité ne
 * permettra plus.
 *
 * @see PrintedCharacteristics ce qu'il enveloppe — la couche 0
 * @see UnitMight              la question qu'il répond, et ses deux lecteurs (Cleanup, Combat)
 */
final readonly class LayersResolver implements UnitMight
{
    public function __construct(
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * 142.4.b / 473-480 — la Might **courante** de cet objet, ou `null` si ce n'est pas une Unit.
     *
     * Aujourd'hui : la couche 0 et rien d'autre (`#vide`).
     */
    public function of(CardInstance $card): ?int
    {
        return $this->printed->mightOf($card);
    }
}
