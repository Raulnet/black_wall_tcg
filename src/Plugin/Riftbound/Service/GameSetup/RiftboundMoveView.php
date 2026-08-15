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
 * ## Une seconde question de corpus depuis le 2026-08-16
 *
 * Elle demandait déjà « cette carte est-elle une unité » ; elle demande maintenant « ce moteur
 * retient-il son Move » (`RiftboundEffectCompiler::withholdsStandardMove()` `#retenue`). Les deux
 * sont des lectures d'artefact, et elles sont ici pour la même raison — un navigateur ne peut pas
 * les faire.
 *
 * **L'offre et le refus consultent le même lecteur, et c'est structurel** : ici pour ne pas offrir,
 * `RiftboundMoveAction::assertMovable()` pour refuser par un code nommé à qui contournerait la
 * liste. Deux réponses tirées de deux lectures finiraient par diverger, et la divergence se lirait
 * comme un `ActionNotOffered` anonyme sur une unité que l'écran vient d'allumer.
 */
final readonly class RiftboundMoveView
{
    public function __construct(
        private RiftboundHandView $cards,
        private StandardMove $move,
        private RiftboundEffectCompiler $compiler,
    ) {
    }

    /**
     * @return list<array{instanceId: string, cardId: string, name: string, origin: string, destinations: list<string>}>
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

            // 144 / 453 — la retenue de `#retenue`. Elle est ici et non dans `StandardMove`, à la
            // même frontière que le type : `Game/` est une fonction pure d'un plateau et ne lit
            // aucun artefact (`StandardMove` `#pas-le-type`).
            if ($this->compiler->standardMoveWithheldFor($unit->cardId) !== null) {
                continue;
            }

            $destinations = $this->move->destinations($board, $seatIndex, $unit);
            if ($destinations === []) {
                continue;
            }

            $moves[] = [
                'instanceId' => $unit->instanceId,
                'cardId' => $unit->cardId,
                'name' => (string) $card['name'],
                'origin' => ($this->move->origin($board, $unit)?->id()) ?? '',
                'destinations' => array_map(static fn ($location): string => $location->id(), $destinations),
            ];
        }

        return $moves;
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
