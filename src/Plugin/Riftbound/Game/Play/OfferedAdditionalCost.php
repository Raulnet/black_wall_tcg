<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **356.2.b.1 « *or another card* » — un coût additionnel OPTIONNEL qu'un objet du Board offre à d'autres
 * cartes** (task-206, `Dragon Roost` : « *Any player may pay [A][A] as an additional cost to play a Dragon. If
 * they do, they play it to this battlefield.* »).
 *
 * ```
 * 356.2.b.1. Some Optional Costs specified by Passive Abilities on the card being played or another card are
 *            Non-Mandatory, and must be paid only if the player made the choice to pay them in step 2.
 * 355.2.b.   Some Game Effects may grant players permission to play Units to locations that are not normally
 *            Valid. Such locations become Valid for the purposes of Playing the Unit.
 * 190.6.a.   While a Battlefield is Controlled, its Controller controls its Abilities unless that ability
 *            indicates another player does.
 * ```
 *
 * <a id="pour-tout-joueur"></a>
 * ## Pour TOUT joueur, et pour X lieu, X tag
 *
 * Le payeur est écrit « *Any player* » (190.6.a : la capacité dit elle-même qui l'emploie), donc ni le contrôle
 * du lieu ni le siège qui joue ne bornent l'offre. Ce que la carte jouée doit être est une POPULATION — des tags
 * imprimés (133.8) et des types — lue par `admits()` ; le montant est une ressource que la 163 compte.
 *
 * <a id="la-location-imposee"></a>
 * ## Payer impose la Location (355.2.b)
 *
 * « *If they do, they play it to this battlefield* » : la décision de l'étape 2 rend valide une Location qui ne
 * l'était pas (355.2.b) ET la fixe — la forme n'existe qu'avec elle. `$toItsBattlefield` le dit, et
 * `PlayCard::begin()` en tire la Location exigée depuis la provenance ({@see FormProvenance}).
 */
final readonly class OfferedAdditionalCost
{
    /**
     * @param list<string> $tags  133.8 — les tags qu'une carte doit TOUS imprimer (vide : aucun n'est exigé)
     * @param list<string> $types 140 / 351 — les types admis (vide : tous)
     */
    public function __construct(
        public CardCost $cost,
        public array $tags,
        public array $types,
        public bool $toItsBattlefield,
    ) {
    }

    /**
     * La carte jouée appartient-elle à la population que la passive taxe ?
     *
     * @param list<string> $types les types imprimés de la carte jouée
     * @param list<string> $tags  ses tags imprimés
     */
    public function admits(array $types, array $tags): bool
    {
        if ($this->types !== [] && array_intersect($this->types, $types) === []) {
            return false;
        }

        // 133.8 — un tag se compare sans la casse : l'artefact écrit « *Dragon* » tel qu'imprimé, le lecteur des
        // caractéristiques imprimées rend l'identifiant du dictionnaire (`dragon`).
        $printed = array_map(mb_strtolower(...), $tags);

        foreach ($this->tags as $tag) {
            if (!in_array(mb_strtolower($tag), $printed, true)) {
                return false;
            }
        }

        return true;
    }
}
