<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="equip"></a>
 * The verb `equip` in its one printed form — cyberpunk E8/2.23.5, 11.9.1, 4.10: « Play a CYBERWARE Gear … for
 * free. Equip it only to another friendly Unit. » (Viktor Vektor: You Might Feel a Little Pinch). The Gear is equipped
 * when it is played (4.10, 11.7.1): this instruction does not equip it a second time, it **narrows the holder** the
 * play asks ([`Asked::role()`](../../Request/Effect/Asked.php#le-porteur)) to its `object` — another friendly Unit,
 * never a Legend nor the source. No such Unit, the Gear cannot be played (11.7.1.1); FAQ A284: one there is, it is
 * played.
 *
 * Read: `modality: only`, its target « it » the card the instruction just before plays. Its binding is the Gear now
 * equipped, none when it was not played.
 */
final readonly class EquipHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'equip';
    }

    /** Whether `$node` narrows the holder of the Gear the instruction before it plays (« Equip it only to … »). */
    public static function narrows(Effect $node): bool
    {
        $antecedent = $node->fields['target']['antecedent'] ?? null;

        return 'equip' === $node->verb && 'only' === $node->modality && null === $node->link
            && 'it' === ($node->fields['target']['ref'] ?? null) && \is_array($node->fields['object'] ?? null)
            && \is_array($antecedent) && ['play'] === ($antecedent['verbs'] ?? null)
            && 'target' === $antecedent['role'];
    }

    public function unread(Effect $node): ?string
    {
        if (!self::narrows($node)) {
            return 'equip: another form than « Equip it only to … » after a play';
        }

        return NodeForm::unread($node, ['target', 'object']);
    }

    public function roles(Effect $node): array
    {
        return [];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $at0 = (string) ($node->fields['target']['antecedent']['at'] ?? '');
        $played = $context->bound((string) preg_replace('/\.target$/', '', $at0))->cards ?? [];
        $equipped = [];
        foreach ($context->state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if (\in_array($card->id, $played, true) && null !== $card->equippedTo) {
                    $equipped[] = $card->id;
                }
            }
        }

        return new Resolved($context->state, [] === $equipped ? null : new Binding($at, $equipped));
    }
}
