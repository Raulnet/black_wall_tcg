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
 * ## Il était VIDE, et c'est ce que la tranche 0 avait livré
 *
 * Il ne connaissait que la **couche 0** — ce que la carte imprime — et rendait donc exactement ce
 * que `RiftboundPrintedCharacteristics` rendait avant lui. Ce n'était pas une étape ratée : le livrable de
 * cette tranche-là était la **couture**, et sa preuve est que rien ne bougeait. `make test`, les
 * scénarios rejouables et les trente parties CPU vs CPU de `.agent/moteur.md#duree-cpu-16` étaient
 * reproduits au chiffre près, ce qui est le seul contrôle capable de dire qu'un branchement n'a
 * rien changé — un test qui affirmerait « la Might vaut 3 » passerait aussi bien avec les deux
 * implémentations et ne prouverait rien du câblage.
 *
 * <a id="assault-et-shield"></a>
 * ## Il APPLIQUE Assault et Shield depuis la tranche 1 (2026-08-25)
 *
 * ```
 * 807.1.b. Assault means "While I am an attacker, I have +X [M]".
 * 814.1.b. Shield means "While I am a defender, I have +X [M]".
 * 807.1.d.1. …for as long as it has the attacker designation.
 * 477.3.e. Within Arithmetic, increases are applied before decreases.
 * ```
 *
 * C'est la première couche que ce résolveur porte, et c'est celle qui **ne demande aucun état** :
 * les trois entrées du calcul sont déjà sur le plateau — la Might imprimée (couche 0), la valeur
 * imprimée du mot-clef (couche 0 elle aussi, `PrintedCharacteristics` `#mots-clefs`) et la
 * **désignation** que le Cleanup pose à sa sous-étape 323.2. Aucun `SCHEMA_VERSION` ne monte, ce
 * qui est la conséquence n°1 du principe qui découpe la task-23 : une caractéristique se dérive,
 * un effet se stocke, et il n'y a ici aucun effet.
 *
 * **L'ordre de la 477.3.e est LU alors qu'il ne trie rien**, et c'est délibéré : Assault et Shield
 * ne sont que des hausses, donc les appliquer dans le désordre donnerait le même total
 * aujourd'hui. Écrire la boucle « hausses d'abord » maintenant est ce qui fera de la première
 * baisse (tranche 2, `operation: decrease`) un ajout et non une reprise — le même argument que la
 * task-16 a fait valoir en plaçant le ciblage à l'étape 2 du Process of Play avant de savoir
 * appliquer la 356.2.a.2.
 *
 * Les couches suivantes arrivent chacune avec son producteur et dans cet ordre : le `modifier`
 * arithmétique à durée (tranche 2, `Boardgame::$activeEffects` et schéma 1.16), les Buffs
 * (701-704, tranche 3), puis `grant_keyword` et le point fixe de la 476 (tranche 4).
 *
 * <a id="pure"></a>
 * ## Une fonction pure, et surtout pas un cache
 *
 * `RiftboundPrintedCharacteristics` mémorise par `cardId` **parce que ce qu'il lit est du corpus** — une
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
 * qui modifie un objet du Board cesse de s'y appliquer quand l'objet en sort (359.3.e.12).
 *
 * **Elle est TENUE depuis la tranche 1**, là où la tranche 0 la rendait vraie par vacuité :
 * `ZoneId::isOnBoard()` (106, 107 contre 108) garde la boucle des couches, donc une unité au Trash
 * ou en main rend son imprimée quoi qu'elle porte. La garde est **écrite bien qu'elle soit
 * aujourd'hui redondante** — le Cleanup retire les désignations de tout ce qui n'est pas au
 * Battlefield du Combat (323.2.c), donc rien hors du Board n'en porte —, et c'est voulu : elle
 * répond à la règle et non à ce que le seul écrivain du moment fait. La tranche 2 en aura besoin
 * pour de bon, quand un `+2 [M] this turn` ne devra pas suivre une unité au Trash ; elle nommera
 * dans la foulée le look-back de la 359.3.e.13 (`Death from Below`, « *it had 3 [M] or less* »),
 * qui lit la Might **au moment du Kill** et que l'effet tombé avec l'unité ne permettra plus.
 *
 * @see PrintedCharacteristics ce qu'il enveloppe — la couche 0
 * @see MightKeyword           le vocabulaire fermé qu'il applique (807, 814)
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
     * Aujourd'hui : la couche 0, puis les hausses d'Arithmetic que les désignations activent
     * (`#assault-et-shield`). `null` reste « ce n'est pas une Unit » et court-circuite tout le
     * reste — un Gear qui porterait `[Shield 2]` n'a pas de Might à augmenter, et lui en fabriquer
     * une le rendrait tuable par la 323.5.
     */
    public function of(CardInstance $card): ?int
    {
        $printed = $this->printed->mightOf($card);
        if ($printed === null) {
            return null;
        }

        // 711 / 359.3.e.12 — hors du Board, on lit l'imprimée (`#hors-board`).
        if (!$card->zone()->isOnBoard()) {
            return $printed;
        }

        return $printed + $this->arithmeticIncreases($card);
    }

    /**
     * **477.3.e — les hausses d'Arithmetic**, et pour l'instant elles n'ont qu'une source.
     *
     * Les mots-clefs de Might sont parcourus dans l'ordre de leur énumération et **sommés**, ce
     * que la 807.2 impose (« *the values are summed* ») et qui vaut aussi entre les deux : un
     * objet à la fois attaquant et défenseur est impossible aujourd'hui — le Cleanup pose une
     * seule désignation par unité (323.2) — mais additionner est ce que la règle dirait s'il
     * existait, là où prendre le premier trouvé serait un choix que rien ne fonde.
     */
    private function arithmeticIncreases(CardInstance $card): int
    {
        $increase = 0;
        $markers = $card->statusMarkers();

        foreach (MightKeyword::cases() as $keyword) {
            if (!in_array($keyword->marker(), $markers, true)) {
                continue;
            }

            $increase += $this->printed->keywordValue($card, $keyword) ?? 0;
        }

        return $increase;
    }
}
