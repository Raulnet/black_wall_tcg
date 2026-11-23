<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Contract\DeckAnalyseInterface;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\OnePieceGame;

/**
 * The deck analysis of the One Piece Card Game — one-piece E3/3.1, documented in
 * `document/deck-analyse/README.md#utilisation`.
 *
 * It builds the {@see OnePiecePopulation} once, hands it to the fifteen KPI families and returns their twenty-four
 * payloads in `DeckAnalyseResult::$payloads`, keys sorted (ADR 0205): the fourteen of E3 that read no effect, and the
 * ten of E3/2.8 and E3/2.9 that read the compiled effect ({@see OnePieceCompiledKpi}, « not measured » without the
 * artifacts, ADR 0323). Version `1.3` since the three corrections of E3/2.10 (the `[Déclenchement]` read on the
 * English face, ADR 0328; a description reads the value a card gives itself on the field, ADR 0333; the permanent
 * rows out of the defense total, ADR 0334); `1.2`: the second five, `1.1`: the first five, `1.0`: the fourteen alone.
 * The twenty-eight named fields are Riftbound's and stay at their `[]` default; `cards` is the population's snapshot, copied as it is (printings
 * kept); `parameters` is the merged set the analysis was read with.
 *
 * **One parameter, `onThePlay`** (default `true`): a reading hypothesis, copied into `parameters`. It removes no seat
 * from the payloads — every KPI that depends on the seat publishes both (⚖️ E3-5) — it only says which one the
 * reader is meant to look at. **Any other parameter is refused**, never echoed: the turns are fixed by the model
 * (1 to 10), and storing a `turns` the analysis never applied would describe a computation that did not happen.
 *
 * A refusal — the population's (no Leader, several, a Leader without Life) or a parameter's — is an
 * {@see OnePieceDeckAnalyseRefused}, a `\RuntimeException` that `app:deck:analyse` reports and skips.
 */
final readonly class OnePieceDeckAnalyse implements DeckAnalyseInterface
{
    public const ALGORITHM_VERSION = '1.3';

    public const DEFAULT_PARAMETERS = ['onThePlay' => true];

    public function __construct(
        private OnePieceDeckPopulation $population,
        private OnePieceDrawKpi $draw,
        private OnePieceDonKpi $don,
        private OnePieceDefenseKpi $defense,
        private OnePieceLifeKpi $life,
        private OnePieceCompositionKpi $composition,
        private OnePieceCompiledKpi $compiled,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === OnePieceGame::SLUG;
    }

    public function algorithmVersion(): string
    {
        return self::ALGORITHM_VERSION;
    }

    /**
     * @throws OnePieceDeckAnalyseRefused
     */
    public function analyse(Deck $deck, array $parameters = []): DeckAnalyseResult
    {
        $parameters = $this->parameters($parameters);
        try {
            $population = $this->population->of($deck);
        } catch (OnePiecePopulationRefused $refusal) {
            throw OnePieceDeckAnalyseRefused::population($refusal);
        }

        $payloads = array_merge(
            $this->draw->payloads($population),
            $this->don->payloads($population),
            $this->defense->payloads($population),
            $this->life->payloads($population),
            $this->composition->payloads($deck, $population),
            $this->compiled->payloads($population),
        );
        ksort($payloads);

        return new DeckAnalyseResult(cards: $population->snapshot, parameters: $parameters, payloads: $payloads);
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array{onThePlay: bool}
     *
     * @throws OnePieceDeckAnalyseRefused
     */
    private function parameters(array $parameters): array
    {
        $unknown = array_diff(array_keys($parameters), array_keys(self::DEFAULT_PARAMETERS));
        if ($unknown !== []) {
            throw OnePieceDeckAnalyseRefused::parameter(\sprintf(
                'Paramètre(s) inconnu(s) de l\'analyse One Piece : %s — seul `onThePlay` est lu.',
                implode(', ', $unknown),
            ));
        }
        $onThePlay = $parameters['onThePlay'] ?? self::DEFAULT_PARAMETERS['onThePlay'];
        if (!\is_bool($onThePlay)) {
            throw OnePieceDeckAnalyseRefused::parameter('`onThePlay` est un booléen.');
        }

        return ['onThePlay' => $onThePlay];
    }
}
