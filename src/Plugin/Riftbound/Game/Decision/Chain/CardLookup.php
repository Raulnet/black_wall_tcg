<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Ce que l'offre ne dit pas d'une action, et que le regroupement demande** — E3/2.12. {@see OptionGrouper} lit une
 * {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView} : chaque `OfferedAction` porte son identifiant
 * opaque, son genre, l'instance qu'elle désigne (`instanceId`) et la Location qu'elle nomme (`destination`), mais
 * **jamais la carte imprimée** (`OfferedAction#le-geste-visible`), ni ce qu'elle paie.
 *
 * <a id="ce-que-l-offre-porte-deja"></a>
 * ## Ce que l'offre porte déjà, et que ce contrat ne redemande pas
 *
 * - le **genre** : `OfferedAction::$kind` ;
 * - le **lieu** : `OfferedAction::$destination`, que `MainPhaseViewFactory` recopie pour **tout** genre qui en nomme
 *   un — `play:` (355.2), `move:` (144), `move_group` (144.3), `hide:` (422). Le regroupeur le lit en premier ;
 *   {@see self::targetOf()} n'est demandé que quand il est absent.
 *
 * <a id="ce-qu-il-demande"></a>
 * ## Ce qu'il demande — trois questions, et ce que la 3.6 y répondra
 *
 * - {@see self::printedCardOf()} — la carte imprimée d'une instance (`ogn-043-298`), la clef du niveau (1) et la
 *   carte que l'index du deck et la classification connaissent. `null` : l'instance ne se lit pas ;
 * - {@see self::paidRunesOf()} — un **jeton** par rune payée (`OptionGroup#normalisation`). **En E3 l'arbitre ne
 *   sait pas encore ce qu'une action paie** : une `OfferedAction` est un geste avant paiement, le Rune Pool se remplit
 *   par des `add:` séparés. L'implémentation de la 3.6 rend donc `[]`, et le niveau (1) compare des clefs à `paid`
 *   vide — une équivalence plus large que Q26 (« *runes identiques* »), dite ici plutôt que devinée ;
 * - {@see self::targetOf()} — ce que l'action désigne au-delà de sa carte quand l'offre ne nomme aucun lieu : la
 *   capacité d'un `activate` (377), le verbe d'un `add` ou d'une annulation (`exhaust`, `recycle`, `ready` — 430,
 *   164.2). `null` : rien.
 *
 * Le contrat est **pur** : il ne lit ni le plateau ni la base ; c'est l'arbitre (`Service/GameSetup/`, 3.6) qui
 * l'implémente depuis la copie, et les tests le déclarent (`DeclaredCardLookup`).
 */
interface CardLookup
{
    /** La carte imprimée de l'instance `$instanceId`, ou `null` si elle ne se lit pas. */
    public function printedCardOf(string $instanceId): ?string;

    /**
     * Un jeton par rune payée par l'action `$actionId` — `[]` quand elle ne paie rien, et toujours `[]` en E3.
     *
     * @return list<string>
     */
    public function paidRunesOf(string $actionId): array;

    /** Ce que l'action désigne au-delà de sa carte quand l'offre ne nomme aucun lieu, ou `null`. */
    public function targetOf(string $actionId): ?string;
}
