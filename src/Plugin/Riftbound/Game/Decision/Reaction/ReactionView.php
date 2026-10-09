<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

use App\Plugin\Riftbound\Game\Decision\Scoring\ScoredCandidate;

/**
 * Ce qu'un siège peut consulter pour décider de la fenêtre de Reactions (338.1) — **et rien
 * d'autre**.
 *
 * <a id="masquage"></a>
 * ## Le masquage est structurel, exactement comme pour `MainPhaseView`
 *
 * Elle n'a rien à masquer, parce que ce qu'elle porte est **déjà** ce qu'un humain peut jouer : la
 * liste que `RiftboundSeatOffer::reactionActions()` produit — la même, au même instant, que celle
 * contre laquelle `POST /action` vérifie le geste d'un joueur (`RiftboundApplySessionAction`
 * `#fenetre`). Une machine et un joueur décident donc de la même liste, et la question « l'IA
 * en voit-elle plus ? » n'a pas de lieu où se poser.
 *
 * <a id="pourquoi-une-vue"></a>
 * ## Pourquoi elle n'existait pas, et ce que son absence coûtait
 *
 * {@see ReactionPolicy} portait `passes(): bool` — **sans vue**. Une interface sans vue ne peut pas
 * répondre autre chose que oui : il n'y avait rien à regarder, donc rien à décider, et
 * `PassAlwaysPolicy` n'était pas un choix mais la seule valeur exprimable. Ce que cette classe
 * ajoute n'est pas une commodité, c'est la **possibilité** d'une politique — et c'est pourquoi elle
 * arrive dans le même commit que le premier aveu qui joue ({@see FirstReactionPolicy}).
 *
 * <a id="pas-le-plateau"></a>
 * **Elle ne porte pas le plateau, et `PolicyViewIsolationTest` le vérifie sur les signatures** :
 * jamais un `Boardgame`, jamais un `Player`, jamais une `Zone` — « *un siège qui tient la graine
 * rejoue tous les mélanges à venir* ».
 */
final readonly class ReactionView
{
    /**
     * @param list<OfferedReaction> $actions dans l'ordre stable de l'énumération — voir
     *                                       `RiftboundTurnActions::forReactionWindow()`, dont
     *                                       l'ordre est lui-même un engagement pour que deux
     *                                       journaux se comparent ligne à ligne : la passe
     *                                       d'abord (338.1.b), puis les cartes, puis les capacités
     */
    public function __construct(
        public int $seatIndex,
        public array $actions,
    ) {
    }

    /**
     * L'identifiant du **premier** geste qui ne soit pas la passe, ou `null` s'il n'y en a aucun.
     *
     * « Premier » veut dire premier dans l'ordre où le moteur a énuméré, et c'est tout ce que ça
     * veut dire : une politique qui s'en sert choisit de façon déterministe et **arbitraire**, ce
     * que son nom doit avouer ({@see FirstReactionPolicy} `#aveu`).
     */
    public function firstAnswer(): ?string
    {
        foreach ($this->actions as $action) {
            if ($action->kind !== ReactionActionKind::Pass) {
                return $action->id;
            }
        }

        return null;
    }

    /**
     * Le genre de ce geste, lu de la vue et **jamais déduit de l'identifiant** :
     * {@see ReactionActionKind} `#trois-et-pas-six` l'interdit ici pour la raison qui l'interdit en
     * Main Phase — un identifiant d'instance contient lui-même des deux-points.
     */
    public function kindOf(string $actionId): ?ReactionActionKind
    {
        foreach ($this->actions as $action) {
            if ($action->id === $actionId) {
                return $action->kind;
            }
        }

        return null;
    }

    /**
     * Combien de gestes la fenêtre offrait — ce qui distingue « il a choisi de passer » de « passer
     * était tout ce qu'il pouvait faire ».
     *
     * C'est la question que `RiftboundAdvanceSession` pose pour décider si `decided_by` peut
     * honnêtement porter un nom de politique ou doit porter `only_legal_action`.
     */
    public function count(): int
    {
        return count($this->actions);
    }

    /**
     * Les options telles qu'un scoreur les voit — identifiant et lectures, rien d'autre.
     *
     * **Elle ne retire RIEN**, à la différence de `MainPhaseView::candidates()`
     * `#pas-une-annulation` : la vue ne reçoit que les RÉPONSES de la fenêtre — les `add:` du
     * plateau, offerts au siège (164.2, 430.3), en sont écartés avant elle
     * (`RiftboundReactionAction` `#un-tap-garde-la-priority`) —, donc aucune **annulation** ne
     * peut y figurer ({@see ReactionActionKind} `#trois-et-pas-six`). La passe, elle, reste candidate et
     * c'est ce qui donne son sens au score : `BestScoreReactionPolicy` `#passer` la note à zéro,
     * donc « répondre est pire que ne rien faire » devient exprimable.
     *
     * **Dans l'ordre de l'offre**, qui est celui de l'énumération du moteur : c'est lui qui
     * départage les ex æquo ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionScoring}
     * `#egalite`), donc le réordonner ici ferait perdre l'information qui tranche.
     *
     * Elle vit sur la vue et non sur la politique pour que `choose()` et `explain()` reçoivent
     * **la même** liste, ce qui rend impossible un journal expliquant un geste que la politique n'a
     * pas fait ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ScoringPolicy}
     * `#pourquoi-pas-un-etat`).
     *
     * @return list<ScoredCandidate>
     */
    public function candidates(): array
    {
        $candidates = [];
        foreach ($this->actions as $offered) {
            $candidates[] = new ScoredCandidate($offered->id, $offered->features);
        }

        return $candidates;
    }
}
