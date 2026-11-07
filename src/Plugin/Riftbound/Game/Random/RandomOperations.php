<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Random;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * Les opérations que le moteur confie au hasard — le contrat remplaçable de la guideline §9.1
 * (« *aucun contrat remplaçable de source de pioche n'existe* »), task 1.8.
 *
 * **Fermé, et nommé par la règle** : deux formes et rien d'autre, parce que le relevé de tous les
 * appelants de `Boardgame::randomizerFor()` et de `Boardgame::deriveSeed()` n'en montre pas une
 * troisième — chaque tirage du moteur est soit le MÉLANGE d'une liste de cartes, soit le CHOIX
 * d'un index parmi N. Une méthode de plus attend un appelant qui la demande.
 *
 * - {@see shuffle()} — les quatre mélanges de la mise en place (114, deux decks par siège) et
 *   l'ordre aléatoire d'un recyclage de deux cartes ou plus (417.5) ;
 * - {@see pickOne()} — le champ de bataille de chaque siège (487.5) et l'ordre du tour (115).
 *
 * **`$operation` est le nom complet d'une occurrence** (`shuffle:main_deck:0`), un cas de
 * {@see RandomOperation} et ses qualifiants ({@see RandomOperation::qualified()}). Il reste une
 * chaîne et non l'enum, parce que c'est la chaîne qui fonde le flux et qui s'écrit dans le
 * snapshot : **un flux par opération nommée**, la raison que garde le docblock de `randomizerFor()`
 * — un flux partagé avancé d'un compte de tirages ne se restaure pas (un `shuffleArray()` consomme
 * un nombre invisible de valeurs), et un nom par opération fait qu'un recyclage de deux cartes au
 * Mulligan ne décale le mélange de personne d'autre.
 *
 * **Deux implémentations viennent, aucune n'est ici** (règle 4 de `.claude/DECOUPAGE.md`) :
 *
 * - **2.3, seedée** — le hasard d'aujourd'hui, à l'identique de `randomizerFor()` : un `Mt19937`
 *   par `(rngSeed, opération, occurrence)` via `deriveSeed()`, les occurrences comptées dans
 *   `rngOperationCounts`. `pickOne($op, $n)` y vaut `getInt(0, $n - 1)`, `shuffle()` y vaut
 *   `shuffleArray()` — toute autre consommation changerait chaque partie rejouée. Le tirage 115
 *   précède le `Boardgame` : l'implémentation seedée doit pouvoir le servir avant lui et rendre
 *   son compte au constructeur, comme `RiftboundGameSetup` le fait aujourd'hui ;
 * - **2.4, déclarée** — la source de pioche d'un scénario : l'ordre des decks et les index tirés,
 *   écrits par le test, nommés par leur contenu comme `DeclaredMulliganPolicy`.
 *
 * **Le snapshot NE CHANGE PAS** : une partie seedée garde `rngSeed` et `rngOperationCounts`, le
 * schéma d'état reste 1.106, aucun ADR de montée. **⚖️ B1 (confirmé le 2026-11-07) : une partie
 * déclarée n'est JAMAIS persistée** — ni snapshot ni session ; elle vit en mémoire dans un coureur
 * de test, et reprendre depuis une position se fait depuis le snapshot d'une partie seedée.
 */
interface RandomOperations
{
    /**
     * Les mêmes cartes, dans l'ordre que le hasard leur donne pour cette occurrence de l'opération.
     *
     * @param list<CardInstance> $cards
     *
     * @return list<CardInstance>
     */
    public function shuffle(string $operation, array $cards): array;

    /**
     * Un index tiré dans `[0, $count - 1]` pour cette occurrence de l'opération.
     *
     * @param positive-int $count le nombre de possibilités (deux sièges pour 115, les champs de
     *                            bataille fournis pour 487.5)
     */
    public function pickOne(string $operation, int $count): int;
}
