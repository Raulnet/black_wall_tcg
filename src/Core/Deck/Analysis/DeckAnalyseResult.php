<?php

declare(strict_types=1);

namespace App\Core\Deck\Analysis;

/**
 * What a game-specific analyser returns: the twenty-seven KPI payloads plus the composition
 * they were computed on and the parameters they were computed with.
 *
 * It exists so the plugins never touch Doctrine — they compute, the Core persists (see
 * `DeckAnalyseService`). Each payload stays an untyped array because its shape is
 * game-specific: the Core only ever stores it as JSON and hands it back untouched.
 *
 * `$maxUses` is the odd one out on purpose: it is a usage bound, not a probability, and
 * is kept on its own axis so the two are never read as comparable.
 *
 * `$cards` is not a KPI at all — it is the **composition the KPI were computed on**, which
 * the plugin returns rather than the Core deriving it. The Core could walk `DeckCard` and
 * group by section without knowing a single game concept, and that would be wrong here: the
 * analysed composition is the *post-substitution* one, and only the plugin knows a
 * substitution happened. A snapshot that described a different deck than the numbers beside
 * it would be worse than no snapshot.
 *
 * The shape of each payload is documented on the matching property of `DeckAnalyse`.
 */
final readonly class DeckAnalyseResult
{
    /**
     * @param array<string, mixed> $openingHandProbabilities
     * @param array<string, mixed> $cumulativeDrawProbabilityByTurn
     * @param array<string, mixed> $mulliganGain
     * @param array<string, mixed> $runeConsistencyByTurn
     * @param array<string, mixed> $redundancyThresholds
     * @param array<string, mixed> $comboProbabilities
     * @param array<string, mixed> $floodRisk
     * @param array<string, mixed> $screwRisk
     * @param array<string, mixed> $roleDensity
     * @param array<string, mixed> $playability
     * @param array<string, mixed> $openingHandKeep
     * @param array<string, mixed> $deckExhaustion
     * @param array<string, mixed> $drawPotential
     * @param array<string, mixed> $costCurve
     * @param array<string, mixed> $domainBalance
     * @param array<string, mixed> $runeEconomy
     * @param array<string, mixed> $powerBalance
     * @param array<string, mixed> $boardPressure
     * @param array<string, mixed> $battlefieldSelection
     * @param array<string, mixed> $interactionSpeed
     * @param array<string, mixed> $combatModifiers
     * @param array<string, mixed> $legendProfile
     * @param array<string, mixed> $removalDensity
     * @param array<string, mixed> $tokenPressure
     * @param array<string, mixed> $legality
     * @param array<string, mixed> $pointScoring
     * @param array<string, mixed> $runePotential
     * @param array<string, mixed> $maxUses
     * @param array<string, mixed> $cards
     * @param array<string, mixed> $parameters
     */
    public function __construct(
        public array $openingHandProbabilities,
        public array $cumulativeDrawProbabilityByTurn,
        public array $mulliganGain,
        public array $runeConsistencyByTurn,
        public array $redundancyThresholds,
        public array $comboProbabilities,
        public array $floodRisk,
        public array $screwRisk,
        public array $roleDensity,
        public array $playability,
        public array $openingHandKeep,
        public array $deckExhaustion,
        public array $drawPotential,
        public array $costCurve,
        public array $domainBalance,
        public array $runeEconomy,
        public array $powerBalance,
        public array $boardPressure,
        public array $battlefieldSelection,
        public array $interactionSpeed,
        public array $combatModifiers,
        public array $legendProfile,
        public array $removalDensity,
        public array $tokenPressure,
        public array $legality,
        public array $pointScoring,
        public array $runePotential,
        public array $maxUses,
        public array $cards,
        public array $parameters,
    ) {
    }
}
