<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Reaction\OfferedReaction;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionActionKind;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionView;

/**
 * Ce qu'une politique de Reaction a le droit de lire, construit depuis l'offre du siège —
 * **l'unique traducteur entre les identifiants de la 338.1 et le vocabulaire d'une décision**.
 *
 * Le pendant exact de {@see MainPhaseViewFactory} pour la fenêtre, et il est ici pour la même raison
 * de frontière : la vue vit sous `Game/Decision/`, qui ne connaît aucun corpus et aucun format de
 * transport ; sa fabrique vit sous `Service/GameSetup/`, qui connaît les deux.
 *
 * <a id="pas-un-masque"></a>
 * **Il ne masque rien** : il **traduit** la liste que `RiftboundSeatOffer::reactionActions()` a déjà
 * produite, celle-là même contre laquelle `POST /action` contrôle l'identifiant qu'un joueur
 * compose. Une machine et un joueur décident donc de la même liste
 * ({@see ReactionView} `#masquage`).
 *
 * <a id="prefixe"></a>
 * **La classification passe par les parseurs de `RiftboundTurnActions` et jamais par un `substr`** —
 * `MainPhaseViewFactory` `#prefixe` en donne le motif : un identifiant d'instance contient lui-même
 * des deux-points, donc lire les premiers caractères marcherait aujourd'hui et cesserait le jour où
 * un préfixe en contiendrait un autre.
 */
final readonly class ReactionViewFactory
{
    public function __construct(
        private RiftboundActionFeatures $features,
    ) {
    }

    /**
     * @param list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, abilityIndex?: int}> $actions
     *        ce que `RiftboundSeatOffer::reactionActions()` a énuméré, dans son ordre
     *
     * <a id="scored-on"></a>
     * **`$scoredOn` dit s'il faut LIRE le plateau, et son absence est le cas normal.** Les lectures
     * d'`ActionFeature` coûtent une requête de corpus par offre (163.1, `RiftboundActionFeatures`
     * `#une-requete`), et une politique qui ne note pas n'a aucune raison de la payer — la mesure de
     * référence CPU vs CPU ouvre 632 fenêtres de Reactions, donc les facturer à `pass_always`
     * fausserait la comparaison que la task-74 existe pour produire. C'est la stance de
     * `MainPhaseViewFactory` `#scored-on`, mot pour mot.
     *
     * @param list<RiftboundPlayableCard> $plays les cartes de la fenêtre, qui servent le montant écrit
     *                                           d'une forme déclarée (`RiftboundActionFeatures`
     *                                           `#le-montant-ecrit`)
     */
    public function build(int $seatIndex, array $actions, ?Boardgame $scoredOn = null, array $plays = []): ReactionView
    {
        // `forReactionWindow()` et non `forOffers()` : cette fenêtre porte une lecture de plus, celle
        // qui la décrit elle-même ({@see RiftboundActionFeatures} `#pourquoi-une-porte-a-part`).
        $features = $scoredOn === null
            ? []
            : $this->features->forReactionWindow($scoredOn, $seatIndex, $actions, $plays);

        $offered = [];
        foreach ($actions as $action) {
            $offered[] = new OfferedReaction(
                $action['id'],
                $this->kindOf($action['id']),
                $action['rule'],
                $features[$action['id']] ?? [],
            );
        }

        return new ReactionView($seatIndex, $offered);
    }

    /**
     * De quel genre est cet identifiant — voir `#prefixe` pour pourquoi ce n'est pas un `substr`.
     *
     * L'ordre des deux questions est celui de `RiftboundReactionAction::perform()`, qui **exécute**
     * ces mêmes identifiants : `play:` avant `activate:`, et ce qui n'est ni l'un ni l'autre est la
     * 338.1.b. Deux ordres de lecture différents pour une seule famille d'identifiants finiraient
     * par classer un geste d'un côté et l'exécuter de l'autre.
     */
    private function kindOf(string $actionId): ReactionActionKind
    {
        return match (true) {
            RiftboundTurnActions::parsePlay($actionId) !== null => ReactionActionKind::Play,
            RiftboundTurnActions::parseActivate($actionId) !== null => ReactionActionKind::Activate,
            default => ReactionActionKind::Pass,
        };
    }
}
