<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\HeldCards;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="bottom-deck"></a>
 * The verb `bottom-deck` — cyberpunk E8/2.14, 11.15: the cards put at the bottom of their OWNER's deck (11.15.1.2),
 * face down (11.15.1.1), **in a random order** when two or more go at once (11.15.1, 11.15.1.3), drawn from the game's
 * chance — the order is never a choice: no card of the corpus prints « in any order » (11.15.2), so no request is
 * asked; one card alone draws nothing.
 *
 * **What**: « the rest » — the cards the line searched still in the deck (FAQ A250, A283) —, or a Unit of the field
 * chosen by the controller of the effect (« bottom-deck a rival unequipped Unit », FAQ A155), its Gears with it, in
 * the same random order (4.12, 4.12.3). Its binding lists the cards bottom-decked, Gears aside.
 *
 * « bottom-deck this Unit » of a Gear's line (`designates: equipped_card`) is the card it is equipped to, or the one it
 * was equipped to when its {Defeated} met (The Relic, [`Designated`](Designated.php#this)).
 *
 * <a id="apres-l-avoir-joue"></a>
 * **« Bottom-deck it after you play it »** (the link `after`, E8/2.23.5, 11.15.3 — Lizzy Wizzy, Alt Cunningham:
 * Soulkiller Architect): the Program the instruction before played goes under its owner's deck **instead of to the
 * trash** once its effects are resolved (FAQ A160: it never enters the trash). Its card is held by no area while
 * they resolve (4.14.2): the instruction writes an effect lasting this turn that names it (`effects.lasting`, its `at`
 * this instruction), which [`Held`](../Held.php#un-program-joue) reads when the Program's last effect finishes. A
 * Program none of whose lines resolved is already in the trash: it goes under the deck now. Not played, nothing
 * happens (10.6.1).
 */
final readonly class BottomDeckHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'bottom_deck';
    }

    public function unread(Effect $node): ?string
    {
        if (!\in_array($node->fields['order'] ?? 'random', ['random'], true)) {
            return 'bottom_deck: its order';
        }

        return NodeForm::unread($node, ['target', 'order']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    /** Whether `$node` is « Bottom-deck it after you play it »: the card the instruction before it played. */
    public static function afterPlay(Effect $node): bool
    {
        $antecedent = $node->fields['target']['antecedent'] ?? null;

        return 'bottom_deck' === $node->verb && 'after' === $node->link && null === $node->modality
            && 'it' === ($node->fields['target']['ref'] ?? null)
            && \is_array($antecedent) && ['play'] === ($antecedent['verbs'] ?? null)
            && 'target' === $antecedent['role'];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        if (self::afterPlay($node)) {
            return self::after($context, $node, $at);
        }
        $cards = (new Designated($context))->cards($context, $node, $at);
        [$state, $moved] = Moves::move($context->state, $cards, 'bottom', $context->chance, $context->cards);

        return new Resolved($state, [] === $cards ? null : new Binding($at, $cards), ['moved' => $moved]);
    }

    /** [After it is played](#apres-l-avoir-joue): a held Program named for later, one in the trash moved now. */
    private static function after(Resolving $context, Effect $node, string $at): Resolved
    {
        $play = (string) preg_replace('/\.target$/', '', (string) $node->fields['target']['antecedent']['at']);
        $held = HeldCards::of($context->state);
        $state = $context->state;
        $named = [];
        $moved = [];
        foreach ($context->bound($play)->cards ?? [] as $id) {
            if (isset($held[$id])) {
                $named[] = $id;
                continue;
            }
            $card = $state->seats[0]->zoneOf($id) ?? $state->seats[1]->zoneOf($id);
            if (ZoneKind::Trash === $card) {
                [$state, $one] = Moves::move($state, [$id], 'bottom', $context->chance, $context->cards);
                array_push($moved, ...$one);
            }
        }
        if ([] !== $named) {
            $effect = $context->effect();
            $lasting = new LastingEffect(
                $effect->source,
                $effect->controller,
                $effect->line,
                $at,
                $named,
                null,
                EffectDuration::ThisTurn,
                null,
                $state->turn,
            );
            $state = $state->withEffects($state->effects->withLasting([...$state->effects->lasting, $lasting]));
        }
        $done = [...$named, ...array_column($moved, 'card')];

        return new Resolved($state, [] === $done ? null : new Binding($at, $done), [
            'moved' => $moved,
            ...([] === $named ? [] : ['afterPlayed' => $named]),
        ]);
    }
}
