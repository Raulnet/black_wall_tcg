<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\Restrictions;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="spend-ready"></a>
 * The verbs `spend` and `ready` by an effect — cyberpunk E8/2.15, 3.5, 3.6: each card the target designates
 * ({@see Designated}: chosen, `this`, `it`) that lies where a card has an orientation (the field, the Legends area,
 * the Eddies area) and is not already so turned is turned — spent sideways, readied upright. The rulebook has no
 * glossary entry for either verb: read at the letter of 3.5 and 3.6.
 *
 * **A card already so turned is not turned again** and is not in the binding (10.6.2: that part does nothing) — « If
 * you do » reads only the cards turned. Spending by an effect is not the cost of a {Spend} (11.19.2) and declares no
 * attack: it triggers nothing a keyword names (« when this Unit is spent » is a trigger written in words, E8/2.18).
 *
 * **« ready 2 Eddies »** (E8/2.23.1): two of the controller's Eddies (5.8.1.1), chosen among the spent ones;
 * **« Spend a rival Unit for each friendly value-pair of Gigs »** (`forEach`, counted at the resolution): as many
 * rival Units chosen as there are pairs ([`EffectOffer`](../../Request/Effect/EffectOffer.php#l-offre)). A card
 * already so turned is no target to choose (10.5), except a rival Unit that « Spend a rival Unit » chooses, ready or
 * already spent (ADR 0803, [`PieceFilter`](../../Request/Effect/PieceFilter.php#tournable)).
 *
 * A « can't ready » (`modality: cannot`, a prohibition with a duration) is not this verb: the modality chooses
 * [`RestrictionHandler`](RestrictionHandler.php#interdire) (E8/2.23.2), and a card it covers is not readied here.
 */
final readonly class OrientHandler implements VerbHandler
{
    public function __construct(private string $verb)
    {
        if ('spend' !== $verb && 'ready' !== $verb) {
            throw new \InvalidArgumentException(sprintf('« %s » turns no card (3.5, 3.6).', $verb));
        }
    }

    public function verb(): string
    {
        return $this->verb;
    }

    public function unread(Effect $node): ?string
    {
        if (!\is_array($node->fields['target'] ?? null)) {
            return sprintf('%s: its target', $this->verb);
        }

        if (isset($node->fields['forEach']) !== ('resolution' === ($node->fields['countedAt'] ?? null))) {
            return sprintf('%s: when it counts', $this->verb);
        }

        return NodeForm::unread($node, ['target', 'forEach', 'countedAt']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $to = 'spend' === $this->verb ? Readiness::Spent : Readiness::Ready;
        $ids = $this->turnable($context, (new Designated($context))->cards($context, $node, $at));
        $state = $context->state;
        $turned = [];
        foreach ($state->seats as $seat) {
            foreach ([ZoneKind::Field, ZoneKind::Legends, ZoneKind::Eddies] as $zone) {
                $cards = $seat->cards($zone);
                $changed = array_map(static function (CardInstance $card) use ($ids, $to, &$turned): CardInstance {
                    if (null === $card->readiness || $to === $card->readiness || !\in_array($card->id, $ids, true)) {
                        return $card;
                    }
                    $turned[] = $card->id;

                    return $card->withReadiness($to);
                }, $cards);
                if ($changed !== $cards) {
                    $state = $state->withSeat($state->seat($seat->seat)->withCards($zone, $changed));
                }
            }
        }
        $turned = array_values(array_filter($ids, static fn (string $id): bool => \in_array($id, $turned, true)));
        $heard = 'spend' === $this->verb ? $context->triggering?->spent($state, $turned) : null; // E8/2.18

        return new Resolved(
            $heard->state ?? $state,
            [] === $turned ? null : new Binding($at, $turned),
            [$this->verb => $turned, ...(null === $heard ? [] : ['pending' => $heard->count])],
            $heard->skipped ?? [],
        );
    }

    /**
     * E8/2.23.2, 2.6: a card an effect says « can't ready » is not readied (Pacifica Netrunner, Memory Relapse —
     * [`Restrictions`](../Restriction/Restrictions.php#le-lecteur)); spending is never forbidden in the corpus.
     *
     * @param list<string> $ids
     *
     * @return list<string>
     */
    private function turnable(Resolving $context, array $ids): array
    {
        $restrictions = 'ready' === $this->verb ? Restrictions::of($context->cards) : null;
        if (null === $restrictions) {
            return $ids;
        }
        $state = $context->state;

        return array_values(array_filter($ids, static function (string $id) use ($state, $restrictions): bool {
            foreach ($state->seats as $seat) {
                if (null !== $seat->zoneOf($id)) {
                    return null === $restrictions->forbids($state, 'ready', $id, $seat->seat);
                }
            }

            return true;
        }));
    }
}
