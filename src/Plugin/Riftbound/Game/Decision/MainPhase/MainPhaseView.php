<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

/**
 * Ce qu'un siège peut consulter pour décider de sa Main Phase (410.1) — **et rien d'autre**.
 *
 * <a id="masquage"></a>
 * ## Le masquage est structurel, comme pour `MulliganView`, et il est ici plus fort
 *
 * `MulliganView` doit *construire* un masque : elle recopie une main et des compositions pour ne
 * pas tendre un `Player`, dont `Zone::cards()` rendrait l'ordre des deux decks. Celle-ci n'a rien à
 * masquer, parce que ce qu'elle porte est **déjà** ce qu'un humain peut jouer : la liste que
 * `RiftboundSeatOffer::legalActions()` produit — **la même**, au même instant, que celle contre
 * laquelle `POST /action` vérifie le geste d'un joueur.
 *
 * C'est la forme la plus forte de RFT-GAME-023 que ce chantier ait écrite : une machine et un
 * joueur décident **de la même liste**, donc la question « l'IA en voit-elle plus ? » n'a pas de
 * réponse à vérifier — elle n'a pas de lieu où se poser. Jamais la main d'en face, jamais l'ordre
 * d'un deck, jamais la graine : rien de tout cela n'est une action légale.
 *
 * <a id="plus-servie"></a>
 * **La phrase disait « et que `projection.legalActions` sert au navigateur » jusqu'au 2026-08-20**,
 * et la sous-tranche 5.5 l'a rendue fausse : la projection ne sérialise plus cette liste, le
 * navigateur **compose** son identifiant et le serveur en contrôle l'appartenance. L'argument de
 * masquage n'a pas bougé d'un pouce — c'est toujours *la* liste du moteur, et le joueur n'en obtient
 * toujours pas davantage —, seul son trajet jusqu'à l'écran a disparu.
 *
 * <a id="pas-le-plateau"></a>
 * **Elle ne porte pas le plateau, et un test le vérifie sur les signatures.** `MulliganPolicy`
 * disait déjà « elle lit une `MulliganView`, jamais un `Player` ou un `Boardgame` … c'est imposé
 * par la signature plutôt que par la discipline » ; `PolicyViewIsolationTest` en fait une
 * vérification plutôt qu'une phrase, pour les cinq politiques à la fois.
 */
final readonly class MainPhaseView
{
    /**
     * @param list<OfferedAction> $actions dans l'ordre stable de l'énumération — voir
     *                                     `RiftboundTurnActions::forMainPhase()`, dont l'ordre est
     *                                     lui-même un engagement pour que deux journaux se
     *                                     comparent ligne à ligne
     */
    public function __construct(
        public int $seatIndex,
        public array $actions,
    ) {
    }

    /**
     * L'identifiant de la **première** action de ce genre, ou `null` s'il n'y en a aucune.
     *
     * « Première » veut dire première dans l'ordre où le moteur a énuméré, et c'est tout ce que ça
     * veut dire : une politique qui s'en sert choisit de façon déterministe et **arbitraire**, ce
     * que son nom doit avouer. Voir {@see FirstPlayThenFirstMovePolicy} `#aveu`.
     */
    public function first(MainPhaseActionKind $kind): ?string
    {
        foreach ($this->actions as $action) {
            if ($action->kind === $kind) {
                return $action->id;
            }
        }

        return null;
    }

    /**
     * Combien d'actions la phase offrait — ce qui distingue « il a choisi de passer » de « passer
     * était tout ce qu'il pouvait faire ».
     *
     * C'est la question que `RiftboundAdvanceSession` `#passe` pose pour décider si `decided_by`
     * peut honnêtement porter un nom de politique ou doit porter `only_legal_action`.
     */
    public function count(): int
    {
        return count($this->actions);
    }
}
