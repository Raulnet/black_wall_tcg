<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionView;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * **Exécuter un geste de la fenêtre de Reactions** (338.1) — la passe de la 338.1.b, ou la carte et
 * la capacité de la 338.1.a.
 *
 * <a id="un-seul-site"></a>
 * ## Pourquoi elle est sortie de `RiftboundApplySessionAction`
 *
 * Elle y était une méthode privée, ce qui allait tant qu'**un seul** chemin exécutait ces
 * identifiants : celui d'un humain. Depuis la task-74, un siège CPU en joue aussi — sa politique
 * choisit dans la même liste ({@see ReactionView} `#masquage`), donc il faut bien que quelque chose
 * l'exécute. C'est mot pour mot ce que {@see RiftboundDiscretionaryAction} `#un-seul-site` a écrit
 * pour la 411.1 à la task-07, et les deux chemins possibles étaient les mêmes : rendre la méthode
 * publique là-bas, ou la recopier ici. Le second aurait donné **deux façons de jouer une Reaction**,
 * ce que la stratégie du projet refuse — analyse, simulation et parties réelles ne se comparent que
 * si elles traversent le même service.
 *
 * <a id="lordre"></a>
 * ## L'ordre de lecture des identifiants n'est pas indifférent
 *
 * La passe est testée en premier parce qu'elle est la seule qui ne touche aucune carte (338.1.b),
 * puis les `add:` du plateau (164.2, 430.3 — `RiftboundTurnActions` `#les-taps-du-showdown`), puis
 * `play:` avant `activate:` — deux règles, deux processus : la 338.1.a.4 renvoie une carte au
 * Process of Play (349), la 338.1.a.2 fait poser à une capacité son propre item (402.1).
 * {@see ReactionViewFactory} classe dans **le même ordre**, sans quoi un geste serait classé d'un
 * côté et exécuté de l'autre.
 *
 * <a id="un-tap-garde-la-priority"></a>
 * ## Un tap garde la Priority, et la vue ne le montre pas
 *
 * Il passe par le **même** exécuteur que la Main Phase et le Showdown ({@see RiftboundAddAbilityAction}) :
 * la 430.2 le résout dès sa finalisation, aucun item n'entre sur la Chain, et la 430.2.a dit que la
 * Priority ne passe pas — le siège la garde pour jouer ce qu'il vient de payer d'avance, et la suite
 * de passes de la 339.1 n'est pas touchée. La vue d'une politique ne porte que les RÉPONSES de la
 * fenêtre (`RiftboundTurnActions::answersIn()`) : un siège CPU ne tape jamais d'avance, il paie sous
 * l'attente `pay`.
 *
 * <a id="deux-controles"></a>
 * ## Deux contrôles et pas un, et ils ne disent pas la même chose
 *
 * `assertExecutable()` (340.1) répond « ce moteur sait-il tout exécuter » **avant** l'appartenance :
 * une carte que le moteur ne sait pas jouer n'est pas dans la liste, donc `assertLegalReaction()` la
 * refuserait déjà — mais par `ActionNotOffered`, qui ne dit que « elle n'y était pas ». Le joueur
 * qui clique une carte parfaitement payable mérite de savoir que c'est le MOTEUR qui ne suit pas,
 * pas son Rune Pool. `assertLegalReaction()` répond ensuite « était-elle offerte **ici** », et c'est
 * là que `[Reaction]` tranche — avec `PlayCard::assertTiming()` derrière, qui refuse en
 * `not_a_reaction` (338.1.a.2) quiconque contournerait la liste.
 *
 * <a id="la-garde-vaut-pour-les-deux-portes"></a>
 * **Un siège CPU passe par les MÊMES deux contrôles**, et ce n'est pas une précaution redondante :
 * c'est ce qui fait qu'une politique qui inventerait un identifiant produit une exception bruyante
 * au lieu d'un coup illégal joué en silence ({@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicy::choose()}
 * `#null`).
 */
