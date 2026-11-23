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
use App\Plugin\OnePieceCardGame\Game\Effect\PermanentReading;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\Conditions;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\EndOfBattleEvents;
use App\Plugin\OnePieceCardGame\Game\Resolve\Gap;
use App\Plugin\OnePieceCardGame\Game\Resolve\KnockOut;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\Resolve\Negations;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\Turn\EndOfYourTurn;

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
 *   (`Battle/BattleEffects::whenAttacking()`), `on_block` (`whenBlocking()`), `end_of_your_turn`
 *   (`Turn/EndOfYourTurn`), `on_ko` of a Character (`Resolve/KnockOut`), and a `when` window on
 *   the field whose event `Resolve/WindowEvents` reads (a K.O., this card's attack); the `trigger` section always
 *   opens (`Battle/TriggerApplier`). Any other window is never opened: a `moteur` gap;
 * A replacement is executable when `Resolve/KoGuards` reads it and `Resolve/KoReplacements` applies its action (a
 * replacement of a K.O., 8.1.3.4); a permanent prohibition of a K.O. when `KoGuards` reads it (1.3.3); a permanent
 * invalidation of a window's effects when `Resolve/Negations` reads it (8.2.1.1).
 *
 * <a id="hors-du-registre"></a>
 * **Out of this reading**, because a game decides them: `Resolve/Interference` (what ANOTHER card in play does to the
 * effect), the conditions and the cost that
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
        BattleEffects::ON_BLOCK => [Category::Leader, Category::Character],
        EndOfYourTurn::WINDOW => [Category::Leader, Category::Character, Category::Stage],
        KnockOut::ON_KO => [Category::Character],
        WindowEvents::WHEN => [Category::Leader, Category::Character, Category::Stage],
        EndOfBattleEvents::WINDOW => [Category::Leader, Category::Character],
    ];

    private const string UNREAD = 'texte non lu par l\'AST';

    /** `$conditions`: the protections a condition gates are read with it (`KoGuards#lu-en-plus`); none without it. */
    public function __construct(private EffectCheck $check, private ?Conditions $conditions = null)
    {
    }

    public function gap(CompiledEffect $effect, Category $category): ?Gap
    {
        return match ($effect->node->string('category')) {
            'permanent' => $this->permanentGap($effect),
            'replacement' => $this->replacementGap($effect),
            default => $this->openedGap($effect, $category),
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

    private function openedGap(CompiledEffect $effect, Category $category): ?Gap
    {
        $gap = $this->check->gap($effect);
        if (EffectOutcome::CAUSE_AST === $gap?->cause) {
            return $gap;
        }

        return self::windowGap($effect, $category) ?? $gap;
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
        $event ??= in_array(EndOfBattleEvents::WINDOW, $windows, true) ? EndOfBattleEvents::effectGap($effect) : null;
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

    private function protectionGap(CompiledEffect $effect): ?Gap
    {
        return KoGuards::read($effect, $this->conditions, null !== $this->conditions);
    }

    private function permanentGap(CompiledEffect $effect): ?Gap
    {
        $unread = $effect->node->firstUnread();
        if (null !== $unread) {
            return Gap::ast(self::UNREAD, $unread);
        }
        $carried = CurrentKeywords::carried($effect);
        if (null !== $carried) {
            return self::carriedGap($effect, $carried);
        }

        $protection = KoGuards::isProtection($effect) ? $this->protectionGap($effect) : false;
        if (false !== $protection) {
            return $protection;
        }
        $instructions = $effect->instructions();
        $negations = array_filter($instructions, Negations::reads(...));
        if ([] !== $instructions && count($negations) === count($instructions)
            && null === $effect->node->node('condition')) {
            return null; // 8.2.1.1, read by `Resolve/Interference::negated()`
        }

        if (null !== PermanentReading::of($effect) || null !== PermanentReading::counters($effect)
            || null !== CardFilters::alias($effect)) { // CardFilters#le-nom-du-texte
            return null;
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
            if ('cannot' === $word && !$inHand) { // the prohibition at the grain of what it forbids, and to whom
                $what = $instruction->string('verb') ?? sprintf('be %s', $instruction->string('state') ?? '?');
                $who = $instruction->node('actor') ?? $instruction->node('target');

                return sprintf('`cannot %s` de `%s`', $what, implode(',', $who?->strings('categories') ?? []));
            }
            if (null !== $word && 'gains' !== $word) {
                return sprintf($inHand ? '`%s` sur des cartes de la main, valide hors du terrain' : '`%s`', $word);
            }
        }

        return [] === $effect->instructions() ? 'sans instruction' : '`gains` sous une forme non lue';
    }

    private function replacementGap(CompiledEffect $effect): ?Gap
    {
        $unread = $effect->node->firstUnread();
        if (null !== $unread) {
            return Gap::ast(self::UNREAD, $unread);
        }

        if (DamageReplacements::handles($effect)) {
            return DamageReplacements::read($effect);
        }
        if (KoGuards::isProtection($effect)) {
            return $this->protectionGap($effect);
        }

        return Gap::engine(self::replaced($effect->node->node('replaces')), $effect->id());
    }

    /**
     * What a replacement no reader reads replaces, at the grain of its form: a verb, an alternative of events (its
     * branches' verbs), a state taken, or a rule (a condition, no verb).
     */
    private static function replaced(?Node $replaces): string
    {
        $verbs = [];
        foreach ((array) ($replaces?->data['choices'] ?? []) as $branch) {
            $node = new Node(['branch' => is_array($branch) ? $branch : []]);
            $verbs[] = ($node->nodes('branch')[0] ?? null)?->string('verb') ?? '?';
        }

        $state = $replaces?->string('state');

        return match (true) {
            [] !== $verbs => sprintf('remplacement `would %s` (alternative d\'événements)', implode(' | ', $verbs)),
            null !== $replaces?->string('verb') => sprintf('remplacement `would %s`', $replaces->string('verb')),
            null !== $state => sprintf('remplacement `would become %s`', $state),
            null !== $replaces?->node('condition') => 'remplacement d\'une règle (une condition, sans verbe)',
            default => 'remplacement `would ?`',
        };
    }
}
