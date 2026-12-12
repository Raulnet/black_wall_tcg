<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\StealsFewer;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Action;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Replaced;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetSpan;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\AttackReading;
use App\Plugin\CyberpunkTCG\Game\Turn\Reached;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedGenre;

/**
 * <a id="steal"></a>
 * The verb `steal` by an effect — cyberpunk E8/2.16, 6.8, 11.5: « steal a rival Gig with a value not shared by a
 * friendly Gig » (Gorilla Arms). The rival dice are chosen (`choose_targets`, one at a time is one selection of
 * `TargetSpan`, 11.5.1.4.2), then move **together** to the end of the friendly Gig area (11.5.1.6.1), each keeping
 * its value (11.5.1.2) and its owner (1.7.3): the controller of the effect takes control of them (11.5.1.6), and both
 * Street Creds follow. In overtime, the seventh Gig wins at once (1.11, 1.13): the executor reads
 * [`Turn\OvertimeWin`](../../Turn/OvertimeWin.php#victoire-d-overtime) after the instruction, as the steal of an attack
 * does; outside overtime, 1.10 waits for the Start Phase.
 *
 * **A steal by an effect is a steal** (11.5.1: a game process, whoever its actor — 11.5.1.1.2): what triggers when a
 * Gig is stolen triggers after it moved (11.5.1.7). Those triggers are written in words (the fiche 2.18): like the
 * steal of an attack (`Turn\Steal`), the actor's « this Unit steals 1 or more Gigs » is skipped once and « steals a
 * Gig » once per Gig — when the text names a piece as the actor (« it also steals a Gig », `ref`). With no actor
 * printed, the player steals, and no piece's trigger is reached.
 *
 * **« A rival Unit steals 1 fewer Gig this turn »** (`amount.fewer`, Take Control, E8/2.23.1) is no steal: the Unit is
 * chosen and an effect with a duration names it ([`StealsFewer`](../Persistent/StealsFewer.php#moins-de-gigs)), which
 * this handler reads too — a Unit stealing by an effect steals that many fewer of the Gigs chosen (FAQ A254).
 *
 * **A Gig whose side is not written is a rival one** (« it also steals a Gig », Appetite for Destruction, E8/2.23.3):
 * a steal takes control of rival Gigs (11.5.1), which is what `Request\Effect\Asked::role()` offers.
 *
 * What it does not read: a prohibition (« can't steal », `modality: cannot` — the fiche 2.20, refused by
 * `Handlers`); a target written friendly.
 */
