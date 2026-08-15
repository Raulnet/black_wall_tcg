<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * **Exécuter une action discrétionnaire de Main Phase** (410.1) — la 305, l'une des deux capacités
 * de la 164.2, la 353 ou la 144.
 *
 * <a id="un-seul-site"></a>
 * ## Pourquoi elle est sortie de `RiftboundApplySessionAction`
 *
 * Elle y était une méthode privée, ce qui allait tant qu'**un seul** chemin exécutait ces
 * identifiants : celui d'un humain. Depuis la task-07, un siège CPU en joue aussi — sa politique
 * choisit dans la même liste (`MainPhaseView` `#masquage`), donc il faut bien que quelque chose
 * l'exécute. Les deux chemins qui restaient possibles étaient de la rendre publique là-bas, ou de
 * la recopier ici ; le second aurait donné **deux façons de jouer une carte en Main Phase**, ce
 * que `RiftboundTurnActions` refuse déjà au navigateur et que la stratégie du projet refuse plus
 * fortement encore — analyse, simulation et parties réelles ne se comparent que si elles traversent
 * le même service.
 *
 * L'extraire plutôt que de la rendre publique fait en plus **descendre** le compte de dépendances
 * de son ancienne classe, qui était à treize pour un docblock qui en annonçait douze : `addAbility`
 * et `moveAction` n'y ont plus de raison d'être.
 *
 * <a id="lordre"></a>
 * ## L'ordre de lecture des identifiants n'est pas indifférent
 *
 * `play:` est testé avant `move:` avant `add:` parce que ce sont **trois règles** et que le préfixe
 * le dit : la 353 fait entrer une carte de la main, la 144 déplace un objet déjà sur le plateau
 * (446.3.c, sans toucher la Chain), la 429.2 active une capacité d'une carte du plateau. Ce qui
 * n'est aucun des trois est la 305, la seule action qui n'a pas de carte. `MainPhaseViewFactory`
 * classe dans **le même ordre** — deux ordres différents finiraient par classer une action d'un
 * côté et l'exécuter de l'autre.
 *
 * <a id="deux-controles"></a>
 * ## Deux contrôles et pas un, et ils ne disent pas la même chose
 *
 * `assertExecutable()` (340.1) répond « ce moteur sait-il tout exécuter » **avant** l'appartenance :
 * une carte que le moteur ne sait pas jouer n'est pas dans la liste, donc `assertLegal()` la
 * refuserait déjà — mais par `ActionNotOffered`, qui ne dit que « elle n'y était pas ». Le joueur
 * qui clique une carte parfaitement payable mérite de savoir que c'est le MOTEUR qui ne suit pas,
 * pas son Rune Pool (`RefusalCode::EffectNotExecutable` `#tout-ou-rien`). `assertLegal()` répond
 * ensuite « était-elle offerte ici ».
 *
 * **`assertMovable()` (144) est le troisième, et il est arrivé le 2026-08-16** avec la décision qui
 * pose un refus sur l'action plutôt que sur la carte (`EventProducer` `#grain`) : une unité dont la
 * capacité écoute son propre Move est jouable *à condition* que son Move soit retenu, et le refus
 * doit nommer l'événement qui n'est pas crié plutôt que de se lire comme un `ActionNotOffered`.
 * Trois contrôles pour trois questions, donc, et aucun ne remplace l'appartenance.
 *
 * **Un siège CPU traverse les deux comme un humain**, et c'est voulu : sa politique ne rend qu'un
 * identifiant lu dans la vue, donc les contrôles ne devraient jamais refuser — et le jour où ils
 * refuseraient, ce serait l'énumération et l'exécution qui auraient cessé d'être d'accord, ce qui
 * doit être bruyant plutôt que contourné.
 */
final readonly class RiftboundDiscretionaryAction
{
    public function __construct(
        private RiftboundSeatOffer $seatOffer,
        private RiftboundPlayCardAction $playCard,
        private RiftboundMoveAction $moveAction,
        private RiftboundAddAbilityAction $addAbility,
        private RiftboundTurnEngine $engine,
        private MainPhaseViewFactory $views,
    ) {
    }

    /**
     * Ce que la Main Phase offre à ce siège, **dans le vocabulaire d'une décision** — l'entrée
     * d'une `MainPhasePolicy`.
     *
     * Elle est ici plutôt que sur `RiftboundSeatOffer` parce que c'est la même classe qui
     * **exécute** ce qu'elle propose : offrir et jouer sont les deux moitiés d'un même contrat, et
     * les séparer laisserait une politique choisir dans une liste qu'un autre service traduit — la
     * divergence exacte que `#lordre` interdit.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>} $offer
     */
    public function view(int $seat, array $offer): MainPhaseView
    {
        return $this->views->build($seat, $this->seatOffer->legalActions($offer));
    }

    /**
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function perform(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        $play = RiftboundTurnActions::parsePlay($actionId);

        if ($play !== null) {
            $this->playCard->assertExecutable($board, $seat, $play['instanceId']);
        }

        $move = RiftboundTurnActions::parseMove($actionId);

        if ($move !== null) {
            // 144 / 453 — le pendant exact du contrôle ci-dessus, et pour la même raison
            // (`#deux-controles`) : une unité dont le Move est retenu n'est pas dans la liste, donc
            // `assertLegal()` la refuserait par `ActionNotOffered`. Ce refus-ci nomme l'événement
            // que ce moteur n'émet pas (`RiftboundMoveAction::assertMovable()` `#avant-lappartenance`).
            $this->moveAction->assertMovable($board, $move['instanceId']);
        }

        $this->seatOffer->assertLegal($actionId, $offer);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        if ($play !== null) {
            // 355.2 — la Location vient de l'identifiant, comme la destination d'un `move:`. Une
            // Location que la 355.2.a n'accorde pas n'a pas pu arriver ici : `assertLegal()` ne
            // trouve pas l'identifiant dans la liste, qui n'a déplié que les Locations valides.
            return $this->playCard->play($board, $seat, $play['instanceId'], $base, $play['destination']);
        }

        if ($move !== null) {
            return $this->moveAction->perform($board, $seat, $move['instanceId'], $move['destination']);
        }

        $add = RiftboundTurnActions::parse($actionId);

        return $add === null
            ? $this->engine->pass($board, $seat)
            : $this->addAbility->perform($board, $seat, $add['verb'], $add['instanceId'], $base);
    }
}
