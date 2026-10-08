<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownView;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * **Exécuter un geste de la fenêtre d'un Showdown** (347) — la passe du Focus de la 347.2, ou la
 * carte et la capacité de la 347.1.
 *
 * <a id="un-seul-site"></a>
 * ## Pourquoi elle est sortie de `RiftboundApplySessionAction`
 *
 * Elle y était une méthode privée, ce qui allait tant qu'**un seul** chemin exécutait ces
 * identifiants : celui d'un humain. Depuis la task-115, un siège CPU en joue aussi — sa politique
 * choisit dans la même liste ({@see ShowdownView} `#masquage`), donc il faut bien que quelque chose
 * l'exécute. C'est mot pour mot ce que {@see RiftboundReactionAction} `#un-seul-site` a écrit pour
 * la 338.1 à la task-74, et {@see RiftboundDiscretionaryAction} `#un-seul-site` pour la 410.1 à la
 * task-07 ; les deux chemins possibles étaient les mêmes : rendre la méthode publique là-bas, ou la
 * recopier ici. Le second aurait donné **deux façons de jouer dans un Showdown**, ce que la
 * stratégie du projet refuse — analyse, simulation et parties réelles ne se comparent que si elles
 * traversent le même service.
 *
 * <a id="lordre"></a>
 * ## L'ordre de lecture des identifiants n'est pas indifférent
 *
 * La passe est testée en premier parce qu'elle est la seule qui ne touche aucune carte (347.2),
 * puis les `add:` du plateau (164.2, 429.3 — `RiftboundTurnActions` `#les-taps-du-showdown`), puis
 * `play:` avant `activate:` — deux règles, deux processus, que la 347.1.a réunit en disant
 * « *The card **or activated ability** will start a Chain as normal* ».
 * {@see ShowdownViewFactory} classe dans **le même ordre**, sans quoi un geste serait classé d'un
 * côté et exécuté de l'autre.
 *
 * <a id="un-tap-nest-pas-un-play"></a>
 * ## Un tap n'est pas un « Play » de la 347.1.b
 *
 * Il passe par le **même** exécuteur que la Main Phase ({@see RiftboundAddAbilityAction}), donc par
 * `AddAbilities` : la 429.2 le résout dès sa finalisation, aucune Chain ne s'ouvre, et la 429.2.a
 * dit que le Focus ne passe pas. Il n'appelle donc pas `somethingWasPlayed()` — la suite de passes
 * de la 347.2.a ne compte que les cartes et les capacités qui démarrent une Chain —, et le siège
 * garde le Focus pour jouer ce qu'il vient de payer d'avance.
 *
 * <a id="deux-controles"></a>
 * ## Deux contrôles et pas un, et ils ne disent pas la même chose
 *
 * `assertExecutable()` (340.1) répond « ce moteur sait-il tout exécuter » **avant** l'appartenance,
 * `assertLegalInShowdown()` répond ensuite « était-elle offerte **ici** » — c'est là que la 308.1.a
 * tranche, `[Action]` et `[Reaction]` étant les deux seules permissions que le Showdown State
 * ouvre. Le raisonnement complet est celui de {@see RiftboundReactionAction} `#deux-controles`, à
 * la règle citée près.
 *
 * <a id="la-garde-vaut-pour-les-deux-portes"></a>
 * **Un siège CPU passe par les MÊMES deux contrôles**, et ce n'est pas une précaution redondante :
 * c'est ce qui fait qu'une politique qui inventerait un identifiant produit une exception bruyante
 * au lieu d'un coup illégal joué en silence
 * ({@see \App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicy::choose()} `#null`).
 *
 * <a id="la-347-1-b-nest-posee-que-sur-un-play"></a>
 * ## ⚠️ Un écart NOMMÉ et non corrigé : la 347.1.b n'est posée que sur un `play:`
 *
 * `somethingWasPlayed()` — qui remet à zéro la suite de passes que la 347.2.a compte — n'est appelé
 * que sur la branche `play:`, jamais sur une **activation**, alors que la 347.1 et la 347.1.b
 * écrivent toutes deux « *a Card **or Activated Ability*** ». Le code a été déplacé ici **tel
 * quel** : corriger une règle en extrayant une méthode ferait bouger une mesure sans qu'on sache
 * lequel des deux changements l'a déplacée. **Zéro occupant mesuré** — sur les 1 308 fenêtres de
 * Showdown des deux paires de la task-115, aucune alternative n'est un `activate:` —, donc l'écart
 * est aujourd'hui invisible ; ce qui le rendra réel est la première capacité activable offerte dans
 * un Showdown.
 */
