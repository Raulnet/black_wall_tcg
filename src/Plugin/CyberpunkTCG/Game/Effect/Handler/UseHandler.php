<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetSpan;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;

/**
 * <a id="use"></a>
 * The verb `use` — cyberpunk E8/2.23.3: « A friendly Legend may use {Go Solo} for -2 €$ this turn, to a minimum of
 * 1 €$ » (Nocturne Op55 N1). The Legend is chosen when the effect resolves, as « A Unit » of the option beside it
 * (`choose_targets`, the reading of FAQ A42 and A237 for « a friendly Unit »), and an effect with a duration names it
 * (`effects.lasting`, its `amount` `null`, its node at `at`): the €$ its {Go Solo} costs this turn change by
 * `costChange`, never under `minimum` (11.1.2.1, 11.29.1), read by
 * [`Persistents::useCost()`](../Persistent/Persistents.php) — only the €$ to pay change, never its cost (FAQ A196).
 * Its « may » is asked as any (2.1.1): declined, nothing is written.
 *
 * What it does not read: another keyword than {Go Solo}, another duration than « this turn », an actor that is not
 * one friendly Legend chosen.
 */
final readonly class UseHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'use';
    }

    public function unread(Effect $node): ?string
    {
        $fields = $node->fields;
        $actor = $fields['actor'] ?? null;
        $read = 'go_solo' === ($fields['keyword'] ?? null) && 'this_turn' === ($fields['duration'] ?? null)
            && \is_int($fields['costChange']['value'] ?? null) && \is_int($fields['minimum'] ?? 1)
            && \is_array($actor) && 'a' === ($actor['quantifier'] ?? null) && ['legend'] === ($actor['types'] ?? null)
            && 'friendly' === ($actor['allegiance'] ?? null)
            && [] === array_diff(array_keys($actor), ['quantifier', 'allegiance', 'types', 'text']);

        return $read ? NodeForm::unread($node, ['actor', 'keyword', 'costChange', 'minimum', 'duration'])
            : sprintf('use: « %s »', $node->text);
    }

    public function roles(Effect $node): array
    {
        return null === TargetSpan::of(Designated::role($node, 'actor')) ? [] : ['actor'];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $cards = (new Designated($context))->cards($context, $node, $at, 'actor');
        if ([] === $cards) {
            return new Resolved($context->state, null); // 10.6.1: no friendly Legend
        }
        $effect = $context->effect();
        $lasting = new LastingEffect(
            $effect->source,
            $effect->controller,
            $effect->line,
            $at,
            $cards,
            null,
            EffectDuration::ThisTurn,
            null,
            $context->state->turn,
        );
        $effects = $context->state->effects;

        return new Resolved(
            $context->state->withEffects($effects->withLasting([...$effects->lasting, $lasting])),
            new Binding($at, $cards),
            ['used' => ['cards' => $cards, 'keyword' => $node->fields['keyword'] ?? null]],
        );
    }
}
