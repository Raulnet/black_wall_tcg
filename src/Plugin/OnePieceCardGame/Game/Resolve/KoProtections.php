<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.4, 8.1.3.3, 10.2.1.3 — the effects IN PLAY that would replace or forbid a BATTLE K.O., and that this engine
 * does not read yet (fiche 3.6.5): a replacement « If this Character would be K.O.'d, … instead » (`replaces` the verb
 * `ko`, or `leave`, 4.11.2), a prohibition « cannot be K.O.'d » (`cannot` `ko` or `leave`) — whose cause is none or a
 * battle (« by your opponent's effects » never concerns a battle) and whose target may be the Character K.O.'d (`this`
 * card, or one of the side it names).
 *
 * <a id="non-lu-et-compte"></a>
 * **Read, not applied**: the battle still K.O.s (`Battle/DamageStep`: its outcome does not change here), but
 * each such effect is written as SKIPPED in the outcomes of the fact (cause `moteur`, `MISSING`), window `replacement`
 * or `permanent` — so that a game's trace, and the report of what it did not execute (fiche 4.2), count and name every
 * battle K.O. a card in play may have replaced or forbidden. Whether the replacement could be paid (« you may return 1
 * DON!! card from your field ») and whether its player would have applied it are not read: « may » is what is counted.
 */
#[Draft]
final readonly class KoProtections
{
    public const string MISSING = 'K.O. de combat qu\'une carte en jeu remplace ou interdit, non lu (8.1.3.4)';

    private const array VERBS = ['ko', 'leave'];

    public function __construct(private CompiledTexts $texts)
    {
    }

    /**
     * The effects in play that may replace or forbid the battle K.O. of `$seat`'s `$card`, each as a skip — read on the
     * state BEFORE the K.O., the Character still on the field.
     *
     * @return list<EffectOutcome>
     */
    public function inBattle(GameState $state, int $seat, CardInstance $card): array
    {
        $skipped = [];
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $holder) {
                    foreach ($this->texts->effects($holder->cardNumber) as $effect) {
                        $window = $this->protects($effect, $side->seat === $seat, $holder->id === $card->id);
                        if (null !== $window) {
                            $number = $holder->cardNumber;
                            $queued = new QueuedEffect($side->seat, $holder->id, $number, $effect->id(), $window);
                            $skipped[] = EffectOutcome::skipped($queued, EffectOutcome::CAUSE_ENGINE, self::MISSING);
                        }
                    }
                }
            }
        }

        return $skipped;
    }

    /**
     * `replacement` or `permanent` when `$effect` may replace or forbid the K.O., null otherwise — `$sameSide`: its
     * card is on the side of the Character K.O.'d; `$itself`: its card IS that Character.
     */
    private function protects(CompiledEffect $effect, bool $sameSide, bool $itself): ?string
    {
        if (CompiledEffect::TEXT !== $effect->section) {
            return null;
        }
        $category = $effect->node->string('category');
        if ('replacement' === $category) {
            $replaces = $effect->node->node('replaces');

            return null !== $replaces && self::concerns($replaces, $sameSide, $itself) ? 'replacement' : null;
        }
        if ('permanent' !== $category) {
            return null;
        }
        foreach ($effect->instructions() as $instruction) {
            if ('cannot' === $instruction->string('predicate') && self::concerns($instruction, $sameSide, $itself)) {
                return 'permanent';
            }
        }

        return null;
    }

    /** Its verb is `ko` or `leave`, its cause none or a battle, and its target may be the Character K.O.'d. */
    private static function concerns(Node $node, bool $sameSide, bool $itself): bool
    {
        $cause = $node->node('cause');
        if (!in_array($node->string('verb'), self::VERBS, true)
            || (null !== $cause && 'battle' !== $cause->string('cause'))) {
            return false;
        }
        $target = $node->node('target');

        return match ($target?->string('owner')) {
            'this' => $itself,
            'your' => $sameSide,
            'opponents' => !$sameSide,
            default => in_array('character', $target?->strings('categories') ?? ['character'], true),
        };
    }
}