final readonly class RiftboundShowdownAction
{
    public function __construct(
        private RiftboundSeatOffer $seatOffer,
        private RiftboundPlayCardAction $playCard,
        private RiftboundActivateAction $activateAction,
        private RiftboundAddAbilityAction $addAbility,
        private CombatProcess $combat,
        private ShowdownViewFactory $views,
    ) {
    }

    /**
     * Ce que la politique de ce siège a le droit de lire.
     *
     * Le plateau est passé **entier** à la fabrique et n'en ressort pas : ce qu'elle en tire est
     * l'index du Battlefield et deux comptes d'unités ({@see ShowdownViewFactory} `#il-lit-le-plateau`).
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, activations?: list<RiftboundActivation>} $offer
     */
    public function view(Boardgame $board, int $seat, array $offer): ShowdownView
    {
        return $this->views->build($board, $seat, $this->seatOffer->showdownActions($offer));
    }

    /**
     * **347 / 308.1.a** — jouer le geste retenu, quel que soit le siège qui l'a retenu.
     *
     * <a id="fenetre"></a>
     * 347.1.a : « *The card or activated ability will start a Chain as normal* ». Jouer dans un
     * Showdown n'est donc pas un chemin voisin de la 353 mais **le** chemin, appelé depuis un autre
     * état — d'où `PlayCard::play()` ici comme en Main Phase, avec l'offre filtrée par la 308.1.a
     * (`RiftboundSeatOffer` `#filtre-showdown`).
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, activations?: list<RiftboundActivation>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function perform(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        $phase = $board->currentPhase();
        $step = $board->currentStep();

        if ($actionId === RiftboundTurnActions::PASS_FOCUS) {
            $this->combat->passFocus($board, $seat);

            return new TurnTaskOutcome(
                actionId: RiftboundTurnActions::PASS_FOCUS,
                rule: '347.2',
                seatIndex: $seat,
                phase: $phase,
                step: $step,
            );
        }

        $play = RiftboundTurnActions::parsePlay($actionId);
        if ($play !== null) {
            $this->playCard->assertExecutable($board, $seat, $play['instanceId']);
        }

        $this->seatOffer->assertLegalInShowdown($actionId, $offer);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        // 164.2 / 429.3 — un `[Add]` du plateau, résolu sur-le-champ et sans toucher au Focus
        // (`#un-tap-nest-pas-un-play`).
        $add = RiftboundTurnActions::parse($actionId);
        if ($add !== null) {
            return $this->addAbility->perform($board, $seat, $add['verb'], $add['instanceId'], $base);
        }

        // 347.1 — « *Play a Card **or Activated Ability** that is legally timed* », et la 347.1.a
        // les met toutes deux sur la Chain « *as normal* ». Le découpage de l'identifiant vit à côté
        // de l'exécuteur ({@see RiftboundActivateAction} `#une-seule-porte`) : trois fenêtres
        // traduisent le même `activate:{instance}:{rang}`, et trois découpages finiraient par
        // diverger sur le rang.
        $outcome = $this->activateAction->fromActionId($board, $seat, $actionId, $offer['activations'] ?? []);

        if ($outcome !== null) {
            return $outcome;
        }

        // `assertLegalInShowdown()` n'a laissé passer que la passe et les `add:` (traités plus haut),
        // un `play:` et un `activate:` (traité juste au-dessus), donc `$play` ne peut plus être nul. Une
        // `LogicException` plutôt qu'un refus : ce serait l'énumération et l'exécution qui auraient
        // cessé d'être d'accord, pas un joueur en tort.
        $play ??= throw new \LogicException('Rule 347.1: the showdown offered an action nothing plays.');

        // 347.1.b — « *When that Chain closes, Focus passes to the next Player* », donc la séquence
        // de passes de la 347.2.a recommence. Posé AVANT de jouer, parce que jouer peut résoudre
        // dans le même geste (337.2) et refermer la fenêtre. Voir
        // `#la-347-1-b-nest-posee-que-sur-un-play` pour l'écart que cette ligne porte.
        $board->showdown()?->somethingWasPlayed();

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
