<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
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
 * Each is a gap — `moteur` for the first three (fiche 3.6 writes `negate` and `cannot`, 3.3 and 3.6 the
 * replacements), `ast` for the last — and the effect is skipped. A permanent effect of another kind (`gains`,
 * `give_modifier`) does not touch the three verbs written here.
 */
#[Draft]
final readonly class Interference
{
    public function __construct(private CompiledTexts $texts)
    {
    }

    /**
     * @param list<string> $verbs the verbs the effect about to resolve performs
     * @param int          $seat  the seat whose effect it is
     */
    public function gap(GameState $state, array $verbs, int $seat): ?Gap
    {
        foreach ($state->seats as $side) {
            $concerned = [
                'your' => $side->seat === $seat,
                'opponents' => $side->seat !== $seat,
            ];
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $card) {
                    foreach ($this->texts->effects($card->cardNumber) as $effect) {
                        $gap = $this->of($effect, $verbs, $concerned);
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
     */
    private function of(CompiledEffect $effect, array $verbs, array $concerned): ?Gap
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
            $gap = $this->permanent($instruction, $verbs, $where, $concerned);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * @param list<string>        $verbs
     * @param array<string, bool> $concerned
     */
    private function permanent(Node $instruction, array $verbs, string $where, array $concerned): ?Gap
    {
        $verb = $instruction->string('verb');
        $predicate = $instruction->string('predicate');
        $owner = $instruction->node('target')?->string('owner');
        if (('negate' === $verb || 'negate' === $predicate) && ($concerned[(string) $owner] ?? true)) {
            return Gap::engine('invalidation (`negate`) en jeu', $where);
        }
        if ('cannot' === $predicate && (null === $verb || in_array($verb, $verbs, true))) {
            return Gap::engine(sprintf('interdiction `cannot %s` en jeu', $verb ?? '(sans verbe)'), $where);
        }

        return null;
    }

    /** @param list<string> $verbs */
    private function replacement(?Node $replaces, array $verbs, string $where): ?Gap
    {
        $verb = $replaces?->string('verb');
        if (null === $replaces || null === $verb || null !== $replaces->firstUnread()) {
            return Gap::ast('remplacement en jeu non lu', $where);
        }

        return in_array($verb, $verbs, true)
            ? Gap::engine(sprintf('remplacement `would %s` en jeu', $verb), $where)
            : null;
    }
}
