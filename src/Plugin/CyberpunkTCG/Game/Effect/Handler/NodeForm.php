<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetForms;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetSpan;

/**
 * What of an instruction's node a verb handler does not read — cyberpunk E8/2.14, the `unread()` of the verbs of the
 * hand and the deck: a key outside the handler's, then each role the handler reads (`target`, `source`, `forEach`)
 * whose form [`TargetForms`](../../Request/Effect/TargetForms.php#les-formes) does not read — a `forEach` of value-pairs
 * read by [`Counted`](Counted.php#pour-chaque) (E8/2.16).
 */
final class NodeForm
{
    /** The keys every instruction may carry, read by the executor itself (10.2, 10.3.3, 2.1.1). */
    private const array COMMON = ['kind', 'verb', 'text', 'modality', 'link', 'condition'];

    /** @param list<string> $keys the keys the handler reads, beyond the common ones */
    public static function unread(Effect $node, array $keys): ?string
    {
        $extra = array_diff(array_keys($node->fields), [...self::COMMON, ...$keys]);
        if ([] !== $extra) {
            return sprintf('%s: « %s »', $node->verb, implode(', ', $extra));
        }
        $placed = isset($node->fields['from']) || isset($node->fields['source']) || 'discard' === $node->verb;
        foreach (['target', 'source', 'forEach'] as $role) {
            $form = Designated::role($node, $role);
            $read = 'source' === $role && 'among_them' === ($form['ref'] ?? null)
                || 'forEach' === $role && null !== GigValues::pairForm($form);
            $unread = $read ? null : TargetForms::unread($form, $placed && 'target' === $role);
            if (null !== $unread) {
                return sprintf('%s: %s', $node->verb, $unread);
            }
        }

        return null;
    }

    /** @return list<string> the role the seat chooses — `target` when its node asks a choice (1.8), else none */
    public static function chosen(Effect $node): array
    {
        return null === TargetSpan::of(Designated::role($node, 'target')) ? [] : ['target'];
    }
}
