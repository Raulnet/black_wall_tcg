<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostDimension;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostVector;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **Le coût d'une option, lu entre l'état de la décision et son état d'arrivée sur une copie** (task E3/3.6) — le
 * {@see LineCostVector} que la 1.14 laissait à remplir, et les cartes adverses que l'option retire (`removed`, 2.6).
 *
 * <a id="le-sens"></a>
 * ## Le sens : plus grand = plus coûteux, sur chaque dimension
 *
 * C'est le sens que la dominance lit (2.15, `Dominance#regle`). Une valeur négative est un gain sur la dimension (une
 * pioche sur `cards`, un ramp sur `runes`) ; `null` dit « non lu » (`LineCostVector#non-lue`), jamais zéro.
 *
 * Chaque dimension se lit **avant − après**, sauf `commitment` :
 *
 * - `runes` — les ressources du siège : runes prêtes + Energy + Power du pool (le budget `runes` de
 *   `TerminalSweep`) ; un `[Add]` qui épuise une rune pour une Energy ne coûte rien, un jeu payé coûte ce qu'il a
 *   consommé, une passe coûte l'Energy flottante qui se vide ;
 * - `cards` — la taille de sa main (108.7) ;
 * - `tempo` — `point_tempo` de l'état moins celui de l'arrivée (`PT` monte quand je mène) ; `null` si l'un n'est
 *   pas un entier mesuré ;
 * - `flexibility` — **`null` à cette passe** : la différence de `|D|` n'est connue qu'après `D(S)`, qui demande les
 *   pertinences, qui demandent les arrivées ; la fiche le prévoit, et la vue le porte ainsi ;
 * - `commitment` — la Might du siège engagée sur les Battlefields, **après − avant** : ce que la ligne expose ;
 * - `lost_development` — `expected_income` de l'état moins celui de l'arrivée (`LineCostDimension::reads()`) ;
 *   `null` si l'un n'est pas un entier mesuré.
 *
 * <a id="retirees"></a>
 * ## Les cartes retirées
 *
 * Les unités adverses présentes sur le Board (Base et Battlefields) avant et absentes après, par leur carte imprimée,
 * un identifiant par exemplaire — ce que `RebuildDelayReader` attend.
 */
final readonly class ChainLineCosts
{
    public function __construct(
        private UnitMight $might,
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * @param array<string, Term> $state   les termes de l'état de la décision
     * @param array<string, Term> $arrival les termes de l'état d'arrivée
     */
    public function vector(Boardgame $before, Boardgame $after, int $seat, array $state, array $arrival): LineCostVector
    {
        return LineCostVector::fromArray([
            LineCostDimension::Runes->value => $this->resources($before, $seat) - $this->resources($after, $seat),
            LineCostDimension::Cards->value => $before->player($seat)->hand->count()
                - $after->player($seat)->hand->count(),
            LineCostDimension::Tempo->value => self::drop(EvaluationTerm::PointTempo->value, $state, $arrival),
            LineCostDimension::Flexibility->value => null,
            LineCostDimension::Commitment->value => $this->committed($after, $seat) - $this->committed($before, $seat),
            LineCostDimension::LostDevelopment->value => self::drop(
                EvaluationTerm::ExpectedIncome->value,
                $state,
                $arrival,
            ),
        ]);
    }

    /** Les six dimensions à `null` : l'option n'a pas pu être jouée sur la copie. */
    public static function unread(): LineCostVector
    {
        $dimensions = array_map(
            static fn (LineCostDimension $case): string => $case->value,
            LineCostDimension::cases(),
        );

        return LineCostVector::fromArray(array_fill_keys($dimensions, null));
    }

    /**
     * `#retirees`.
     *
     * @return list<string>
     */
    public function removed(Boardgame $before, Boardgame $after, int $opponent): array
    {
        $left = $this->unitsOf($after, $opponent);
        $removed = [];
        foreach ($this->unitsOf($before, $opponent) as $instanceId => $cardId) {
            if (!\array_key_exists($instanceId, $left)) {
                $removed[] = $cardId;
            }
        }

        return $removed;
    }

    private function resources(Boardgame $board, int $seat): int
    {
        $player = $board->player($seat);
        $resources = $player->energy() + array_sum($player->powerPool());
        foreach ($this->boardCards($board, $seat) as $card) {
            if (!$card->isExhausted() && \in_array('rune', $this->printed->cardTypesOf($card), true)) {
                ++$resources;
            }
        }

        return $resources;
    }

    private function committed(Boardgame $board, int $seat): int
    {
        $might = 0;
        foreach ($board->battlefields() as $battlefield) {
            foreach ($battlefield->unitsOf($seat) as $card) {
                $might += $this->might->of($board, $card) ?? 0;
            }
        }

        return $might;
    }

    /** @return array<string, string> l'instance → sa carte, pour les unités du siège sur le Board */
    private function unitsOf(Boardgame $board, int $seat): array
    {
        $units = [];
        foreach ($this->boardCards($board, $seat) as $card) {
            if (null !== $this->might->of($board, $card)) {
                $units[$card->instanceId] = $card->cardId;
            }
        }

        return $units;
    }

    /** @return list<CardInstance> sa Base, puis ses cartes de chaque Battlefield */
    private function boardCards(Boardgame $board, int $seat): array
    {
        $cards = array_values(array_filter(
            $board->player($seat)->base->cards(),
            static fn (CardInstance $card): bool => $card->controllerIndex() === $seat,
        ));
        foreach ($board->battlefields() as $battlefield) {
            $cards = [...$cards, ...$battlefield->unitsOf($seat)];
        }

        return $cards;
    }

    /**
     * Ce que l'option fait perdre sur un terme qui monte quand c'est bon : l'état moins l'arrivée.
     *
     * @param array<string, Term> $state
     * @param array<string, Term> $arrival
     */
    private static function drop(string $key, array $state, array $arrival): ?int
    {
        $before = $state[$key] ?? null;
        $after = $arrival[$key] ?? null;
        if (null === $before || null === $after
            || TermStatus::Measured !== $before->status || TermStatus::Measured !== $after->status
            || !\is_int($before->value) || !\is_int($after->value)) {
            return null;
        }

        return $before->value - $after->value;
    }
}
