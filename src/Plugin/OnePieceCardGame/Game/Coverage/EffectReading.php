<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory as Category;
use App\Plugin\OnePieceCardGame\Game\Battle\BattleEffects;
use App\Plugin\OnePieceCardGame\Game\Battle\DamageReplacements;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\CurrentKeywords;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\Effect\FieldCounts;
use App\Plugin\OnePieceCardGame\Game\Effect\PermanentReading;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\Gap;
use App\Plugin\OnePieceCardGame\Game\Resolve\KnockOut;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\Resolve\Negations;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;

/**
 * What the engine would do with ONE effect of a card, WITHOUT playing a game (fiche 4.2): executed in full when its
 * window opens (null), or skipped with its cause and what is missing (a `Resolve/Gap`).
 *
 * <a id="les-memes-lecteurs"></a>
 * **The same readers as the executor, never a second logic**: `Resolve/EffectCheck` for an automatic or activated
 * effect, `Effect/PermanentReading` for a permanent, `Effect/CurrentKeywords::carried()` for a keyword carried alone.
 * What this class adds is only what a game decides by WHERE an effect opens, read from the places that open them:
 * - **the window** — `OPENED`, the windows the engine opens and the categories of card it opens them for: `on_play`
 *   (`Play/PlayEffects::played()`), an Event's `main` (`eventActivated()`) and `counter` (`Battle/CounterEvents`),
 *   `activate_main` (`Cost/ActivatedEffects`), `when_attacking` and `on_opponents_attack`
 *   (`Battle/BattleEffects::whenAttacking()`), `on_ko` of a Character (`Resolve/KnockOut`), and a `when` window on
 *   the field whose event `Resolve/WindowEvents` reads (a K.O., this card's attack); the `trigger` section always
 *   opens (`Battle/TriggerApplier`). Any other window is never opened: a `moteur` gap;
 * - **the order** — two effects of ONE card opening in the same window are skipped together (8.6.1.1, the `order`
 *   request is unwritten), as every place that opens them does.
 * A replacement is executable when `Resolve/KoGuards` reads it and `Resolve/KoReplacements` applies its action (a
 * replacement of a K.O., 8.1.3.4); a permanent prohibition of a K.O. when `KoGuards` reads it (1.3.3); a permanent
 * invalidation of a window's effects when `Resolve/Negations` reads it (8.2.1.1).
 *
 * <a id="hors-du-registre"></a>
 * **Out of this reading**, because a game decides them: `Resolve/Interference` (what ANOTHER card in play does to the
 * effect), two effects of DIFFERENT cards opening together (`on_opponents_attack`), the conditions and the cost that
 * the rules check when the effect opens (not a gap: the rule answers). The dynamic report (`SkipReport`) sees them.
 */
