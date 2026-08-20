<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Session\AdvancedStep;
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
 * `awaiting` — quoi demander, et à qui — et le front envoie une action **par son identifiant**
 * sans jamais calculer la légalité. Toute autre répartition obligerait à réimplémenter les règles
 * en JavaScript, donc à en maintenir deux versions qui divergeraient.
 *
 * <a id="plus-d-enumeration"></a>
 * **L'identifiant est COMPOSÉ par le client et non pioché dans une liste** (sous-tranche 5.5 de la
 * task-19, 2026-08-20). La projection de Riftbound servait un `legalActions` à côté d'`awaiting` ;
 * elle ne le sert plus, et l'absence de la clef est le contrat. Le geste n'a pas changé de nature
 * pour autant — un identifiant composé est **vérifié contre l'offre du moteur** par `apply()`
 * ci-dessous, donc rien ne devient « accepté parce que bien formé », et le navigateur ne dérive
 * toujours aucune légalité : il rend `awaiting`, il envoie un mot, il lit le refus.
 *
 * C'est la doctrine que le contrat de paiement avait déjà appliquée à ses rangs — le serveur ne
 * pré-compose jamais un coup pour que le client en rejoue un —, poussée jusqu'au bout. Un second
 * jeu qui implémenterait cette interface n'a donc **aucune** liste d'actions à sérialiser.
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
     * Joue une action que le moteur offre, désignée par son identifiant, et écrit le snapshot qui
     * en résulte.
     *
     * L'identifiant suffit, et c'est **ici** que sa légalité s'établit : le plugin réénumère son
     * offre et vérifie que le mot en fait partie (`#plus-d-enumeration`). Un client qui enverrait
     * des paramètres libres rouvrirait la porte que cette appartenance ferme — la garde est
     * l'appartenance à l'offre, jamais la forme de la chaîne.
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

    /**
     * Fait avancer la partie **d'un seul pas** — un pas étant tout ce qui se produit sans qu'on le
     * demande à personne : une décision de siège CPU, ou une tâche que les règles imposent.
     *
     * Elle existe parce qu'un siège CPU n'a personne pour poster à sa place, et que le refus
     * inter-sièges d'`apply()` interdit — à raison — que l'humain le fasse. Sans elle, une partie
     * humain contre CPU s'arrête sur la première décision de la machine et n'en repart jamais.
     *
     * <a id="un-pas"></a>
     * **Un pas, et pas « jusqu'à ce que ».** Elle bouclait, et le prix se voyait à l'écran : une
     * réponse portait plusieurs choses déjà faites, dont on ne pouvait montrer que le résultat
     * cumulé. Le client rappelle maintenant tant qu'un pas revient, ce qui lui donne le **rythme**
     * sans lui donner la **décision** — la répartition de `docs/getdesign.md` §12.12 poussée
     * jusqu'au bout. Et comme chaque pas écrit son propre snapshot, la suite des états est déjà le
     * flux que le replay rejouera : pas d'`events[]` en parallèle, donc pas les deux structures
     * que §12.12 interdit.
     *
     * **C'est une étape de la partie, pas une étape du montage**, et la distinction est celle que
     * `RiftboundGameSetup` défend : une session s'arrête toujours à la règle 116, quels que soient
     * ses sièges. Ce qui vient après est joué siège par siège sur un état relu, ce que cette
     * méthode fait — d'où sa place dans le contrat *jouer* et non dans le contrat *monter*.
     *
     * Appelée après la création, après chaque action humaine, et par la route qui l'expose —
     * **jamais depuis un `GET`** : une lecture qui ferait avancer une partie rendrait deux
     * ouvertures d'onglet différentes.
     *
     * @return AdvancedStep|null le pas accompli, ou `null` quand il n'y en avait pas : la partie
     *                           attend quelqu'un, ou elle est finie. `project()` dit laquelle
     *
     * @throws \App\Core\Session\Exception\SessionActionRefusedException un pas que le moteur ne
     *                                                                  peut pas faire — un siège
     *                                                                  CPU sans comportement, par
     *                                                                  exemple. C'est un refus de
     *                                                                  règle, pas une panne
     */
    public function advance(GameSession $session): ?AdvancedStep;
}