final readonly class StealHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'steal';
    }

    public function unread(Effect $node): ?string
    {
        if (self::fewer($node)) {
            return $this->fewerUnread($node);
        }
        $target = Designated::role($node, 'target');
        if ('rival' !== ($target['allegiance'] ?? 'rival') || ['gig'] !== ($target['types'] ?? null)) {
            return sprintf('steal: its target « %s », not rival Gigs', (string) ($target['text'] ?? '?'));
        }
        $actor = Designated::role($node, 'actor');
        if (null !== $actor && !\in_array($actor['ref'] ?? null, ['this', 'it'], true)) {
            return sprintf('steal: its actor « %s »', (string) ($actor['text'] ?? '?'));
        }

        return NodeForm::unread($node, ['target', 'actor']);
    }

    public function roles(Effect $node): array
    {
        return self::fewer($node) ? ['actor'] : NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        if (self::fewer($node)) { // E8/2.23.1: the Unit chosen steals fewer for a while, read by `StealsFewer`
            $units = (new Designated($context))->cards($context, $node, $at, 'actor');

            return PowerGift::fewer($context, $node, $at, $units);
        }
        $controller = $context->effect()->controller;
        $actor = $this->actor($context, $node, $at);
        $actions = [];
        $chosen = $context->bound($at . '.target')->dice ?? [];
        $fewer = null === $actor ? 0 : StealsFewer::of($context->cards, $context->state, $actor); // FAQ A254
        foreach (\array_slice($chosen, 0, max(0, \count($chosen) - $fewer)) as $identity) {
            $located = GigValues::located($context->state, $identity);
            if (null !== $located && $located[0] === 1 - $controller) {
                $actions[] = Action::steal(1 - $controller, $identity, $actor);
            }
        }
        $replacing = Replaced::of($context, $actions);
        if ($replacing->opened instanceof Resolved) {
            return $replacing->opened; // E8/2.21, 11.5.1.5: a protection first, this instruction done again after it
        }
        $state = $replacing->state;
        $moved = [];
        foreach ($replacing->happen as $action) {
            $located = null === $action->die ? null : GigValues::located($state, $action->die);
            if (null !== $located) {
                $moved[] = $located[1];
            }
        }
        foreach ($moved as $die) {
            $state = GigMoves::moved($state, 1 - $controller, $controller, $die);
        }
        if ([] === $moved) {
            return new Resolved($state, null, $replacing->revealed());
        }

        $heard = $this->heard($context, $node, $at, $state, $moved);
        $skipped = null === $heard ? $this->skipped($context, $node, $at, \count($moved)) : $heard->skipped;

        return new Resolved(
            $heard->state ?? $state,
            new Binding($at, dice: array_map(GigMoves::identity(...), $moved)),
            ['gigs' => array_map(
                static fn (GigDie $die): array => GigMoves::seen($die, 1 - $controller, $controller, $die->value),
                $moved,
            ), ...(null === $heard ? [] : ['pending' => $heard->count]), ...$replacing->revealed()],
            $skipped,
        );
    }

    /**
     * E8/2.18, 11.5.1.7: the steal heard once the Gigs moved — its actor the piece the instruction names, else the
     * piece whose line it is (a Gear's: its holder — FAQ A100, Gorilla Arms' Unit triggers its own steal effects),
     * else the player.
     *
     * @param list<GigDie> $moved
     */
    private function heard(Resolving $context, Effect $node, string $at, GameState $state, array $moved): ?Reached
    {
        $triggering = $context->triggering;
        if (null === $triggering) {
            return null;
        }
        $controller = $context->effect()->controller;
        $actor = $this->actor($context, $node, $at);
        $dice = array_map(
            static fn (GigDie $die): array => [
                'die' => GigMoves::identity($die),
                'value' => $die->value,
                'seat' => 1 - $controller,
            ],
            $moved,
        );
        $seen = null === $actor ? null : $triggering->seen($state, $actor);

        return $triggering->heard($state, new Occurrence('steal', $seen->seat ?? $controller, $seen, null, $dice));
    }

    /** « steals 1 fewer Gig this turn » (`amount.fewer`, E8/2.23.1): no steal, a modification of the actor's. */
    private static function fewer(Effect $node): bool
    {
        return true === ($node->fields['amount']['fewer'] ?? null);
    }

    /** E8/2.23.1: a Unit chosen, a number, a duration the engine ends — Take Control's form. */
    private function fewerUnread(Effect $node): ?string
    {
        $actor = Designated::role($node, 'actor');
        $read = ['gig'] === (Designated::role($node, 'target')['types'] ?? null)
            && \is_int($node->fields['amount']['value'] ?? null) && null !== PowerGift::duration($node)
            && ['unit'] === ($actor['types'] ?? null) && null !== TargetSpan::of($actor);

        return $read ? NodeForm::unread($node, ['target', 'actor', 'amount', 'duration']) : 'steal: « fewer »';
    }

    private function actor(Resolving $context, Effect $node, string $at): ?string
    {
        if (null !== Designated::role($node, 'actor')) {
            return (new Designated($context))->cards($context, $node, $at, 'actor')[0] ?? null;
        }
        $source = $context->effect()->source;
        $zone = $context->state->seat($source->seat ?? 0)->zoneOf($source->id);
        if (null === $source->seat || (ZoneKind::Field !== $zone && ZoneKind::Legends !== $zone)) {
            return null;
        }
        $printed = $context->cards->characteristics($source->card)->type;
        $holder = Designated::holder($context);

        return CardType::Gear === $printed ? $holder : (CardType::Program === $printed ? null : $source->id);
    }

    /** @return list<SkippedEffect> 11.5.1.7: the actor's steal triggers, not executed (the fiche 2.18) */
    private function skipped(Resolving $context, Effect $node, string $at, int $gigs): array
    {
        $actors = null === Designated::role($node, 'actor')
            ? []
            : (new Designated($context))->cards($context, $node, $at, 'actor');
        $actor = $actors[0] ?? null;
        $seat = null === $actor ? null : $context->state->controllerOf($actor);
        if (null === $actor || null === $seat) {
            return [];
        }
        $zone = $context->state->seat($seat)->zoneOf($actor);
        if (null === $zone) {
            return [];
        }
        $reading = new AttackReading($context->cards);
        $holder = $context->state->seat($seat);
        $skipped = $reading->skipped($holder, $zone, $actor, Trigger::Steals, SkippedGenre::Steal);
        $perGig = $reading->skipped($holder, $zone, $actor, Trigger::StealsAGig, SkippedGenre::Steal);
        for ($gig = 0; $gig < $gigs; ++$gig) {
            array_push($skipped, ...$perGig);
        }

        return $skipped;
    }
}
