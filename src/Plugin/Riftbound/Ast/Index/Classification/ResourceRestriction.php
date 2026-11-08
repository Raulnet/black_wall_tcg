<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La restriction d'usage d'une source de ressources** — ce que la ressource produite peut payer : le cinquième
 * des cinq axes de {@see ResourceSource}, que Raulnet a ajouté sur l'exemple d'Ornn, Fire Below the Mountain
 * (SFD-189 : « *Use only to play or activate gear* », `docs/etude/fiches/07-bilan.md`, Q27).
 *
 * <a id="cas"></a>
 * ## Quatre cas, lus sur `useRestriction.purposes` de l'artefact
 *
 * - `none` — pas de `useRestriction`, ou une restriction sans `purposes` (une fréquence, une condition : celle-ci
 *   est la `condition` de la source, jamais une restriction) ;
 * - `spells_only` — `purposes` ne nomme que `spell` (`[{action: play, cardTypeIds: [spell]}]`, cinq faces) ;
 * - `units_only` — `purposes` ne nomme que `unit` (jouer ou activer une unité, trois faces) ;
 * - `named_type` — `purposes` nomme un autre type, ou plusieurs (`gear` pour Ornn, `unit` + `gear`) : le type
 *   reste dans le nœud, la source ne dit que qu'il y en a un.
 *
 * Une restriction à une **fenêtre** (`purposes: [{window: showdown}]`, trois faces) n'est pas un type : aucun cas
 * ne la porte, et le lecteur (2.1) la compte non lue plutôt que de la ranger en `none`.
 *
 * Une restriction ne porte que sur une ressource de la **réserve** (165) : une rune sur le plateau n'est pas
 * dépensée, elle produit ({@see ResourceForm::isPooled()}).
 *
 * <a id="ferme"></a>
 * ## Fermé
 *
 * Ajouter un cas est une **montée de version de l'index général** (section `classification`, E2 1.5).
 */
enum ResourceRestriction: string
{
    /** Aucune restriction d'usage. */
    case None = 'none';

    /** Ne paie que le jeu d'un sort. */
    case SpellsOnly = 'spells_only';

    /** Ne paie que le jeu ou l'activation d'une unité. */
    case UnitsOnly = 'units_only';

    /** Ne paie qu'un autre type nommé par le nœud (gear…). */
    case NamedType = 'named_type';
}
