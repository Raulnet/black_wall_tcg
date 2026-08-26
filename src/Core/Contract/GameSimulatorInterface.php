<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\SimulatedMatch;
use App\Core\Simulation\SimulationRequest;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * **Dérouler une partie entière sans rien écrire** — le neuvième contrat de `Core/Contract/`, et le
 * premier dont la valeur soit de ne RIEN laisser derrière lui.
 *
 * <a id="pourquoi-deux"></a>
 * ## Il ne remplace pas `{jeu}:game:measure`, et le ⚖️ dit pourquoi
 *
 * ⚖️ n°1 de la task-36 (Raulnet, 2026-08-25, **option A**) : les deux existent. `game:measure` reste
 * la mesure **publiée** — ses ~800 snapshots par partie sont relisibles, son journal dit qui a
 * décidé quoi parmi quoi, et c'est ce qui rend `.agent/moteur.md` vérifiable après coup. Celui-ci
 * est l'**intrant** d'un optimiseur, qui joue des centaines de parties dont personne ne relira
 * aucune.
 *
 * **« Une seconde façon de jouer un pas est interdite ; une seconde façon de NE PAS écrire ne l'est
 * pas, tant que le pas est le même. »** C'est la formulation du ⚖️, et elle est tenue par la
 * structure plutôt que par une promesse : l'implémentation Riftbound appelle le **même**
 * `RiftboundAdvanceSession::advance()` que `POST /api/sessions/{id}/advance`, avec les mêmes
 * politiques, le même moteur de tour et le même aller-retour de sérialisation. Ce qui change est
 * **où** l'état atterrit.
 *
 * La preuve n'est pas dans ce docblock : `RiftboundGameSimulatorTest` déroule les 30 graines de la
 * paire de référence par les deux chemins et compare la suite **graine par graine**. Deux chemins
 * qui divergeraient d'un tour feraient rougir ce test, et c'est le seul garde qui compte.
 *
 * <a id="pas-de-nom-de-jeu"></a>
 * ## Aucun nom de jeu, comme les huit autres
 *
 * Même forme que `GameSessionPlayInterface` et `DeckChainsInterface` : le Core itère sur les
 * implémentations taguées et demande à chacune si elle supporte ce jeu-là. Un `behaviour` reste une
 * chaîne **opaque** ({@see \App\Core\Simulation\SimulationRequest}), un `SimulatedMatch` ne porte
 * qu'un index de siège et trois entiers, et rien ici ne sait ce qu'est un tour de Riftbound.
 *
 * **Deux des trois jeux chargés n'ont qu'un règlement**, donc `supports()` a un sens réel : leur
 * demander de simuler rendrait un `SimulatedMatch` inventé.
 */
#[AutoconfigureTag('app.game_simulator')]
interface GameSimulatorInterface
{
    /** Vrai quand ce plugin sait dérouler une partie de ce jeu sans base de données. */
    public function supports(Game $game): bool;

    /**
     * Monte la manche, la déroule jusqu'au bout, et rend ce qui s'y est passé.
     *
     * **Elle n'écrit rien** — ni session, ni snapshot, ni décision — et c'est le contrat entier.
     * Les decks arrivent par la requête, donc lus **une fois** par l'appelant : les résoudre ici à
     * chaque partie ferait de « sans écriture » un « sans écriture mais avec deux requêtes par
     * manche », ce qui n'est pas la même promesse.
     *
     * @throws \RuntimeException quand la manche ne peut pas être montée, ou quand le moteur tourne
     *                           en rond — un plafond qui **lève** plutôt qu'un chiffre inventé,
     *                           la discipline du point fixe de `Cleanup`
     */
    public function simulate(SimulationRequest $request): SimulatedMatch;
}
