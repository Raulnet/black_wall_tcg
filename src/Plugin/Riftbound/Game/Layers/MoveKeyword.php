<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Les mots-clefs qui ajoutent une DESTINATION au Standard Move** — Ganking (810), le seul du
 * règlement, et le vocabulaire fermé que `StandardMove` applique.
 *
 * ```
 * 810.1.     Ganking is a Passive Ability keyword.
 * 810.1.a.   It is present on Units.
 * 810.1.b.   It is functionally short for "I may move to a battlefield from another battlefield
 *            with a standard move."
 * 810.1.c.   It is a passive ability that adds permissions to the Unit's Standard Move.
 * 810.1.c.1. It does not restrict or remove options from the Unit's Standard Move.
 * 810.1.c.2. It does not have an activation cost.
 * 810.2.     Multiple instances of Ganking are redundant.
 * 810.3.     Ganking, and whether or not a unit has Ganking, is a characteristic of the Unit and
 *            may be checked or referenced by other Game Effects.
 * 144.4.c.1. Units with Ganking may use their Standard Move to Move from Battlefield to
 *            Battlefield.
 * ```
 *
 * <a id="le-fait-est-ailleurs"></a>
 * ## ⚠️ La permission est écrite dans la 810.1.b et la 144.4.c.1, PAS dans la 810.1.c.1
 *
 * Le cadrage de la task-28 citait « *810.1.c.1. A Unit with Ganking may perform a Standard Move
 * from one Battlefield to another* » ; le règlement écrit à ce numéro **l'exact contraire d'une
 * permission** — « *It does not restrict or remove options* », c'est-à-dire la garantie que le
 * mot-clef n'est qu'un ajout. La permission elle-même est à deux endroits, et les deux sont cités
 * ci-dessus. Démenti daté du 2026-08-25, vérifié au `grep` comme la task-26 l'avait été avant.
 *
 * Ce que la vraie 810.1.c.1 apporte est meilleur que ce que le cadrage lui prêtait : elle **borne**
 * le travail. Un mot-clef qui n'enlève rien se lit dans `StandardMove::destinations()` comme une
 * branche qui s'**ajoute** aux 144.4.a et 144.4.b, jamais comme une condition qui les remplace — et
 * c'est ce qui rend la tranche sûre à écrire.
 *
 * <a id="redondant"></a>
 * ## Un booléen et pas un compteur — 810.2 contre 807.2
 *
 * `MightKeyword` porte un **X** que la 807.2 fait sommer ; celui-ci n'en porte aucun, parce que la
 * 810.2 dit « *redundant* » : deux sources de Ganking ne donnent pas deux fois la permission, elles
 * donnent la même. C'est la distinction que `GrantableKeyword` `#pas-de-predicat` porte par la
 * **famille** plutôt que par un prédicat, et sa conséquence est visible dans les deux sens :
 *
 * - la lecture est `KeywordsResolver::has()`, un booléen, jamais une somme ;
 * - le compilateur **refuse** un `[Ganking 2]` imprimé comme un `grant_keyword:ganking` à montant
 *   (`:valued`, `grant_keyword:amount:*`). Aucun des 26 nœuds imprimés ni des 29 nœuds accordés du
 *   corpus n'en porte, ce qui est mesuré et non supposé — le contrôle garde la règle plutôt qu'un
 *   cas.
 *
 * <a id="une-caracteristique"></a>
 * ## 810.3 est ce qui l'autorise à vivre dans `Game/Layers/`
 *
 * « *is a **characteristic** of the Unit* », mot pour mot — donc Ganking relève du même appareil que
 * la Might : une valeur imprimée (couche 0, `PrintedCharacteristics`) que la couche Ability de la
 * 479.3 peut **accorder**. Le ranger ailleurs aurait demandé un second endroit où lire un mot-clef
 * accordé, c'est-à-dire la seconde liste que `ActiveEffect` `#deux-couches` refuse déjà.
 *
 * @see KeywordsResolver le lecteur qui somme l'imprimé et l'accordé (810.2 : en booléen)
 * @see \App\Plugin\Riftbound\Game\Action\StandardMove le seul appelant, à la 144.4.c.1
 */
enum MoveKeyword: string implements GrantableKeyword
{
    /** 810 — « *I may move to a battlefield from another battlefield with a standard move* ». */
    case Ganking = 'ganking';

    public function rule(): string
    {
        return match ($this) {
            self::Ganking => '810',
        };
    }
}
