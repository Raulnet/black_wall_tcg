<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Battle\DamageReplacements;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * What ANOTHER effect in play could do to the one about to resolve, and that this engine does not evaluate — read on
 * the field of both seats (the Leader, Character and Stage areas) before an effect is executed.
 *
 * <a id="ce-qui-pourrait-l-alterer"></a>
 * An effect executed must be executed JUSTLY, and its own text is not all that decides it:
 * - **an invalidation** (`negate`, 8.2.1.1: « l'effet invalide n'est pas appliqué ») in a permanent effect in play —
 *   the Leader that negates its own `[On Play]`: executing them would be wrong. Only its owner is read: « your
 *   effects » concern the seat of the card in play, « your opponent's » the other one, anything else both;
 * - **a prohibition** (`cannot`, 8.1.3.3) of one of the verbs the effect performs, or of an unnamed verb;
 * - **a replacement** (8.1.3.4) of an event the effect would cause, or whose event the artefact did not read;
 * - **a permanent effect the artefact did not read**: it could say any of the three.
 * Each is a gap — `moteur` for the first three, `ast` for the last — and the effect is skipped. A permanent effect of
 * another kind (`gains`, `give_modifier`) does not touch the three verbs written here.
 *
 * <a id="un-ko-n-est-plus-saute"></a>
 * **A K.O. is no longer skipped for what protects it** (fiche 3.6.5): a prohibition or a replacement of `ko` or of
 * `leave` (a K.O. leaves the field, 4.11.2) that `KoGuards` reads is evaluated at the K.O. itself, on its target and
 * its cause (`KnockOut`) — the effect executes, and the K.O. it forbids or replaces is not done (1.3.2, 1.3.3). Only a
 * protection `KoGuards` cannot read or apply, and which may concern a K.O. by this effect's seat, still skips it.
 */
