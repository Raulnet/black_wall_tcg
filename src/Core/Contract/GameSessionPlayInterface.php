<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * **Jouer** une partie déjà montée : ce que l'écran a le droit de savoir, et ce qu'il a le droit
 * de faire.
 *
 * La troisième interface de siège après `GameSessionSetupInterface` (monter) et
 * `GameSessionLifecycleInterface` (franchir), et la frontière est toujours la même : le Core
 * possède le transport, le plugin possède la règle. `GameSnapshot::$state` est opaque au Core par
 * contrat — seul le plugin qui l'a écrit sait le relire — donc seul lui peut dire ce que la
 * partie attend et quelles actions sont légales.
 *
 * **Le front affiche, le moteur décide** (`docs/getdesign.md` §12.12). Une projection porte
 * `awaiting` et `legalActions` ; le front rejoue une action **par son identifiant** et ne calcule
 * jamais la légalité. Toute autre répartition obligerait à réimplémenter les règles en
 * JavaScript, donc à en maintenir deux versions qui divergeraient.
 *
 * **`project()` masque, et c'est sa raison d'être plutôt qu'un effet de bord.** Un `Boardgame`
 * contient l'ordre des deux decks, c'est-à-dire la partie entière ; ce qui sort d'ici est ce
 * qu'un joueur assis à la table peut voir. Le même masquage que `MulliganView` doit à une
 * politique d'IA — et à terme la **même** définition, deux définitions dérivant en silence.
 */
#[AutoconfigureTag('app.game_session_play')]
interface GameSessionPlayInterface
{
    /** Whether this plugin owns the given game — matched on `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * L'état masqué qu'un siège a le droit de lire, et les actions qui lui sont ouvertes.
     *
     * @param int|null $forSeat le siège qui regarde, ou `null` pour un spectateur — une partie
     *                          jouée est un résultat de mesure et ce projet publie ses mesures,
     *                          mais un spectateur ne voit aucune main
     *
     * @return array<string, mixed>
     */
    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat = null): array;

    /**
     * Rejoue une des actions que `project()` a listées, et écrit le snapshot qui en résulte.
     *
     * L'identifiant suffit : il désigne une action que le moteur a lui-même énumérée, donc dont
     * la légalité est déjà établie. Un client qui enverrait des paramètres libres rouvrirait la
     * porte que `legalActions` ferme.
     *
     * **`$bySeat` est obligatoire et vient du serveur.** Tenir un siège dans une partie n'est pas
     * la même chose que tenir *celui* qu'elle attend : sans ce paramètre, un joueur pourrait
     * répondre à la place de son adversaire. Le contrôleur le déduit de l'utilisateur
     * authentifié, jamais du payload — un siège que le client nommerait serait un siège dont il
     * pourrait mentir.
     *
     * @throws \App\Core\Session\Exception\SessionActionRefusedException
     */
    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot;
}
