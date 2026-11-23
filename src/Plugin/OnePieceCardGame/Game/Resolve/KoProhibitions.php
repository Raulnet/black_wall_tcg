<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;

/**
 * 1.3.3, 10.2.1.3 — « … cannot be K.O.'d [in battle | by your opponent's effects] until … », produced by an effect
 * that RESOLVES (`Prohibitions::produced()`): an effect in progress `cannot`, named `ko` and its cause, on the cards
 * its `target` designates when it resolves (8.4.4, `FieldTargets`: « all of your Characters with … », « that
 * Character », « this Character »). The FAQ says the cards are those designated then: a Character played afterwards
 * may be K.O.'d (`qa_op04`, `qa_op08`), a filter judged then stays so (`qa_op10`: a base power that changes after the
 * resolution does not end it).
 *
 * <a id="la-cause"></a>
 * **The cause** (10.2.1.3: a K.O. is by an effect or by a battle) — none: both; `battle` (« in battle »): a battle lost
 * only; `card_effect`, of `opponents` / `your` / either seat of the effect's player: an effect of that seat only. A
 * card RETURNED to the hand or the deck is not K.O.'d: no such prohibition concerns it (`KnockOut::leaving()`).
 * `KnockOut::attempt()` reads it before any protection in play: the K.O. does not happen, nothing opens.
 */
#[Draft]
final class KoProhibitions
{
    public const string VERB = 'ko';

    private const array READ = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'target', 'verb',
        'predicate', 'duration', 'cause'];
    /** The name of the effect in progress, by cause. */
    private const array NAMES = [
        'any' => 'ko', 'battle' => 'ko_in_battle', 'opponents' => 'ko_by_opponents', 'your' => 'ko_by_your',
        'effect' => 'ko_by_effect',
    ];

    public static function handles(Node $instruction): bool
    {
        return 'cannot' === $instruction->string('predicate') && self::VERB === $instruction->string('verb')
            && null === $instruction->node('actor');
    }

    /** What keeps this class from producing it, or null. */
    public static function gap(Node $instruction): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), self::READ));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `cannot ko`', implode('`, `', $extra));
        }
        $target = $instruction->node('target');
        $form = null === $target ? '`cannot ko` sans cible' : FieldTargets::gap($target, self::VERB);
        if (null !== $form) {
            return $form;
        }
        if (null === self::name($instruction)) {
            return 'cause d\'un `cannot ko` dont la forme n\'est pas lue';
        }
        $duration = $instruction->string('duration');

        return null === $duration || null === EffectDuration::tryFrom($duration)
            ? sprintf('durée `%s` sur `cannot ko`', $duration ?? 'absente')
            : null;
    }

    /** [La cause](#la-cause) — the name of the effect in progress, or null for a cause not read. */
    public static function name(Node $instruction): ?string
    {
        $cause = $instruction->node('cause');
        if (null === $cause) {
            return self::NAMES['any'];
        }
        $plain = [] === array_diff($cause->filled(), ['cause', 'owner', 'source']);

        return match (true) {
            !$plain => null,
            'battle' === $cause->string('cause') && null === $cause->string('owner') => self::NAMES['battle'],
            'card_effect' === $cause->string('cause') => self::NAMES[$cause->string('owner') ?? 'effect'] ?? null,
            default => null,
        };
    }

    /**
     * [La cause](#la-cause) — whether an effect in progress forbids K.O.'ing `$cardId` by a battle (`$byEffectOf`
     * null) or by an effect of that seat.
     */
    public static function forbids(GameState $state, string $cardId, ?int $byEffectOf): bool
    {
        foreach ($state->effects->effects as $effect) {
            $modification = $effect->modification;
            if (ModifiedValue::Cannot !== $modification->modifies || !in_array($cardId, $effect->cards, true)) {
                continue;
            }
            $forbidden = match ($modification->keyword) {
                self::NAMES['any'] => true,
                self::NAMES['battle'] => null === $byEffectOf,
                self::NAMES['effect'] => null !== $byEffectOf,
                self::NAMES['opponents'] => null !== $byEffectOf && $byEffectOf !== $effect->seat,
                self::NAMES['your'] => $byEffectOf === $effect->seat,
                default => false,
            };
            if ($forbidden) {
                return true;
            }
        }

        return false;
    }
}
