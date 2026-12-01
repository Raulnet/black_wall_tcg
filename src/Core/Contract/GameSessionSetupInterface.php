<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Session\SeatBehaviour;
use App\Core\Session\SeatRequest;
use App\Core\Session\StartedSession;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Le côté « par jeu » du démarrage d'une partie : chaque plugin l'implémente une fois, et
 * `GameSessionService` choisit celui qui supporte le jeu du deck.
 *
 * **Ce qui est générique et ce qui ne l'est pas**, parce que c'est toute la raison d'être de
 * cette interface. Un siège — sa position, qui le contrôle, avec quelle liste — est vrai de
 * tout TCG et vit dans le Core (`SeatRequest`). Ce qu'il faut faire de deux listes pour
 * obtenir une position de départ ne l'est pas du tout : Riftbound tire un premier joueur,
 * choisit un Battlefield parmi trois et distribue quatre cartes, un autre jeu fera autre
 * chose, et aucune de ces phrases n'a sa place dans `src/Core/`.
 *
 * L'écran de création est donc générique lui aussi : il affiche les sièges, et demande au
 * plugin la seule chose qu'il ne peut pas deviner — la liste fermée des comportements qu'un
 * siège CPU peut recevoir.
 *
 * Une implémentation **écrit en base** (c'est son travail : ouvrir la session, poser le
 * snapshot d'ouverture) mais ne connaît ni HTTP ni Twig. La règle du jeu elle-même vit encore
 * un cran plus bas, dans un service que le simulateur appelle sans passer par ici.
 */
#[AutoconfigureTag('app.game_session_setup')]
interface GameSessionSetupInterface
{
    /** Whether this plugin owns the given game — matched on `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * La liste **fermée** des comportements qu'un siège CPU peut recevoir.
     *
     * Fermée au sens fort du projet : un identifiant absent de cette liste est refusé, jamais
     * interprété. C'est ce qui permet à une partie mesurée de nommer la stratégie qui l'a
     * jouée, et à un formulaire de n'offrir que des valeurs qui existent.
     *
     * @return list<SeatBehaviour>
     */
    public function seatBehaviours(): array;

    /**
     * Celui qu'un siège CPU reçoit quand personne n'en nomme — **toujours l'un de ceux
     * ci-dessus**, jamais `null`.
     *
     * L'écran de création le présélectionne parmi `seatBehaviours()` (ADR 0105), et tout
     * appelant qui ne nomme rien le reçoit — la colonne n'est donc jamais nulle pour un siège
     * CPU, sans que le client ait à le fournir.
     */
    public function defaultSeatBehaviour(): string;

    /**
     * Monte la manche et ouvre la session.
     *
     * @param array<int, SeatRequest> $seats les sièges par position
     * @param int|null                $seed  la graine, déjà résolue par `SeedFactory` — le
     *                                       tirage est une décision du Core, qui possède la
     *                                       colonne où elle tient ; `null` pour une partie dont
     *                                       les tirages sont déclarés, qu'un plugin ne reçoit
     *                                       jamais du Core et peut refuser (ADR 0495)
     *
     * @throws \App\Core\Session\Exception\SessionSetupRefusedException quand une règle du jeu
     *                                                                 refuse ces sièges
     */
    public function start(Game $game, array $seats, ?int $seed, string $matchId): StartedSession;
}
