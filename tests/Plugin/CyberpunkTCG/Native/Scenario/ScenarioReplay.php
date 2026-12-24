<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredSetupDraws;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredTops;
use App\Plugin\CyberpunkTCG\Game\Engine\Concession;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;

/**
 * A tracked case played by the PHP engine from what the case says ALONE — its start, its declaration, its book —, as
 * the Rust engine will (cyberpunk E12/3.2): what the export forgot of a test shows here, before the Rust reads it.
 */
final readonly class ScenarioReplay
{
    private ?Referee $referee;

    /** @param array<string, mixed> $case */
    public function __construct(
        private array $case,
        private ?CharacteristicsReader $cards,
        private ?Abilities $abilities,
    ) {
        $start = GameStateVersion::read($case['start']['version'], $case['start']['payload']);
        $draws = null === $case['declared'] ? null : self::draws($case['declared'], $start);
        // An offer asked of a state without a seed or a declaration needs no referee, and could not have one.
        $this->referee = null === $start->seed && null === $draws
            ? null
            : Referee::for($start, $draws, $cards, $abilities);
    }

    /** @return string|null the first gesture whose answer is not the one written; `null` when every one is */
    public function differs(): ?string
    {
        $state = GameStateVersion::read($this->case['start']['version'], $this->case['start']['payload']);
        foreach ($this->case['gestures'] as $rank => $gesture) {
            [$given, $state] = $this->play($gesture, $state);
            $expected = $gesture['expected'];
            if (isset($expected['result']['state'], $given['result'])) {
                $left = $state->toArray();
                $given['result']['state'] = ['version' => GameStateVersion::CURRENT]
                    + (isset($expected['result']['state']['sha256'])
                        ? ['sha256' => hash('sha256', self::json($left))]
                        : ['payload' => $left]);
            }
            [$played, $written] = [self::json($given), self::json($expected)];
            if ($played !== $written) {
                return sprintf("gestures[%d] %s\n%s\n%s", $rank, $gesture['route'], $played, $written);
            }
        }

        return null;
    }

    /**
     * As `http.md#declared` reads a declaration: during the setup its piles are named against the origin, read again
     * from the state; past it, a state no longer shows them and only the roll in is left to draw.
     *
     * @param array<string, mixed> $declared
     */
    private static function draws(array $declared, GameState $start): DeclaredSetupDraws
    {
        $declaration = Declaration::fromArray($declared);
        if ($start->turn > 0) {
            return new DeclaredSetupDraws($declaration, new DeclaredTops(
                Declaration::of($declared['rolls'], gigs: $declared['gigs']),
                $start,
            ));
        }
        $origin = $start;
        foreach ($start->seats as $seat) {
            $deck = [...$seat->cards(ZoneKind::Hand), ...$seat->cards(ZoneKind::Deck)];
            $origin = $origin->withSeat($seat
                ->withCards(ZoneKind::Hand, [])
                ->withCards(ZoneKind::Deck, self::listed($deck))
                ->withCards(ZoneKind::Legends, self::listed($seat->cards(ZoneKind::Legends))));
        }

        return new DeclaredSetupDraws($declaration, new DeclaredTops($declaration, $origin));
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<CardInstance> in the order of the deck list, the one of the identities
     */
    private static function listed(array $cards): array
    {
        usort($cards, static fn (CardInstance $a, CardInstance $b): int => strcmp($a->id, $b->id));

        return $cards;
    }

    /**
     * @param array<string, mixed> $gesture
     *
     * @return array{array<string, mixed>, GameState}
     */
    private function play(array $gesture, GameState $state): array
    {
        try {
            return match ($gesture['route']) {
                'advance' => $this->advance($state),
                'answer' => $this->answer($state, $gesture['request']['seat'], $gesture['request']['action']),
                'legal-actions' => [['result' => ['offer' => LegalActions::offer($state, $this->cards, $this->abilities)
                    ?->toArray()]], $state],
                'concede' => self::concede($state, $gesture['request']['seat']),
                default => throw new \UnexpectedValueException($gesture['route']),
            };
        } catch (\Exception $raised) {
            return [['raises' => ['exception' => (new \ReflectionClass($raised))->getShortName(),
                'message' => $raised->getMessage()]], $state];
        }
    }

    /** @return array{array<string, mixed>, GameState} */
    private function advance(GameState $state): array
    {
        $step = $this->referee?->advance($state);

        return [['result' => ['step' => $step?->toArray(), 'skipped' => self::skipped($step->skipped ?? [])]],
            $step->state ?? $state];
    }

    /** @return array{array<string, mixed>, GameState} */
    private function answer(GameState $state, int $seat, string $action): array
    {
        $answer = $this->referee?->answer($state, $seat, $action);
        if (null === $answer?->fact) {
            $verdict = $answer->verdict
                ?? LegalActions::offer($state, $this->cards, $this->abilities)?->judge($seat, $action);

            return [self::refused($verdict), $state];
        }

        return [['result' => ['fact' => $answer->fact->toArray(), 'paid' => $answer->paid,
            'skipped' => self::skipped($answer->skipped)]], $answer->state];
    }

    /** @return array{array<string, mixed>, GameState} */
    private static function concede(GameState $state, int $seat): array
    {
        try {
            $after = Concession::of($state, $seat);
        } catch (\LogicException $over) {
            return [['refusal' => ['code' => 'game_over', 'rule' => $state->result?->cause->rule(),
                'message' => $over->getMessage()]], $state];
        }

        return [['result' => ['result' => $after->result?->toArray() + ['rule' => '1.16']]], $after];
    }

    /** @return array<string, mixed> */
    private static function refused(?ActionVerdict $verdict): array
    {
        return ['refusal' => ['code' => 'action_refused', 'rule' => $verdict?->rule, 'message' => $verdict?->reason]];
    }

    /**
     * @param list<SkippedEffect> $skipped
     *
     * @return list<array<string, mixed>>
     */
    private static function skipped(array $skipped): array
    {
        return array_map(static fn (SkippedEffect $effect): array => $effect->toArray(), $skipped);
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
