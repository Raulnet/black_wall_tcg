<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\SeatRequest;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Game\GameMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * **Démarrer une partie** — le cas d'usage, au-dessus de la règle du jeu.
 *
 * <a id="deux-couches"></a>
 * **Deux couches, et la frontière est nette :**
 *
 * | Couche | Qui | Ce qu'elle fait |
 * |---|---|---|
 * | règle du jeu | `RiftboundGameSetup` | prend des decks, rend un **`Boardgame`** — rien d'autre |
 * | application | **cette classe** | ouvre une `GameSession`, écrit le snapshot 0, persiste |
 *
 * `RiftboundGameSetup` ne connaît ni session, ni base, ni HTTP : il monte une manche et rend un
 * état. **C'est cette pureté qui rend la simulation possible** — le simulateur appelle exactement
 * ce service-là, garde le `Boardgame` en mémoire et n'écrit rien. Une mesure de 40 000 manches
 * n'est pas 40 000 parties à reprendre.
 *
 * <a id="arret-116"></a>
 * **Une session s'arrête toujours à la règle 116**, et jamais elle ne joue la 117 au montage.
 * C'est la conséquence directe d'un siège humain : un mulligan est une décision de joueur, et une
 * partie qui la prendrait à sa place ne serait pas la sienne. La 117 est donc une **étape de la
 * partie**, appliquée siège par siège sur un `Boardgame` relu d'un snapshot — un siège CPU la
 * résout sans attendre personne, un siège humain attend qu'on la lui demande.
 *
 * Le chemin en un coup de `RiftboundGameSetup` (les deux sièges ou aucun, 110 → 117) reste
 * intact : c'est celui du simulateur, qui veut 7 000 manches par seconde et n'a personne à
 * consulter. Les deux passent par le même `PerformMulligan` en dessous.
 *
 * <a id="iso"></a>
 * **Le simulateur émule l'appel HTTP, il ne double pas le chemin.** Une vraie partie fait
 * `snapshot → Boardgame::fromArray() → service → Boardgame → snapshot` ; le simulateur fait
 * `Boardgame → service → Boardgame`, sans les deux extrémités. Les services du milieu sont **les
 * mêmes objets**, pas deux implémentations qui se ressemblent — c'est la
 * [contrainte iso](../../document/deck-analyse/limits.md#iso), et elle vaut au-delà du mulligan.
 *
 * **Cette classe existait déjà, en méthode privée d'une commande.** L'extraire n'ajoute aucun
 * comportement : elle est la condition pour qu'une route HTTP démarre une partie sans réécrire
 * l'orchestration — ce qui aurait produit deux façons de commencer une manche, exactement ce que
 * la contrainte interdit.
 */
final readonly class RiftboundStartGameSession
{
    public function __construct(
        private RiftboundGameSetup $setup,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Monte la manche **et** l'enregistre.
     *
     * @param array<int, SeatRequest> $seats les sièges par position. Un duel en demande
     *                                       exactement deux, 0 et 1, chacun avec un deck
     *
     * @throws GameSetupFailedException
     */
    public function start(
        Game $game,
        array $seats,
        int $seed,
        string $matchId,
    ): RiftboundStartedSession {
        [$deckOne, $deckTwo] = $this->requireDecks($seats);

        // Aucune politique n'est passée : voir « arrêt 116 » ci-dessus. Le setup s'arrête après
        // la distribution des mains, et la 117 devient une étape que les sièges accomplissent.
        $result = $this->setup->setUp(
            $matchId,
            $seed,
            $deckOne,
            $deckTwo,
            $seats[0]->displayName,
            $seats[1]->displayName,
        );

        $session = (new GameSession())
            ->setGame($game)
            ->setMode(GameMode::Duel1v1->value)
            // task 3.6 — la graine que le PLATEAU dit, qui lève sur une partie déclarée : `game_sessions` ne
            // porte jamais une partie qui ne se rejoue pas depuis sa graine (`Boardgame` `#la-graine-d-une-session`).
            ->setRngSeed($result->game->replaySeed())
            ->setStatus(SessionStatus::Setup)
        ;

        foreach ($seats as $seat) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($seat->position)
                    ->setController($seat->controller)
                    ->setBehaviour($seat->behaviour)
                    ->setDisplayName($seat->displayName)
                    ->setDeck($seat->deck)
                    // Recopié tel quel, sans être exigé : seul le chemin HTTP connaît une
                    // identité, et la commande monte des parties dont aucun siège n'en a.
                    ->setUser($seat->user),
            );
        }

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($result->game, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $snapshot = (new GameSnapshot())
            ->setSequence(0)
            ->setState($state)
            ->setSchemaVersion($state['schemaVersion'])
            ->setTurnNumber($result->game->turnNumber())
            ->setPhase($result->game->currentPhase()->value)
        ;
        $session->addSnapshot($snapshot);

        $this->entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $this->entityManager->persist($seat);
        }
        $this->entityManager->persist($snapshot);
        $this->entityManager->flush();

        return new RiftboundStartedSession($session, $snapshot, $result);
    }

    /**
     * Les deux decks, dans l'ordre des positions — et le refus quand il en manque un.
     *
     * `RiftboundGameSetup` prend deux decks parce qu'un duel se joue à deux listes ; les sièges
     * portent bien plus, mais lui n'a que faire de qui décide. Le refus est ici et non chez lui :
     * un siège sans deck est une demande incomplète, pas une règle du jeu enfreinte.
     *
     * @param array<int, SeatRequest> $seats
     *
     * @return array{0: Deck, 1: Deck}
     *
     * @throws GameSetupFailedException
     * @throws \App\Plugin\Riftbound\Exception\DeclaredBehaviourOnSessionPath
     */
    private function requireDecks(array $seats): array
    {
        $decks = [];
        foreach ([0, 1] as $position) {
            if (!isset($seats[$position])) {
                throw new GameSetupFailedException(
                    sprintf('A duel needs a seat at position %d.', $position),
                    '110',
                );
            }

            if ($seats[$position]->controller === SeatController::Cpu && $seats[$position]->behaviour === null) {
                // Un siège CPU sans comportement ne sait rien décider. Le refus est ici plutôt
                // qu'un défaut silencieux : une partie mesurée doit pouvoir nommer la stratégie
                // qui l'a jouée.
                throw new GameSetupFailedException(
                    sprintf('The CPU at seat %d has no named behaviour.', $position),
                    '117',
                );
            }

            // task 3.6 — une session se rejoue depuis sa graine : aucun siège n'y répond par une déclaration
            // (`DeclaredBehaviourGuard` `#jamais-sur-le-chemin-de-session`).
            DeclaredBehaviourGuard::assertNotDeclared($position, $seats[$position]->behaviour);

            $deck = $seats[$position]->deck;
            if ($deck === null) {
                throw new GameSetupFailedException(
                    sprintf('The seat at position %d has no deck.', $position),
                    '110',
                );
            }

            $decks[$position] = $deck;
        }

        return [$decks[0], $decks[1]];
    }

}
