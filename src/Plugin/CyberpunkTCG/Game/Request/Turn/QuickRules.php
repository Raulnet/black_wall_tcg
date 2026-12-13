<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="quick"></a>
 * The {Quick} reactions of the React Step — cyberpunk E8/2.22, 9.10, 11.30: « You may also activate this effect (or
 * play this Program) as a reaction to a rival Unit's attack », its costs paid all the same (11.30.3). In the Main Phase
 * a {Quick} line is played or activated as any other (11.30.2, FAQ A14): `play_program`, `activate`.
 *
 * - `react_play_program` (9.10.1, 11.30.1.1) — a Program of the hand whose {Quick} line the engine executes, judged as
 *   `play_program` ([`PlayRules`](PlayRules.php): its cost, modified, payable in full);
 * - `react_activate` (9.10, 11.30.1.2) — a {Quick} activated line the engine executes, judged as `activate`
 *   ([`ActivateRules`](ActivateRules.php#refus): `{Spend}` on a ready card without Lag — FAQ A16, A226 —, `N €$`
 *   payable, the effect valid), of a card face up on the field (11.30.1.2) **or of a Legend face up in the Legends
 *   area** — [the Legends area](#le-legends-area).
 *
 * <a id="le-legends-area"></a>
 * **A Legend of the Legends area activates its {Quick} line in the React Step** — E8/2.23.10, ADR 0801, FAQ A107:
 * Goro Takemura: Vengeful Bodyguard, a Legend with no cost that never goes to the field, gives {Blocker} « during the
 * React step ». 11.30.1.2 reads « face-up on the field »; the FAQ is followed. A face-down Legend shows no effect
 * (`ActivateRules`: not offered). **A Gear equipped to a face-up Legend of the Legends area** offers the {Quick} line
 * its holder inherits (4.11.3) the same way — E8/2.23.11, ADR 0810, FAQ A232 (Overwatch: Panam's Gift) —, `{Spend}`
 * spending the holder, as in the Main Phase (`ActivateRules`, ADR 0559); a Gear on a face-down Legend offers nothing.
 *
 * A {Quick} line the engine skips is never offered as a reaction (as `activate`, E8/2.19): the Program is still played
 * in the Main Phase, its text skipped and counted (ADR 0692).
 */
final readonly class QuickRules implements ActionRules
{
    private EngineCoverage $coverage;

    public function __construct(
        private Abilities $abilities,
        private PlayRules $plays,
        private ActivateRules $activations,
        private CharacteristicsReader $cards,
    ) {
        $this->coverage = new EngineCoverage(EngineCapabilities::declared());
    }

    public function kinds(): array
    {
        return [ActionKind::ReactPlayProgram, ActionKind::ReactActivate];
    }

    public function candidates(GameState $state, int $seat): array
    {
        $actions = [];
        $inner = [...$this->plays->candidates($state, $seat), ...$this->activations->candidates($state, $seat)];
        foreach ($inner as $one) {
            $kind = match ($one->kind) {
                ActionKind::PlayProgram => ActionKind::ReactPlayProgram,
                ActionKind::Activate => ActionKind::ReactActivate,
                default => null,
            };
            if (null !== $kind) {
                $actions[] = new LegalAction($kind, $one->designates);
            }
        }

        return $actions;
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $program = ActionKind::ReactPlayProgram === $action->kind;
        $card = $action->designates[0] ?? '';
        $zone = $state->seat($seat)->zoneOf($card);
        if ($program ? ZoneKind::Hand !== $zone : !$this->activatedFrom($state, $seat, $card, $zone)) {
            return ActionVerdict::refuse($program ? '9.10.1' : '11.30.1.2', sprintf(
                '%s is not %s.',
                $card,
                $program
                    ? 'a card of the hand'
                    : 'a card face up on the field, or a Legend of the Legends area or its Gear',
            ));
        }
        $inner = new LegalAction($program ? ActionKind::PlayProgram : ActionKind::Activate, $action->designates);
        $judged = ($program ? $this->plays : $this->activations)->refusal($state, $seat, $inner);
        if (null !== $judged) {
            return $judged;
        }

        return $this->quick($state, $seat, $card, $program ? null : $action->designates[1] ?? '')
            ? null
            : ActionVerdict::refuse('11.30.1', sprintf('%s has no {Quick} line the engine executes.', $card));
    }

    /**
     * 11.30.1.2, [ADR 0801, ADR 0810](#le-legends-area): the field, or the Legends area for a Legend itself or a Gear
     * equipped to a face-up Legend there.
     */
    private function activatedFrom(GameState $state, int $seat, string $id, ?ZoneKind $zone): bool
    {
        if (ZoneKind::Field === $zone) {
            return true;
        }
        $card = ZoneKind::Legends === $zone ? self::card($state, $seat, $id) : null;
        if (null !== $card?->equippedTo) {
            $holder = self::card($state, $seat, $card->equippedTo);
            $card = true === $holder?->faceUp && ZoneKind::Legends === $state->seat($seat)->zoneOf($holder->id)
                ? $holder
                : null;
        }

        return null !== $card && null === $card->equippedTo
            && CardType::Legend === $this->cards->characteristics($card->card)->type;
    }

    private static function card(GameState $state, int $seat, string $id): ?CardInstance
    {
        foreach ($state->seat($seat)->allCards() as $one) {
            if ($one->id === $id) {
                return $one;
            }
        }

        return null;
    }

    /** Whether the card's line — the Program's text, or the activated line `$line` — is {Quick} and executed. */
    private function quick(GameState $state, int $seat, string $id, ?string $line): bool
    {
        $card = self::card($state, $seat, $id);
        $index = null === $line ? null : Designation::indexOf('l', $line);
        foreach (null === $card ? [] : $this->abilities->abilities($card->card)->lines as $one) {
            $genre = null === $index ? LineGenre::ProgramEffect : LineGenre::Activated;
            if ($genre === $one->genre && (null === $index || $index === $one->index)
                && true === $one->ability?->quick && 'executed' === $this->coverage->verdict($one)->state) {
                return true;
            }
        }

        return false;
    }
}
