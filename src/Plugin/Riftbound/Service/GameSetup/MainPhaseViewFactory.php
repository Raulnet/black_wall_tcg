<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;

/**
 * Ce qu'une politique de Main Phase a le droit de lire, construit depuis l'offre du siège —
 * **l'unique traducteur entre les identifiants d'action et le vocabulaire d'une décision**.
 *
 * Le pendant de `MulliganViewFactory` pour la 410.1, et il est ici pour la même raison de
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
     * @param list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, destination?: string}> $actions
     *        ce que `RiftboundSeatOffer::legalActions()` a énuméré, dans son ordre
     */
    public function build(int $seatIndex, array $actions): MainPhaseView
    {
        $offered = [];
        foreach ($actions as $action) {
            $offered[] = new OfferedAction($action['id'], $this->kindOf($action['id']), $action['rule']);
        }

        return new MainPhaseView($seatIndex, $offered);
    }

    /**
     * De quel genre est cet identifiant — voir `#prefixe` pour pourquoi ce n'est pas un `substr`.
     *
     * L'ordre des trois questions est celui de `RiftboundApplySessionAction::mainPhaseAction()`,
     * qui **exécute** ces mêmes identifiants : `play:` avant `move:` avant `add:`, et ce qui n'est
     * aucun des trois est la 305. Deux ordres de lecture différents pour une seule famille
     * d'identifiants finiraient par classer une action d'un côté et l'exécuter de l'autre.
     */
    private function kindOf(string $actionId): MainPhaseActionKind
    {
        return match (true) {
            RiftboundTurnActions::parsePlay($actionId) !== null => MainPhaseActionKind::Play,
            RiftboundTurnActions::parseMove($actionId) !== null => MainPhaseActionKind::Move,
            // 377 — AVANT `add:`, comme dans `RiftboundDiscretionaryAction::perform()` : deux
            // ordres différents finiraient par classer une action d'un côté et l'exécuter de
            // l'autre, ce que le docblock `#lordre` de cette classe-là exige déjà.
            RiftboundTurnActions::parseActivate($actionId) !== null => MainPhaseActionKind::Activate,
            RiftboundTurnActions::parse($actionId) !== null => MainPhaseActionKind::Add,
            default => MainPhaseActionKind::Pass,
        };
    }
}
