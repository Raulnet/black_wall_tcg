<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\SpecialCleanup;

/**
 * Rule 317.2 — l'Expiration Step, et avec elle la passation de la 317.3 au Turn Player suivant.
 *
 * <a id="special"></a>
 * ## Ce n'est pas un traitement de fin de tour, c'est un **Special Cleanup**
 *
 * ```
 * 317.2.a. Invoke an Ending Special Cleanup.
 * 317.2.b. Insert "3c. Heal all Units."
 * 317.2.c. Insert "3d. All 'this turn' effects expire simultaneously."
 * 317.2.d. Insert "3e. Each player's Rune Pool empties. Any unspent Energy and Power are lost."
 * 317.2.e. The following Task becomes Outstanding:
 * 317.2.f. 1. If any items underwent the FEPR process, return to the start of the Expiration Step
 * ```
 *
 * Cette classe faisait le quart du travail à la main (317.2.d) et nommait les trois autres lignes
 * en creux. Elle en fait maintenant zéro : elle **invoque** le Cleanup, qui exécute ses quatorze
 * sous-étapes plus les trois insérées à la place que leur numérotation leur donne — 3c, 3d et 3e
 * viennent après 3a (le Kill) et avant 4. Ce déplacement est tout l'intérêt de la task-05 : une fin
 * de tour n'est pas une routine à part, c'est un Cleanup avec trois lignes en plus.
 *
 * **La numérotation change un comportement, pas seulement une organisation** : soigner (3c) après
 * avoir tué (3a) fait qu'une unité à Lethal Damage meurt bel et bien à la fin du tour. L'ordre
 * inverse — soigner d'abord — l'aurait sauvée, et c'est le genre d'erreur qu'aucun test de zone
 * n'attrape.
 *
 * <a id="ce-qui-reste-vide"></a>
 * ## Ce qui reste vide, et où c'est désormais nommé
 *
 * | 317.2 | Ce qu'elle demande | Où |
 * |---|---|---|
 * | b | Heal all Units | **fait** — `Cleanup::healAllUnits()`, et rien ne blesse encore (355.8) |
 * | c | les effets « ce tour » expirent | vide — rien n'en crée, `Cleanup::expireThisTurnEffects()` |
 * | d | chaque Rune Pool se vide | **fait** — `Cleanup::emptyRunePools()`, pour **chaque** siège |
 * | f | si des items ont fait FEPR, recommencer | vide — voir ci-dessous |
 *
 * **La 317.2.f n'est pas le point fixe de la 322**, et les confondre serait une erreur : la 322
 * répète le **Cleanup** tant qu'il constate quelque chose (c'est écrit, dans `Cleanup`), tandis que
 * la 317.2.f répète l'**Expiration Step entière** si un Chain Item a traversé la FEPR. Elle suppose
 * donc qu'un item puisse être posé pendant cette étape — un Deathknell de fin de tour, une capacité
 * qui écoute la fin du tour — ce qu'aucune carte exécutable du corpus ne fait encore : les quatre
 * écoutantes écoutent `card_played` et `held`. Ce qui la débloque est le premier déclenchement
 * réellement posé ici, et le compte à surveiller est celui d'`riftbound:effects:coverage`.
 */
final class ExpireTurn
{
    public function __construct(
        private readonly Cleanup $cleanup,
    ) {
    }

    /**
     * @return array{cleared: list<int>, nextTurnPlayer: int, turnNumber: int, cleanup: array<string, mixed>}
     */
    public function apply(Boardgame $game): array
    {
        // 317.2.a — et le Cleanup fait le reste, 3c/3d/3e comprises.
        $report = $this->cleanup->invokeSpecial($game, SpecialCleanup::EndOfTurn);

        // Le compteur de Recycle par tour expire avec les ressources qu'il expliquait : une fois le
        // Power perdu (3e ci-dessus), une rune recyclée est une carte de deck comme une autre et un
        // compteur qui la montrerait encore promettrait une reprise que les règles refusent. Voir
        // `Boardgame::recycledRunes()`.
        $game->clearRecycledRunes();

        // 323.1 a pu conclure la partie pendant ce Cleanup (474). Rendre la main au joueur suivant
        // relancerait alors un tour après la fin — 196 : « When a player wins the game, the game
        // ends. »
        // L'horloge du mode (task 3.3) : le tour fini est compté, et le dernier tour supplémentaire peut conclure la
        // partie ici, avant la passation (`Boardgame::endTurnOnTheClock()`). Une horloge inerte ne fait rien.
        if (!$game->isGameOver()) {
            $game->endTurnOnTheClock();
        }

        if (!$game->isGameOver()) {
            // 317.3 — « The next player with their Turn queued becomes the Turn Player. » Le
            // pointeur de phase repart à Awaken avec lui, ce qui est la règle 315 qui recommence et
            // non une commodité de la méthode.
            $game->advanceToNextTurn();
        }

        return [
            // 317.2.d, sous son nom d'origine : c'est le champ que les pas de partie portent déjà.
            'cleared' => $report->poolsEmptied,
            'nextTurnPlayer' => $game->turnPlayerIndex(),
            'turnNumber' => $game->turnNumber(),
            'cleanup' => $report->toArray(),
        ];
    }
}
