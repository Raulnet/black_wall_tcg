<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetForms;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="move"></a>
 * The verb `move` — cyberpunk E8/2.16: the one form the corpus prints, « Move a Gear from this Legend to an unequipped
 * friendly Unit » (Panam Palmer: Nomad Cavalry). It moves no Gig: a Gear equipped to the source (`source: this`,
 * `PrintedTargets`) is chosen, then the Unit, and the Gear is equipped to it — last of the Unit's area (11.9.1.3: an
 * equipped Gear lies in its holder's area), its `equippedTo` the Unit (4.10). The rulebook has no glossary entry for
 * it: read at the letter. A Gear no longer equipped to the source, or a Unit no longer in play, does nothing.
 */
final readonly class MoveHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'move';
    }

    public function unread(Effect $node): ?string
    {
        $source = Designated::role($node, 'source');
        if ('this' !== ($source['ref'] ?? null) || ['gear'] !== (Designated::role($node, 'target')['types'] ?? null)) {
            return sprintf('move: « %s », not a Gear from this card', $node->text);
        }

        return TargetForms::unread(Designated::role($node, 'object'))
            ?? NodeForm::unread($node, ['target', 'source', 'object']);
    }

    public function roles(Effect $node): array
    {
        return ['target', 'object'];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $gear = $context->bound($at . '.target')->cards[0] ?? null;
        $unit = $context->bound($at . '.object')->cards[0] ?? null;
        $state = $context->state;
        $from = null === $gear ? null : self::where($state, $gear);
        $to = null === $unit ? null : self::where($state, $unit);
        $source = $context->effect()->source->id;
        if (null === $from || null === $to || $from[2]->equippedTo !== $source) {
            return new Resolved($state, null);
        }
        $left = array_values(array_filter(
            $state->seat($from[0])->cards($from[1]),
            static fn (CardInstance $card): bool => $card->id !== $gear,
        ));
        $state = $state->withSeat($state->seat($from[0])->withCards($from[1], $left));
        $holder = $state->seat($to[0]);
        $state = $state->withSeat($holder->withCards($to[1], [
            ...$holder->cards($to[1]),
            $from[2]->withEquippedTo($unit),
        ]));

        return new Resolved($state, new Binding($at, [(string) $gear]), ['equipped' => [
            'card' => $gear,
            'from' => $source,
            'to' => $unit,
        ]]);
    }

    /** @return array{0: int, 1: ZoneKind, 2: CardInstance}|null */
    private static function where(GameState $state, string $id): ?array
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($id);
            foreach (null === $zone ? [] : $seat->cards($zone) as $card) {
                if (null !== $zone && $card->id === $id) {
                    return [$seat->seat, $zone, $card];
                }
            }
        }

        return null;
    }
}
