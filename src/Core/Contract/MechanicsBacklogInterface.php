<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Le **backlog des mécaniques** d'un jeu : ce que son moteur ne sait pas encore faire, ordonné
 * par ce que chaque chantier débloquerait.
 *
 * <a id="ce-quil-repond"></a>
 * ## La question à laquelle il répond, et qu'aucune mesure existante ne posait
 *
 * Trois listes fermées disent déjà **ce que le moteur ne sait pas faire** — le vocabulaire des
 * effets et ses handlers, les motifs de refus du compilateur, les événements que le corpus écoute
 * et que rien ne crie. Aucune ne dit **ce qu'un chantier débloquerait** : « si j'écris X, combien
 * de cartes deviennent jouables, et lesquelles ? ». C'est cette question-là, et elle ne se
 * répondait jusqu'ici que par une sonde jetable.
 *
 * <a id="un-plafond"></a>
 * ## Le compte rendu est un PLAFOND, et l'implémentation doit le dire
 *
 * Un compilateur s'arrête au premier refus, donc « X est le seul obstacle de cette carte » veut
 * dire « toutes ses capacités refusées le sont sur X » — et une capacité peut cacher un second
 * refus derrière le premier. `soleObstacle` **ordonne des chantiers, il ne promet aucun compte**,
 * exactement comme `{jeu}:mulligan:oracle` publie un plafond en le disant à chaque run. Une
 * implémentation qui présenterait ce nombre comme une promesse ferait de l'outil un devin.
 *
 * <a id="core-ne-lit-pas"></a>
 * ## Le Core transporte, il ne lit pas
 *
 * `mechanic`, `family` et `detail` sont des **identifiants opaques du plugin**, le contrat de
 * `session_decisions.kind` et de `DeckChainsInterface` `#core-ne-lit-pas` : le vocabulaire des
 * refus d'un jeu n'a aucune raison d'être celui d'un autre, et un enum côté Core devrait énumérer
 * celui de tous. Ce que ce contrat fixe est *qu'*un jeu sait répondre et **la forme** de sa
 * réponse, jamais son contenu.
 *
 * Un jeu qui n'implémente pas cette interface n'a pas de backlog **et ce n'est pas une erreur** :
 * Magic n'a ni corpus, ni artefacts, ni compilateur (`.agent/plugin.md`, « règlement seul »).
 * Cyberpunk TCG l'implémente, lu de son registre du moteur par Set, et un registre qui exécute
 * toutes ses lignes rend un backlog vide, qui est une réponse. L'appelant interroge donc
 * {@see \App\Core\Mechanics\MechanicsBacklogService::supports()} avant de rendre quoi que ce soit
 * — « ce jeu ne dérive rien » et « ce jeu n'a rien à dériver » sont deux réponses opposées, et un
 * rapport vide les confondrait.
 *
 * Une implémentation doit être **pure** : aucune persistance, aucune horloge, aucun aléa. Elle lit
 * un corpus et rend ce que son moteur en refuse.
 *
 * @phpstan-type BacklogRow array{
 *     mechanic: string,
 *     family: string,
 *     detail: string,
 *     rule: string|null,
 *     cards: array{first: int, soleObstacle: int, shared: int},
 *     soleObstacleCards: list<array{id: string, name: string}>,
 *     sharedCards: list<array{id: string, name: string}>
 * }
 */
#[AutoconfigureTag('app.mechanics_backlog')]
interface MechanicsBacklogInterface
{
    /** Ce jeu sait-il dériver un backlog de mécaniques ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Les mécaniques manquantes de ce jeu, une ligne par chantier nommable.
     *
     * Aucune clef ne classe ni ne pondère : il n'y a ni `priority`, ni `severity`, ni score —
     * une priorité serait une opinion, là où les trois comptes sont mesurés. L'ordre de la liste
     * est celui du plus grand `soleObstacle`, ce qui est un tri sur une mesure et non un verdict.
     *
     * Les trois comptes répondent à trois questions distinctes :
     *
     * - `first` — les cartes dont c'est le **premier** refus. C'est la seule colonne comparable à
     *   une mesure de couverture au grain de la carte ;
     * - `soleObstacle` — les cartes dont **toutes** les capacités refusées le sont sur cette
     *   mécanique. Le plafond de `#un-plafond` : au mieux, ce chantier les fait entrer ;
     * - `shared` — les cartes que cette mécanique bloque **parmi d'autres**. Exact, celui-là :
     *   l'écrire ne suffira pas à les faire entrer.
     *
     * @return list<BacklogRow>
     */
    public function backlog(Game $game): array;
}
