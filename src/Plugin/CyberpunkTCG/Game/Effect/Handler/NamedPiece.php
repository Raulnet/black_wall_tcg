<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;

/**
 * <a id="la-piece-nommee"></a>
 * The piece a condition names — cyberpunk E8/2.23.3, the subject of « that Legend has {Go Solo} », « this Unit is
 * named "V" », « it becomes a min Gig »: « this » (the source, a Gear's « this Unit » its holder — or the holder it
 * had when the trigger that brings the effect was created, 10.10.1), or a pronoun (`it`, `that`) whose antecedent is
 * an earlier instruction of the line, what that instruction chose or acted on. `null` for another subject.
 */
final class NamedPiece
{
    /** @param array<mixed> $subject */
    public static function reads(array $subject): bool
    {
        $ref = $subject['ref'] ?? null;
        if ('this' === $ref) {
            return true;
        }
        $at = $subject['antecedent']['at'] ?? null;

        return \in_array($ref, ['it', 'that'], true) && \is_string($at) && str_starts_with($at, 'effects.');
    }

    /**
     * @param array<mixed> $subject
     *
     * @return list<string>
     */
    public static function ids(Resolving $context, array $subject): array
    {
        if ('this' === ($subject['ref'] ?? null)) {
            if ('equipped_card' !== ($subject['designates'] ?? null)) {
                return [$context->effect()->source->id];
            }
            $holder = Designated::holder($context) ?? self::held($context);

            return null === $holder ? [] : [$holder];
        }
        $fields = [];
        foreach ($subject as $key => $value) {
            $fields[(string) $key] = $value;
        }
        $node = new Effect(EffectKind::Instruction, '', fields: ['target' => $fields]);

        return Designated::referredBy($context, $node, $fields);
    }

    /**
     * 10.10.1: the holder a Gear had when the trigger that brings this effect was created, bound at `{node}.holder`
     * (`Effect\EffectNodes`) — `null` for an effect no created trigger brings.
     */
    public static function held(Resolving $context): ?string
    {
        $node = $context->effect()->node;

        return null === $node ? null : ($context->bound($node . '.holder')->cards[0] ?? null);
    }

    /** The card `$id` wherever it lies now — a piece defeated is read in the trash (10.10.1); `null` nowhere. */
    public static function card(Resolving $context, string $id): ?CardInstance
    {
        foreach ($context->state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if ($card->id === $id) {
                    return $card;
                }
            }
        }

        return null;
    }
}
