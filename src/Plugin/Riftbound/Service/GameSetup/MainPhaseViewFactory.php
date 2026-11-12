<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;

/**
 * Ce qu'une politique de Main Phase a le droit de lire, construit depuis l'offre du siège —
 * **l'unique traducteur entre les identifiants d'action et le vocabulaire d'une décision**.
 *
 * Le pendant de `MulliganViewFactory` pour la 411.1, et il est ici pour la même raison de
 * frontière : la vue vit sous `Game/Decision/`, qui ne connaît aucun corpus et aucun format de
 * transport ; sa fabrique vit sous `Service/GameSetup/`, qui connaît les deux.
 *
 * <a id="pas-un-masque"></a>
 * ## Il ne masque rien, et c'est le résultat le plus fort de la tranche
 *
 * `MulliganViewFactory` doit *fabriquer* un masque : elle recopie une main et une composition pour
 * ne pas tendre un `Player`. Celui-ci n'a rien à recopier — il **traduit** la liste que
 * `RiftboundSeatOffer::legalActions()` a déjà produite, celle-là même contre laquelle
 * `POST /action` contrôle l'identifiant qu'un joueur compose. Une machine et un joueur décident donc
 * de la même liste, et RFT-GAME-023 n'est pas respecté par vigilance mais par absence de lieu où
 * faillir (`MainPhaseView` `#masquage`, et `#plus-servie` pour ce que la sous-tranche 5.5 a changé
 * du seul trajet de cette liste jusqu'à l'écran).
 *
 * <a id="prefixe"></a>
 * **La classification passe par les parseurs de `RiftboundTurnActions` et jamais par un `substr`.**
 * Un identifiant d'instance contient lui-même des deux-points (`p0:main-3:0`) et une Location aussi
 * (`battlefield:2`) — c'est tout le sujet de `RiftboundTurnActions` `#decoupe`. Reconnaître un genre
 * en lisant les premiers caractères marcherait aujourd'hui et cesserait le jour où un préfixe en
 * contiendrait un autre ; demander aux parseurs qui possèdent le format garde une seule définition.
 */
final readonly class MainPhaseViewFactory
{
    /**
     * Les deux verbes qui **défont** un `[Add]` plutôt que d'en activer un : `add:ready:` reprend
     * l'Energy d'une rune épuisée (430.1), `add:takeback:` reprend le Power d'une rune recyclée
     * (164.2.b). Les deux sont refusés dès que la ressource a servi, donc aucun n'est un coup.
     */
    private const UNDO = ['ready', 'takeback'];

    public function __construct(
        private RiftboundActionFeatures $features,
    ) {
    }

    /**
     * @param list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, destination?: string, discount?: bool}> $actions
     *        ce que `RiftboundSeatOffer::legalActions()` a énuméré, dans son ordre
     * <a id="scored-on"></a>
     * **`$scoredOn` dit s'il faut LIRE le plateau, et son absence est le cas normal.** Les six
     * lectures d'`ActionFeature` coûtent une requête de corpus par offre (163.1,
     * `RiftboundActionFeatures` `#une-requete`), et une politique qui ne note pas n'a aucune raison
     * de la payer — la mesure de référence CPU vs CPU déroule 13 630 pas, donc la facturer à
     * `first_play_then_first_move` fausserait la comparaison que la task-31 existe pour produire.
     * Le plateau n'entre donc que lorsque le profil du siège note, et l'appelant le sait
     * (`RiftboundAdvanceSession` `#scores-au-journal`).
     *
     * `$plays` sont les cartes que l'offre a énumérées : la lecture leur demande le montant qu'elles
     * écrivent pour une forme déclarée (`RiftboundActionFeatures` `#le-montant-ecrit`).
     *
     * @param list<RiftboundPlayableCard> $plays
     */
    public function build(int $seatIndex, array $actions, ?Boardgame $scoredOn = null, array $plays = []): MainPhaseView
    {
        $features = $scoredOn === null ? [] : $this->features->forOffers($scoredOn, $seatIndex, $actions, $plays);

        $offered = [];
        foreach ($actions as $action) {
            $offered[] = new OfferedAction(
                $action['id'],
                $this->kindOf($action['id']),
                $action['rule'],
                $features[$action['id']] ?? [],
                is_string($action['instanceId'] ?? null) ? $action['instanceId'] : null,
                is_string($action['destination'] ?? null) ? $action['destination'] : null,
                // 356.4.a (task-219) — la clef que `RiftboundTurnActions::playActions()` pose pour la forme remisée.
                ($action[AdditionalCost::Discount->value] ?? false) === true,
            );
        }

        return new MainPhaseView($seatIndex, $offered);
    }

    /**
     * De quel genre est cet identifiant — voir `#prefixe` pour pourquoi ce n'est pas un `substr`.
     *
     * L'ordre des questions est celui de `RiftboundDiscretionaryAction::perform()`,
     * qui **exécute** ces mêmes identifiants : `play:` avant `move:` avant `add:`, et ce qui n'est
     * aucun des trois est la 305. Deux ordres de lecture différents pour une seule famille
     * d'identifiants finiraient par classer une action d'un côté et l'exécuter de l'autre.
     */
    private function kindOf(string $actionId): MainPhaseActionKind
    {
        return match (true) {
            RiftboundTurnActions::parsePlay($actionId) !== null => MainPhaseActionKind::Play,
            RiftboundTurnActions::parseMove($actionId) !== null => MainPhaseActionKind::Move,
            // 144.3 (task-232) — AVANT `add:` et le `default` pour la raison de `hide:` ci-dessous.
            RiftboundTurnActions::parseSimultaneousMove($actionId) !== null => MainPhaseActionKind::MoveGroup,
            // 377 — AVANT `add:`, comme dans `RiftboundDiscretionaryAction::perform()` : deux
            // ordres différents finiraient par classer une action d'un côté et l'exécuter de
            // l'autre, ce que le docblock `#lordre` de cette classe-là exige déjà.
            RiftboundTurnActions::parseActivate($actionId) !== null => MainPhaseActionKind::Activate,
            // 422 — AVANT `add:` pour la raison de l'ordre ci-dessus, et surtout AVANT le `default` :
            // un `hide:` qui tomberait sur `Pass` serait classé comme la passe par
            // {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\BestScoreMainPhasePolicy} `#passer`, c'est-à-dire un geste pris pour un
            // renoncement ({@see MainPhaseActionKind::Hide} `#aucune-politique-ne-la-nomme`).
            RiftboundTurnActions::parseHide($actionId) !== null => MainPhaseActionKind::Hide,
            // 430.1 / 164.2.b — l'ANNULATION d'un `[Add]` avant son activation, parce que les deux
            // partagent le préfixe et pas la nature (`MainPhaseActionKind::Undo`
            // `#pourquoi-pas-add`). Le verbe vient du parseur qui possède le format, jamais d'un
            // `substr` (`#prefixe`).
            in_array(RiftboundTurnActions::parse($actionId)['verb'] ?? null, self::UNDO, true)
                => MainPhaseActionKind::Undo,
            RiftboundTurnActions::parse($actionId) !== null => MainPhaseActionKind::Add,
            default => MainPhaseActionKind::Pass,
        };
    }
}
