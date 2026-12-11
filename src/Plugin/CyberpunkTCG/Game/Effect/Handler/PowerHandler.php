<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Asked;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetForms;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetSpan;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="gain-lose"></a>
 * The verbs `gain_power` and `lose_power` — cyberpunk E8/2.15: « This Unit gains power equal to that card's cost this
 * turn » (Sasha Yakovleva), « A rival Unit loses power equal to this Unit's power this turn » (Rogue Amendiares). The
 * piece is the `actor` — chosen when the text says « a » —, the amount `equalTo` one property read **at the
 * resolution** (`countedAt: resolution`) and [given for its duration](PowerGift.php), negative for `lose_power`.
 *
 * The amount read: the printed **cost** of the card a `ref` names (« that card », the antecedent's binding); the
 * current **power** of « this Unit » (`Card\CurrentPower`, the power the source remembers once it has left, 10.10.1).
 * A null cost is no number (2.10.2): nothing is gained. **The value of « a friendly max Gig »** (E8/2.23.1, El
 * Sombrerón): the Gig is chosen (`Request\Effect\Asked::MEASURED`, FAQ A89: any max Gig), its value read at the
 * resolution and frozen (A90) — no such Gig, nothing chosen and nothing gained. Any other amount is named unread.
 */
final readonly class PowerHandler implements VerbHandler
{
    public function __construct(private string $verb)
    {
        if ('gain_power' !== $verb && 'lose_power' !== $verb) {
            throw new \InvalidArgumentException(sprintf('« %s » neither gains nor loses power.', $verb));
        }
    }

    public function verb(): string
    {
        return $this->verb;
    }

    public function unread(Effect $node): ?string
    {
        $equal = $node->fields['amount']['equalTo'] ?? null;
        $of = \is_array($equal) ? ($equal['of'] ?? null) : null;
        $read = \is_array($of) && match ($equal['property'] ?? null) {
            'cost' => isset($of['ref']) && null === TargetForms::unread($of),
            'power' => 'this' === ($of['ref'] ?? null) && !isset($of['designates']),
            'value' => null !== Asked::measured($node) && null === TargetForms::unread($of),
            default => false,
        };
        if (!$read || 1 !== \count((array) $node->fields['amount'])) {
            return sprintf('%s: its amount', $this->verb);
        }
        if (null === PowerGift::duration($node) || 'resolution' !== ($node->fields['countedAt'] ?? null)) {
            return sprintf('%s: its duration', $this->verb);
        }
        $actor = TargetForms::unread(Designated::role($node, 'actor'));

        return null === $actor
            ? NodeForm::unread($node, ['actor', 'amount', 'duration', 'countedAt'])
            : sprintf('%s: %s', $this->verb, $actor);
    }

    public function roles(Effect $node): array
    {
        $roles = null === TargetSpan::of(Designated::role($node, 'actor')) ? [] : ['actor'];

        return null === Asked::measured($node) ? $roles : [...$roles, Asked::MEASURED];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $amount = $this->amount($context, $node, $at);
        $ids = (new Designated($context))->cards($context, $node, $at, 'actor');

        return PowerGift::given($context, $node, $at, $ids, null === $amount ? null : (
            'lose_power' === $this->verb ? -$amount : $amount
        ));
    }

    private function amount(Resolving $context, Effect $node, string $at): ?int
    {
        /** @var array<string, mixed> $equal */
        $equal = $node->fields['amount']['equalTo'];
        /** @var array<string, mixed> $of */
        $of = $equal['of'];
        if ('value' === $equal['property']) { // E8/2.23.1: the Gig chosen (FAQ A89), its value now, frozen (A90)
            $die = $context->bound($at . '.' . Asked::MEASURED)->dice[0] ?? null;
            $located = null === $die ? null : GigValues::located($context->state, $die);

            return null === $located ? null : $located[1]->value;
        }
        if ('power' === $equal['property']) {
            $source = $context->effect()->source;
            $there = null !== $source->seat && \in_array(
                $context->state->seat($source->seat)->zoneOf($source->id),
                [ZoneKind::Field, ZoneKind::Legends],
                true,
            );

            return $there ? (new CurrentPower($context->cards))->of($context->state, $source->id) : $source->power;
        }
        foreach (Designated::referredBy($context, $node, $of) as $id) {
            foreach ($context->state->seats as $seat) {
                foreach ($seat->allCards() as $card) {
                    if ($card->id === $id) {
                        return $context->cards->characteristics($card->card)->cost;
                    }
                }
            }
        }

        return null;
    }
}