final readonly class RiftboundReactionAction
{
    public function __construct(
        private RiftboundSeatOffer $seatOffer,
        private RiftboundPlayCardAction $playCard,
        private RiftboundActivateAction $activateAction,
        private RiftboundAddAbilityAction $addAbility,
        private ReactionViewFactory $views,
    ) {
    }

    /**
     * Ce que la politique de ce siège a le droit de lire — voir {@see ReactionViewFactory}
     * `#scored-on` pour ce que `$scoredOn` coûte et pourquoi son absence est le cas normal.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, activations?: list<RiftboundActivation>} $offer
     */
    public function view(int $seat, array $offer, ?Boardgame $scoredOn = null): ReactionView
    {
        // 430.2.a — `#un-tap-garde-la-priority` : une politique ne voit que les réponses.
        return $this->views->build(
            $seat,
            RiftboundTurnActions::answersIn($this->seatOffer->reactionActions($offer)),
            $scoredOn,
            $this->seatOffer->reactions($offer),
        );
    }

    /**
     * **338.1** — jouer le geste retenu, quel que soit le siège qui l'a retenu.
     *
     * <a id="fenetre"></a>
     * 338.1.a.4 : « *The Card or Activated Ability will be added to the chain as a Pending Item,
     * **following the steps of playing a card*** ». Jouer une Reaction n'est donc pas un chemin
     * voisin de la 353 mais **le** chemin, appelé depuis un autre état — d'où `PlayCard::play()`
     * ici comme en Main Phase, avec l'offre filtrée par la 813.1.c.1 (`RiftboundSeatOffer`
     * `#filtre`).
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, activations?: list<RiftboundActivation>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function perform(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        if ($actionId === ChainProcess::PASS_PRIORITY) {
            return $this->playCard->passPriority($board, $seat);
        }

        $play = RiftboundTurnActions::parsePlay($actionId);
        if ($play !== null) {
            $this->playCard->assertExecutable($board, $seat, $play['instanceId']);
        }

        $this->seatOffer->assertLegalReaction($actionId, $offer);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        // 164.2 / 430.3 — un `[Add]` du plateau, résolu sur-le-champ et sans toucher à la Priority
        // (`#un-tap-garde-la-priority`).
        $add = RiftboundTurnActions::parse($actionId);
        if ($add !== null) {
            return $this->addAbility->perform($board, $seat, $add['verb'], $add['instanceId'], $base);
        }

        // 338.1.a — « *Play a Card **or Activated Ability** that is legally timed* ». La seconde
        // moitié se dispatche APRÈS l'appartenance, comme en Main Phase et pour la même raison :
        // `assertLegalReaction()` a déjà vérifié que la 813.1.c.2 l'y autorise.
        $outcome = $this->activateAction->fromActionId($board, $seat, $actionId, $offer['activations'] ?? []);

        if ($outcome !== null) {
            return $outcome;
        }

        // `assertLegalReaction()` n'a laissé passer que la passe et les `add:` (traités plus haut),
        // un `play:` et un `activate:` (traité juste au-dessus), donc `$play` ne peut plus être nul. Une
        // `LogicException` plutôt qu'un refus : ce serait l'énumération et l'exécution qui auraient
        // cessé d'être d'accord, pas un joueur en tort.
        $play ??= throw new \LogicException('Rule 338.1: the reaction window offered an action nothing plays.');

        // 813.3.a — « *Playing **Units** with Reaction still has the inherent restrictions of
        // playing Units without Reaction* » : la 355.2 s'y applique telle quelle, donc la Location
        // traverse ici comme en Main Phase.
        return $this->playCard->play(
            $board,
            $seat,
            $play['instanceId'],
            $base,
            $play['destination'],
            // 356.2.b.1 — voir `RiftboundTurnActions` `#troisieme-segment` : un coût additionnel
            // optionnel est un choix de l'étape 2, donc il voyage dans l'identifiant.
            $play['additionalCost'],
            // 356.2.b.1 / 356.1.a (task-206) — d'OÙ vient la forme (`RiftboundTurnActions` `#la-provenance`).
            $play['provenances'],
        );
    }
}
