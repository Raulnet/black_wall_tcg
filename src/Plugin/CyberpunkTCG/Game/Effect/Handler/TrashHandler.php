<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="trash"></a>
 * The verb `trash` — cyberpunk E8/2.14, 11.10.2, in its two printed forms:
 *
 * - **« Trash X »** (`amount`, no target): the controller reveals the top card of their deck and moves it to their
 *   trash, X individual times (11.10.2.1, 11.10.2.1.1), « up to X » the number chosen (11.10.2.1.2). A deck that runs
 *   out stops the instruction: as much as possible (10.2.1) — trashing is not drawing, no game is lost (1.14 reads a
 *   draw). The cards are public once trashed (5.9.2), so « Add a Unit from among them » chooses in sight of both;
 * - **« trash 1 », « trash it »** (`target`): the cards a search met (ADR 0537, the controller choosing N of them,
 *   the others staying where they lie, 11.17.2), or the pieces of an antecedent (« You may trash it »), to their
 *   owner's trash.
 *
 * Its binding lists the cards trashed, in order; none, none (10.6.1).
 */
final readonly class TrashHandler implements VerbHandler
{
    private const array KEYS = ['target', 'source', 'amount'];

    public function verb(): string
    {
        return 'trash';
    }

    public function unread(Effect $node): ?string
    {
        $amount = $node->fields['amount'] ?? null;
        if (null !== $amount && (!\is_array($amount) || !\is_int($amount['value'] ?? null)
            || [] !== array_diff(array_keys($amount), ['value', 'upTo']) || isset($node->fields['target']))) {
            return 'trash: its amount';
        }
        if (null === $amount && !isset($node->fields['target'])) {
            return 'trash: neither an amount nor a target';
        }

        return NodeForm::unread($node, self::KEYS);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $cards = isset($node->fields['amount'])
            ? self::top($context, $node, $at)
            : (new Designated($context))->cards($context, $node, $at);
        [$state, $moved] = Moves::move($context->state, $cards, 'trash', null, $context->cards);

        return new Resolved($state, [] === $cards ? null : new Binding($at, $cards), ['moved' => $moved]);
    }

    /** @return list<string> the top cards of the controller's deck, one per time, as many as there are */
    private static function top(Resolving $context, Effect $node, string $at): array
    {
        $times = $context->bound($at . '.amount')->amount ?? (int) ($node->fields['amount']['value'] ?? 0);
        $deck = $context->state->seat($context->effect()->controller)->cards(ZoneKind::Deck);

        return array_map(static fn ($card): string => $card->id, array_slice($deck, 0, max(0, $times)));
    }
}
