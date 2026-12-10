<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\ActionRules;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * `choose_targets` (10.31.2) — cyberpunk E8/1.8: the pieces of ONE role of the instruction asked about, chosen in one
 * answer that designates them all, `choose_targets:s1-m03,s1-m05`; `choose_no_target` when the span allows 0 (« up
 * to », 2.8; a search that finds nothing, 11.17.4.1).
 *
 * <a id="ordre"></a>
 * **The order served**: the largest selections first — « as many as possible » (10.31.2) and « up to N » chosen at N
 * (ADR 0698) —, each size in the lexicographic order of the candidates' [written order](Targets.php#ordre), then
 * `choose_no_target` last. So the first answer is the first `max` candidates. A selection designates its pieces in the
 * candidates' order: the same pieces in another order are refused, as is a piece that is not a candidate, one named
 * twice, or a number outside the span.
 */
final readonly class TargetRules implements ActionRules
{
    /** Beyond this many selections the offer would not be read by anyone: a defect to name, not to serve. */
    private const int LARGEST = 4096;

    public function __construct(private Candidates $candidates, private TargetSpan $span)
    {
    }

    public function kinds(): array
    {
        return [ActionKind::ChooseTargets, ActionKind::ChooseNoTarget];
    }

    public function candidates(GameState $state, int $seat): array
    {
        $pieces = $this->candidates->designations;
        $actions = [];
        for ($size = $this->span->max ?? 0; $size >= max(1, $this->span->min); --$size) {
            foreach (self::combinations(count($pieces), $size) as $indexes) {
                $actions[] = new LegalAction(
                    ActionKind::ChooseTargets,
                    array_map(static fn (int $i): string => $pieces[$i], $indexes),
                );
                if (count($actions) > self::LARGEST) {
                    throw new \LogicException(sprintf(
                        'A choice of targets offers more than %d selections.',
                        self::LARGEST,
                    ));
                }
            }
        }
        if (0 === $this->span->min) {
            $actions[] = new LegalAction(ActionKind::ChooseNoTarget);
        }

        return $actions;
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $chosen = $action->designates;
        if (ActionKind::ChooseNoTarget === $action->kind) {
            return [] === $chosen && 0 === $this->span->min ? null : ActionVerdict::refuse('10.31.2', sprintf(
                'At least %d target(s) must be chosen: as many as possible up to the number asked.',
                $this->span->min,
            ));
        }
        $written = $this->candidates->designations;
        $indexes = array_map(static fn (string $piece): int|false => array_search($piece, $written, true), $chosen);
        if (in_array(false, $indexes, true)) {
            return ActionVerdict::refuse('10.31.2', 'A piece chosen is not a valid target of this instruction.');
        }
        $sorted = $indexes;
        sort($sorted);
        if ($sorted !== $indexes || count(array_unique($indexes)) !== count($indexes)) {
            return ActionVerdict::refuse('10.31.2', 'The pieces are named once each, in the order they are served.');
        }
        $count = count($chosen);
        if ($count < max(1, $this->span->min) || $count > ($this->span->max ?? 0)) {
            return ActionVerdict::refuse('10.31.2', sprintf(
                '%d target(s) chosen: this choice takes from %d to %d.',
                $count,
                $this->span->min,
                $this->span->max ?? 0,
            ));
        }

        return null;
    }

    /** @return \Generator<list<int>> every `$size` of `$count` indexes, in lexicographic order */
    private static function combinations(int $count, int $size, int $from = 0): \Generator
    {
        if (0 === $size) {
            yield [];

            return;
        }
        for ($i = $from; $i <= $count - $size; ++$i) {
            foreach (self::combinations($count, $size - 1, $i + 1) as $rest) {
                yield [$i, ...$rest];
            }
        }
    }
}
