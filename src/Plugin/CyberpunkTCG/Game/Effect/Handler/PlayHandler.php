<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\LaterRoles;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;

/**
 * <a id="play"></a>
 * The verb `play` — cyberpunk E8/2.23, 11.7.2, 11.7.3: « Play a Gear with cost 2 or less from your hand for free »
 * (River Ward), « Play up to 2 Units with cost 3 or less from your trash for free » (We Gotta Live Together), « You
 * may play it for free » of the top card revealed (Judy Álvarez). Each card designated — chosen among the controller's
 * areas the text names (`from`), or met by an earlier instruction (`it`) — is played by **the gesture of the turn**,
 * [`Turn\PlayACard::byEffect()`](../../Turn/PlayACard.php#jouer-par-un-effet): revealed, its type followed, its {PLAY}
 * and « When you play » met (FAQ A142), a Program's text pending (4.14). **A Gear asks its holder after it is chosen**
 * ([`LaterRoles`](../LaterRoles.php#un-role-plus-tard), `holder`): a friendly Unit of the field or face-up Legend
 * (4.10.2, FAQ A220: not necessarily the source); none, it is not played (11.7.1.1, FAQ A219).
 *
 * <a id="le-prochain-program"></a>
 * **« Your next Program this turn plays for -1 €$ for each friendly min Gig, to a minimum of 1 €$ »** (E8/2.23.4, Alt
 * Cunningham: Soulkiller Architect) plays nothing: it writes an effect with a duration for its controller
 * (`effects.lasting`, no card, `this_turn`), its reduction counted now (FAQ A41) in `amount`, read and spent by
 * [`Gestures`](../Persistent/Gestures.php#le-prochain-program).
 *
 * <a id="jouer-en-payant"></a>
 * **A play that is not « for free » pays the card's cost** (E8/2.23.5, 11.7.1, 11.7.3 — Alt Cunningham: Soulkiller
 * Architect, « (You still pay its cost.) »): the amount every effect on that card's cost gives (11.11.2), paid as from
 * the hand; a card its player cannot pay for is not played (11.7.1.1, 11.7.1.2: the attempt is undone) — and is not
 * offered either ([`PayableTargets`](../../Request/Effect/PayableTargets.php#les-cartes-payables), E8/2.23.6, ADR
 * 0707), so a chosen card is always paid for.
 *
 * « another » Unit of a Gear's line is another than the card the Gear was equipped to (The Relic: `PieceFilter`); a
 * play `instead` of the instruction that chooses its card (The Heist) is asked once that card is chosen (the
 * executor's [« may … instead »](../Executor.php#un-may-instead)); « Equip it only to another friendly Unit » (Viktor
 * Vektor) narrows the holder asked ([`EquipHandler`](EquipHandler.php#equip)).
 */
final readonly class PlayHandler implements VerbHandler, LaterRoles
{
    public function verb(): string
    {
        return 'play';
    }

    public function unread(Effect $node): ?string
    {
        $target = Designated::role($node, 'target');
        if (Gestures::nextProgram($node)) {
            return 'this_turn' === ($node->fields['duration'] ?? null)
                ? NodeForm::unread($node, ['actor', 'costChange', 'minimum', 'duration', 'forEach', 'countedAt'])
                : 'play: the next Program, another duration';
        }

        return null === $target ? 'play: its target' : NodeForm::unread($node, ['target', 'from', 'free']);
    }

    public function roles(Effect $node): array
    {
        return Gestures::nextProgram($node) ? [] : NodeForm::chosen($node);
    }

    public function later(Resolving $context, Effect $node, string $at): array
    {
        if (null !== $context->bound($at . '.holder')) {
            return [];
        }
        foreach ((new Designated($context))->cards($context, $node, $at) as $id) {
            foreach ($context->state->seats as $seat) {
                foreach ($seat->allCards() as $card) {
                    if ($card->id === $id && CardType::Gear === $context->cards->characteristics($card->card)->type) {
                        return ['holder'];
                    }
                }
            }
        }

        return [];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        if (Gestures::nextProgram($node)) {
            return self::next($context, $node, $at);
        }
        $triggering = $context->triggering ?? throw new \LogicException('A card played meets {PLAY}: no Triggering.');
        $plays = $triggering->playing();
        $seat = $context->effect()->controller;
        $holder = $context->bound($at . '.holder')->cards[0] ?? null;
        $state = $context->state;
        $played = [];
        $skipped = [];
        $free = true === ($node->fields['free'] ?? null);
        foreach ((new Designated($context))->cards($context, $node, $at) as $id) {
            $done = $plays->byEffect($state, $seat, $id, $holder, $free);
            if (null === $done) {
                continue; // 11.7.1.1: it cannot follow the rules of its type, or cannot be paid for
            }
            $state = $done->state;
            $played[] = $id;
            array_push($skipped, ...$done->skipped);
        }

        return new Resolved(
            $state,
            [] === $played ? null : new Binding($at, $played),
            ['played' => ['cards' => $played, 'holder' => $holder]],
            $skipped,
        );
    }

    /** [The next Program](#le-prochain-program) of the controller cheaper this turn, by what is counted now. */
    private static function next(Resolving $context, Effect $node, string $at): Resolved
    {
        $forEach = $node->fields['forEach'] ?? null;
        $times = \is_array($forEach) ? Counting::count($context, $forEach) : 1;
        $amount = (int) ($node->fields['costChange']['value'] ?? 0) * $times;
        $effect = $context->effect();
        $lasting = new LastingEffect(
            $effect->source,
            $effect->controller,
            $effect->line,
            $at,
            [],
            $amount,
            EffectDuration::ThisTurn,
            null,
            $context->state->turn,
        );
        $effects = $context->state->effects;

        return new Resolved(
            $context->state->withEffects($effects->withLasting([...$effects->lasting, $lasting])),
            new Binding($at),
            ['nextProgram' => ['seat' => $effect->controller, 'change' => $amount]],
        );
    }
}
