<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\LaterRoles;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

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
 * Read: « for free » only. Named unread — a play that pays its cost (Alt Cunningham), « another » Unit of a Gear's
 * line (the card it was equipped to, which the state does not keep: The Relic), a play `instead` of the instruction
 * that chooses its card (The Heist: the Gear must be chosen before its « may … instead » is asked).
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

        return match (true) {
            null === $target => 'play: its target',
            true !== ($node->fields['free'] ?? null) => 'play: its cost',
            'another' === ($target['quantifier'] ?? null) => 'play: « another », the card a Gear was equipped to',
            'instead' === $node->link => 'play: « instead » of the instruction that chooses its card',
            default => NodeForm::unread($node, ['target', 'from', 'free']),
        };
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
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
        $triggering = $context->triggering ?? throw new \LogicException('A card played meets {PLAY}: no Triggering.');
        $plays = $triggering->playing();
        $seat = $context->effect()->controller;
        $holder = $context->bound($at . '.holder')->cards[0] ?? null;
        $state = $context->state;
        $played = [];
        $skipped = [];
        foreach ((new Designated($context))->cards($context, $node, $at) as $id) {
            $done = $plays->byEffect($state, $seat, $id, $holder);
            if (null === $done) {
                continue; // 11.7.1.1: it cannot follow the rules of its type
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
}
