<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * Les **Standard Moves** qu'un siège a sous la main (144) — quelles unités peuvent bouger, et vers
 * où.
 *
 * Le pendant de `RiftboundBaseView` pour la 144 : elle lit une Base **et** les Battlefields, parce
 * que la 141.1.a.1 met les unités aux deux endroits et que le Move va de l'un à l'autre. Comme
 * elle, elle existe parce que **deux chemins posent la même question** — la projection pour
 * dessiner le plateau, `RiftboundApplySessionAction` pour savoir ce que la Main Phase ouvre — et
 * que la réponse demande de lire le corpus (savoir qu'une carte est une **unité**, 140), ce qu'un
 * navigateur ne peut pas faire.
 *
 * <a id="unite-seulement"></a>
 * **Seules les Units bougent par la 144**, et le filtre est celui du corpus. Le premier jet lisait
 * « tout permanent hors rune », ce qui aurait fait marcher un Gear : la 148.1.a.1 le range à la
 * Base sauf mention contraire et la 144 ne parle que d'unités. Le type est donc demandé
 * positivement (`unit`) et jamais par exclusion — `RiftboundPlayableCards::UNIT_TYPE` porte déjà
 * l'identifiant, et le partager est ce qui empêche les deux lectures de diverger.
 *
 * <a id="destinations"></a>
 * **Elle ne décide d'aucune légalité** : elle appelle `StandardMove::destinations()`, qui porte les
 * 144.1 et 144.4. Une unité épuisée en ressort donc avec **zéro** destination plutôt qu'avec un
 * refus — le coût de la 144.2 se lit comme une absence d'offre, pas comme une erreur, exactement
 * comme une carte qu'aucun paiement ne couvre n'apparaît pas dans `plays`.
 *
 * <a id="retenue"></a>
 * ## La seconde question de corpus a DISPARU le 2026-08-25 (task-37)
 *
 * Elle en posait deux depuis le 2026-08-16 — « cette carte est-elle une unité » et « ce moteur
 * retient-il son Move » —, et la seconde n'a plus d'objet : `move_completed` a son émetteur
 * (`GameEvent::MoveCompleted` `#le-cas-2`), donc le **cas 2** de `EventProducer` `#grain` n'a plus
 * aucun exemple et rien n'est retenu. Le paragraphe disait ceci, et il est gardé pour ce qu'il
 * apprend sur la forme :
 *
 * > **L'offre et le refus consultent le même lecteur, et c'est structurel** : ici pour ne pas
 * > offrir, `RiftboundMoveAction::assertMovable()` pour refuser par un code nommé à qui
 * > contournerait la liste. Deux réponses tirées de deux lectures finiraient par diverger, et la
 * > divergence se lirait comme un `ActionNotOffered` anonyme sur une unité que l'écran vient
 * > d'allumer.
 *
 * Les deux sites sont partis **ensemble**, ce qui est la seule façon de retirer une paire de ce
 * genre : `assertMovable()` avec `RefusalCode::ListenerEventUnemitted`, et le `continue` ci-dessous.
 * Cette vue ne lit donc plus le compilateur du tout, et sa dépendance a été retirée — une classe
 * qui garde un lecteur dont plus rien ne lit la réponse invite à s'en resservir de travers.
 */
final readonly class RiftboundMoveView
{
    public function __construct(
        private RiftboundHandView $cards,
        private StandardMove $move,
    ) {
    }

    /**
     * @return list<array{instanceId: string, cardId: string, name: string, origin: string, destinations: list<string>, costs?: array<string, array{energy: int, power: int, domains: list<string>, anyPower: int}>}>
     */
    public function of(Boardgame $board, int $seatIndex): array
    {
        if (!$this->move->isLegallyTimed($board, $seatIndex)) {
            // 144.1 — hors Main Phase, en Closed State ou pendant un Showdown, la 144 n'offre rien.
            // Rendre une liste vide plutôt que de la construire évite de décrire des cartes que
            // personne ne pourra bouger, et surtout d'interroger le corpus pour rien.
            return [];
        }

        $units = $this->unitsOnBoard($board, $seatIndex);
        if ($units === []) {
            return [];
        }

        $described = $this->cards->describe($units);
        $moves = [];

        foreach ($described as $position => $card) {
            $unit = $units[$position];

            if (!in_array(RiftboundPlayableCards::UNIT_TYPE, $card['types'] ?? [], true)) {
                continue;
            }

            $destinations = $this->move->destinations($board, $seatIndex, $unit);
            if ($destinations === []) {
                continue;
            }

            $move = [
                'instanceId' => $unit->instanceId,
                'cardId' => $unit->cardId,
                'name' => (string) $card['name'],
                'origin' => ($this->move->origin($board, $unit)?->id()) ?? '',
                'destinations' => array_map(static fn ($location): string => $location->id(), $destinations),
            ];
            $costs = $this->costs($board, $seatIndex, $destinations);

            if ($costs !== []) {
                $move['costs'] = $costs;
            }

            $moves[] = $move;
        }

        return $moves;
    }

    /**
     * <a id="le-move-simultane"></a>
     * **144.3 — les Moves SIMULTANÉS de ce siège** (task-232), un par destination : le groupe que `StandardMove`
     * `#le-move-simultane` compose, parmi les unités que `of()` a déjà retenues (`#unite-seulement`) — `$moves` est sa
     * réponse, passée par l'appelant pour ne pas reposer la question de corpus. Une unité sans Move seul n'en a pas de
     * groupé non plus : épuisée ou interdite, elle n'a aucune destination ; taxée hors de portée, le groupe paie au
     * moins autant qu'elle (`AppliedMoveCosts` `#un-move-groupe`).
     *
     * @param list<array{instanceId: string}>|null $moves la réponse de `of()`, `null` pour la recalculer
     *
     * @return list<array{instanceIds: list<string>, destination: string}>
     */
    public function simultaneous(Boardgame $board, int $seatIndex, ?array $moves = null): array
    {
        $moves ??= $this->of($board, $seatIndex);

        if (count($moves) < 2) {
            return [];
        }

        $units = [];

        foreach ($moves as $move) {
            $unit = $board->findCard($move['instanceId']);

            if ($unit !== null) {
                $units[] = $unit;
            }
        }

        return array_map(
            static fn (array $group): array => [
                'instanceIds' => array_map(static fn (CardInstance $unit): string => $unit->instanceId, $group['units']),
                'destination' => $group['destination']->id(),
            ],
            $this->move->simultaneous($board, $seatIndex, $units),
        );
    }

    /**
     * <a id="une-destination-qui-porte-un-prix"></a>
     * **204.4 (task-229) — le prix d'une destination TAXÉE** (`StandardMove` `#la-taxe`), par identifiant de
     * destination ; la clef `costs` est ABSENTE quand aucune ne l'est — « *rien à payer* » ne se fabrique pas.
     *
     * @param list<\App\Plugin\Riftbound\Game\Play\PlayLocation> $destinations
     *
     * @return array<string, array{energy: int, power: int, domains: list<string>, anyPower: int}>
     */
    private function costs(Boardgame $board, int $seatIndex, array $destinations): array
    {
        $costs = [];

        foreach ($destinations as $destination) {
            $tax = $this->move->taxOf($board, $seatIndex, $destination);

            if ($tax !== null) {
                $costs[$destination->id()] = [
                    'energy' => $tax->energy,
                    'power' => $tax->power,
                    'domains' => $tax->domains,
                    'anyPower' => $tax->anyPower,
                ];
            }
        }

        return $costs;
    }

    /**
     * **144 — les unités de ce siège dont la restriction est le seul obstacle au Move**, par
     * instance (task-177, `StandardMove` `#grisee-par-sa-restriction`). Elles ne nourrissent ni
     * `POST /action` ni le journal : seulement l'entrée grisée que `gestures` sert.
     *
     * @return list<string>
     */
    public function restricted(Boardgame $board, int $seatIndex): array
    {
        if (!$this->move->isLegallyTimed($board, $seatIndex)) {
            return [];
        }

        $restricted = [];
        foreach ($this->unitsOnBoard($board, $seatIndex) as $unit) {
            if ($this->move->isRestricted($board, $seatIndex, $unit)) {
                $restricted[] = $unit->instanceId;
            }
        }

        return $restricted;
    }

    /**
     * Toutes les cartes que ce siège contrôle **sur une Location** (141.1.a.1) : sa Base, puis
     * chaque Battlefield, dans l'ordre du plateau.
     *
     * L'ordre est stable et il compte : c'est celui dans lequel les actions seront énumérées, et
     * deux journaux d'une même partie doivent se comparer ligne à ligne.
     *
     * @return list<CardInstance>
     */
    private function unitsOnBoard(Boardgame $board, int $seatIndex): array
    {
        $units = [];

        foreach ($board->player($seatIndex)->base->cards() as $card) {
            if ($card->controllerIndex() === $seatIndex) {
                $units[] = $card;
            }
        }

        foreach ($board->battlefields() as $battlefield) {
            foreach ($battlefield->unitsOf($seatIndex) as $unit) {
                $units[] = $unit;
            }
        }

        return $units;
    }
}
