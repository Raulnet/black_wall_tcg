<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="becomes"></a>
 * « If it becomes a min Gig, draw 1 » — cyberpunk E8/2.23.3, 6.3.1: the Gig an earlier instruction of the line changed
 * (its antecedent, `effects.N.target`) **was changed by it** — the instruction took place, its binding at `effects.N`
 * naming the die — and now shows its lowest value (`min`) or its highest (`max`). A Gig already at its minimum is not
 * decreased, so it does not become one (FAQ A129). Another subject or object is named unread.
 */
final readonly class BecomesCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'text', 'subject', 'object'];
    private const array STATES = [['min'], ['max']];

    public function test(): string
    {
        return 'becomes';
    }

    public function unread(array $condition): ?string
    {
        $object = $condition['object'] ?? null;
        $read = [] === array_diff(array_keys($condition), self::KEYS) && null !== self::instruction($condition)
            && \is_array($object) && ['gig'] === ($object['types'] ?? null)
            && \in_array($object['states'] ?? null, self::STATES, true)
            && [] === array_diff(array_keys($object), ['quantifier', 'states', 'types', 'text']);

        return $read ? null : 'becomes: its subject or its object';
    }

    public function holds(Resolving $context, array $condition): bool
    {
        $changed = $context->bound((string) self::instruction($condition))->dice ?? [];
        $max = ['max'] === ($condition['object']['states'] ?? null);
        foreach ($changed as $identity) {
            $shows = null;
            foreach ($context->state->seats as $seat) {
                foreach ($seat->dice(ZoneKind::Gig) as $die) {
                    $shows = $identity->names($die) ? $die->value : $shows;
                }
            }
            if ($shows !== ($max ? $identity->shape->sides() : 1)) {
                return false;
            }
        }

        return [] !== $changed;
    }

    /**
     * The place of the instruction whose target the subject is (`effects.0` for `effects.0.target`), `null` else.
     *
     * @param array<mixed> $condition
     */
    private static function instruction(array $condition): ?string
    {
        $subject = $condition['subject'] ?? null;
        $at = \is_array($subject) && \in_array($subject['ref'] ?? null, ['it', 'that'], true)
            ? ($subject['antecedent']['at'] ?? null) : null;

        return \is_string($at) && 1 === preg_match('/^(effects\.\d+)\.target$/', $at, $match) ? $match[1] : null;
    }
}