#[Draft]
final readonly class Interference
{
    /** The verbs `KoGuards` reads on a K.O. (4.11.2): never a gap here. */
    private const array PROTECTIONS = ['ko', 'leave'];

    public function __construct(private CompiledTexts $texts, private KoGuards $guards)
    {
    }

    /**
     * Only what the AST did not read in play — an effect whose category is not read, a permanent effect or a
     * replacement not read: what the windows of a K.O. meet (`KnockOut`), whatever the verbs.
     */
    public function unread(GameState $state): ?Gap
    {
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $card) {
                    foreach ($this->texts->effects($card->cardNumber) as $effect) {
                        $gap = $this->of($effect, [], ['your' => false, 'opponents' => false], []);
                        if (EffectOutcome::CAUSE_AST === $gap?->cause) {
                            return $gap;
                        }
                    }
                }
            }
        }

        return null;
    }

    /**
     * 8.2.1.1 — the invalidation that concerns an effect of `$seat` opening on `$windows`, as the effect that
     * invalidates it, or null: a permanent effect in play (« Your [On Play] effects are negated », read on the card
     * that prints it: its effect read, its conditions holding), or an effect in progress `negate` a resolved effect
     * produced (« Your opponent's [On Play] effects are negated until … »). Only the form `Negations` reads: any other
     * stays a gap of `gap()`. The effect it concerns is not activated, by the rule — never skipped.
     *
     * @param list<string> $windows
     */
    public function negated(GameState $state, int $seat, array $windows): ?QueuedEffect
    {
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $card) {
                    foreach ($this->texts->effects($card->cardNumber) as $effect) {
                        $read = CompiledEffect::TEXT === $effect->section && null === $effect->node->firstUnread()
                            && 'permanent' === $effect->node->string('category')
                            && null === $effect->node->node('condition')
                            && null === Restrictions::failed($state, $side->seat, $card->id, $effect->node);
                        foreach ($read ? $effect->instructions() : [] as $instruction) {
                            if (Negations::reads($instruction) && $seat === Negations::player($instruction, $side->seat)
                                && in_array(Negations::window($instruction), $windows, true)) {
                                $number = $card->cardNumber;

                                return new QueuedEffect($side->seat, $card->id, $number, $effect->id(), 'permanent');
                            }
                        }
                    }
                }
            }
        }

        return self::produced($state, $seat, $windows);
    }

    /**
     * @param list<string>      $verbs   the verbs the effect about to resolve performs
     * @param int               $seat    the seat whose effect it is
     * @param list<string>|null $windows its windows (`on_play`…) when known: an invalidation of the effects of one
     *                                   window concerns only those (8.2.1.1)
     */
    public function gap(GameState $state, array $verbs, int $seat, ?array $windows = null): ?Gap
    {
        $ko = in_array('ko', $verbs, true);
        $koCost = in_array(EffectCheck::KO_COST, $verbs, true); // Cost/FieldCosts#mettre-ko: any protection
        if ($ko || $koCost) {
            $protected = ($ko ? $this->guards->mayAlter($state, $seat) : null)
                ?? ($koCost ? $this->guards->mayAlter($state, $seat, true) : null);
            if (null !== $protected) {
                return $protected;
            }
        }
        if (in_array(EffectCheck::LEAVE, $verbs, true)) { // a card returned leaves the field (`FieldVerbs#renvoyer`)
            $protected = $this->guards->mayAlterLeaving($state, $seat);
            if (null !== $protected) {
                return $protected;
            }
        }
        foreach ($state->seats as $side) {
            $concerned = [
                'your' => $side->seat === $seat,
                'opponents' => $side->seat !== $seat,
            ];
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $card) {
                    foreach ($this->texts->effects($card->cardNumber) as $effect) {
                        $gap = $this->of($effect, $verbs, $concerned, $windows);
                        if (null !== $gap) {
                            return $gap;
                        }
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param list<string>         $verbs
     * @param array<string, bool>  $concerned whether an owner `your` / `opponents` of the effect in play names the
     *                                        seat of the effect about to resolve
     * @param list<string>|null    $windows
     */
    private function of(CompiledEffect $effect, array $verbs, array $concerned, ?array $windows): ?Gap
    {
        $category = $effect->node->string('category');
        $where = sprintf('%s %s', $effect->number, $effect->id());
        $continuous = in_array($category, ['permanent', 'replacement', null], true);
        if (CompiledEffect::TEXT !== $effect->section || !$continuous) {
            return null;
        }
        if (null === $category) {
            return Gap::ast('effet en jeu dont la catégorie n\'est pas lue', $where);
        }
        if (null !== $effect->node->firstUnread() && 'permanent' === $category) {
            return Gap::ast('effet permanent en jeu non lu', $where);
        }
        if ('replacement' === $category) {
            return $this->replacement($effect->node->node('replaces'), $verbs, $where);
        }
        foreach ($effect->instructions() as $instruction) {
            $gap = $this->permanent($instruction, $verbs, $where, $concerned, $windows);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * @param list<string>        $verbs
     * @param array<string, bool> $concerned
     * @param list<string>|null   $windows
     */
    private function permanent(Node $instruction, array $verbs, string $where, array $concerned, ?array $windows): ?Gap
    {
        $verb = $instruction->string('verb');
        $predicate = $instruction->string('predicate');
        $owner = $instruction->node('target')?->string('owner');
        $negates = ('negate' === $verb || 'negate' === $predicate) && self::window($instruction, $windows);
        if ($negates && !Negations::reads($instruction) && ($concerned[(string) $owner] ?? true)) {
            return Gap::engine('invalidation (`negate`) en jeu', $where);
        }
        if ('cannot' === $predicate && !in_array($verb, self::PROTECTIONS, true)
            && (null === $verb || in_array($verb, $verbs, true))) {
            return Gap::engine(sprintf('interdiction `cannot %s` en jeu', $verb ?? '(sans verbe)'), $where);
        }

        return null;
    }

    /**
     * Whether an invalidation may concern an effect of these windows: one whose target is the effects of ONE window
     * (« Your [On Play] effects are negated »: `effect` filtered `has_keyword` `on_play`) concerns only an effect that
     * opens on it; any other target, or windows unknown, may concern any effect.
     *
     * @param list<string>|null $windows
     */
    private static function window(Node $instruction, ?array $windows): bool
    {
        $target = $instruction->node('target');
        $filters = $target?->nodes('filters') ?? [];
        if (null === $windows || ['effect'] !== $target?->strings('categories') || 1 !== count($filters)
            || 'has_keyword' !== $filters[0]->string('filter') || true === ($filters[0]->data['negated'] ?? false)) {
            return true;
        }
        $keyword = $filters[0]->node('value')?->string('keyword');

        return null === $keyword || in_array($keyword, $windows, true);
    }

    /**
     * The effect in progress `negate` that concerns `$seat`'s effects of these windows, as the effect that produced it.
     *
     * @param list<string> $windows
     */
    private static function produced(GameState $state, int $seat, array $windows): ?QueuedEffect
    {
        foreach ($state->effects->effects as $active) {
            $modification = $active->modification;
            if (ModifiedValue::Negate === $modification->modifies && $seat === $active->player
                && in_array($modification->keyword, $windows, true)) {
                $number = ($state->seat($active->seat)->cardsById()[$modification->sourceCard] ?? null)?->cardNumber;
                $effect = explode('.', $modification->sourceEffect)[0];

                return new QueuedEffect($active->seat, $modification->sourceCard, $number ?? '?', $effect, 'negate');
            }
        }

        return null;
    }

    /** @param list<string> $verbs */
    private function replacement(?Node $replaces, array $verbs, string $where): ?Gap
    {
        $verb = $replaces?->string('verb');
        if (DamageReplacements::PREDICATE === $replaces?->string('replacedPredicate') && null === $verb
            && null === $replaces->firstUnread()) { // read where a damage is dealt (`Battle/DamageReplacements`)
            return in_array(DamageReplacements::DEAL, $verbs, true)
                ? Gap::engine('remplacement d\'un dégât en jeu, et un effet qui inflige un dégât', $where)
                : null;
        }
        if (null === $replaces || null === $verb || null !== $replaces->firstUnread()) {
            return Gap::ast('remplacement en jeu non lu', $where);
        }

        return in_array($verb, $verbs, true) && !in_array($verb, self::PROTECTIONS, true)
            ? Gap::engine(sprintf('remplacement `would %s` en jeu', $verb), $where)
            : null;
    }
}