#[Draft]
final readonly class EffectReading
{
    /** @var array<string, list<Category>> the windows the engine opens, and the categories of card it opens them for */
    public const array OPENED = [
        PlayEffects::ON_PLAY => [Category::Character, Category::Stage],
        PlayEffects::MAIN => [Category::Event],
        CostReading::COUNTER => [Category::Event],
        CostReading::ACTIVATE_MAIN => [Category::Leader, Category::Character, Category::Stage],
        BattleEffects::WHEN_ATTACKING => [Category::Leader, Category::Character],
        BattleEffects::ON_OPPONENTS_ATTACK => [Category::Leader, Category::Character, Category::Stage],
        KnockOut::ON_KO => [Category::Character],
        WindowEvents::WHEN => [Category::Leader, Category::Character, Category::Stage],
    ];

    /** The windows where the effects of one card opening together are skipped for the `order` request (8.6.1.1). */
    private const array ORDERED = [PlayEffects::ON_PLAY, PlayEffects::MAIN, CostReading::COUNTER,
        BattleEffects::WHEN_ATTACKING, BattleEffects::ON_OPPONENTS_ATTACK, KnockOut::ON_KO];

    private const string UNREAD = 'texte non lu par l\'AST';

    public function __construct(private EffectCheck $check)
    {
    }

    /**
     * @param list<CompiledEffect> $effects every effect of the card, for the order of those opening together
     */
    public function gap(CompiledEffect $effect, Category $category, array $effects): ?Gap
    {
        return match ($effect->node->string('category')) {
            'permanent' => self::permanentGap($effect),
            'replacement' => self::replacementGap($effect),
            default => $this->openedGap($effect, $category, $effects),
        };
    }

    /**
     * The window label of each window node: its keyword, or the compiler's `window` when it names an event.
     *
     * @return list<string>
     */
    public static function windows(CompiledEffect $effect): array
    {
        if (CompiledEffect::TRIGGER === $effect->section) {
            return [CompiledEffect::TRIGGER];
        }

        return array_map(
            static fn (Node $window): string => $window->string('keyword') ?? ($window->string('window') ?? '?'),
            $effect->node->nodes('windows'),
        );
    }

    /** @param list<CompiledEffect> $effects */
    private function openedGap(CompiledEffect $effect, Category $category, array $effects): ?Gap
    {
        $gap = $this->check->gap($effect);
        if (EffectOutcome::CAUSE_AST === $gap?->cause) {
            return $gap;
        }

        return self::windowGap($effect, $category) ?? $gap ?? self::orderGap($effect, $effects);
    }

    private static function windowGap(CompiledEffect $effect, Category $category): ?Gap
    {
        $windows = self::windows($effect);
        if ([] === $windows) {
            return Gap::engine('effet sans fenêtre', $effect->id());
        }
        if (CompiledEffect::TRIGGER === $effect->section) {
            return null;
        }
        $event = in_array(WindowEvents::WHEN, $windows, true) ? WindowEvents::effectGap($effect) : null;
        if (null !== $event) {
            return $event;
        }
        foreach ($windows as $window) {
            if (!in_array($category, self::OPENED[$window] ?? [], true)) {
                $where = isset(self::OPENED[$window]) ? sprintf(' d\'une carte `%s`', $category->value) : '';

                $missing = sprintf('fenêtre `%s`%s que le moteur n\'ouvre pas', $window, $where);

                return Gap::engine($missing, $effect->id());
            }
        }

        return null;
    }

    /** @param list<CompiledEffect> $effects */
    private static function orderGap(CompiledEffect $effect, array $effects): ?Gap
    {
        foreach (self::windows($effect) as $window) {
            $ordered = CompiledEffect::TRIGGER === $window || in_array($window, self::ORDERED, true);
            $together = array_filter(
                $effects,
                static fn (CompiledEffect $other): bool => $other->section === $effect->section
                    && in_array($window, self::windows($other), true),
            );
            if ($ordered && count($together) > 1) {
                return Gap::engine(PlayEffects::ORDER, $effect->id());
            }
        }

        return null;
    }

    private static function permanentGap(CompiledEffect $effect): ?Gap
    {
        $unread = $effect->node->firstUnread();
        if (null !== $unread) {
            return Gap::ast(self::UNREAD, $unread);
        }
        $carried = CurrentKeywords::carried($effect);
        if (null !== $carried) {
            return self::carriedGap($effect, $carried);
        }

        $protection = KoGuards::isProtection($effect) ? KoGuards::read($effect) : false;
        if (false !== $protection) {
            return $protection;
        }
        $instructions = $effect->instructions();
        $negations = array_filter($instructions, Negations::reads(...));
        if ([] !== $instructions && count($negations) === count($instructions)
            && null === $effect->node->node('condition')) {
            return null; // 8.2.1.1, read by `Resolve/Interference::negated()`
        }

        if (null !== PermanentReading::of($effect) || null !== PermanentReading::counters($effect)) {
            return null;
        }
        foreach ($effect->instructions() as $instruction) {
            if (null !== $instruction->node('modifier')?->node('value')?->string('distinct')) {
                return Gap::engine(FieldCounts::DISTINCT, $instruction->id());
            }
        }

        return Gap::engine(sprintf('effet permanent non lu (%s)', self::form($effect)), $effect->id());
    }

    /** @param list<string> $carried */
    private static function carriedGap(CompiledEffect $effect, array $carried): ?Gap
    {
        if ([] === $carried) {
            return Gap::engine('effet permanent sans instruction ni mot-clef', $effect->id());
        }
        foreach ($carried as $keyword) {
            if (null === EffectKeyword::tryFrom($keyword)) {
                return Gap::engine(sprintf('mot-clef `%s`', $keyword), $effect->id());
            }
        }
        foreach ($effect->node->nodes('restrictions') as $restriction) {
            $keyword = (string) $restriction->string('keyword');
            if (!in_array($keyword, Restrictions::KEYWORDS, true)) {
                return Gap::engine(sprintf('restriction `%s` d\'un mot-clef porté', $keyword), $effect->id());
            }
        }

        return null;
    }

    /** What the permanent says, at the grain of its first instruction that is not the `gains` the reading knows. */
    private static function form(CompiledEffect $effect): string
    {
        foreach ($effect->instructions() as $instruction) {
            $word = $instruction->string('predicate') ?? $instruction->string('verb');
            $inHand = 'hand_zone' === $instruction->node('target')?->node('zone')?->string('zone');
            if (null !== $word && 'gains' !== $word) {
                return sprintf($inHand ? '`%s` sur des cartes de la main, valide hors du terrain' : '`%s`', $word);
            }
        }

        return [] === $effect->instructions() ? 'sans instruction' : '`gains` sous une forme non lue';
    }

    private static function replacementGap(CompiledEffect $effect): ?Gap
    {
        $unread = $effect->node->firstUnread();
        if (null !== $unread) {
            return Gap::ast(self::UNREAD, $unread);
        }

        if (DamageReplacements::handles($effect)) {
            return DamageReplacements::read($effect);
        }
        if (KoGuards::isProtection($effect)) {
            return KoGuards::read($effect);
        }

        return Gap::engine(
            sprintf('remplacement `would %s`', $effect->node->node('replaces')?->string('verb') ?? '?'),
            $effect->id(),
        );
    }
}
