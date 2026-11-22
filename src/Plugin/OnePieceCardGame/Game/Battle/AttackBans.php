<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\Alternative;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 1.3.3, 7.1.1.2 — the prohibition of attacking RESTRICTED TO A TARGET (`Resolve/Prohibitions#une-cible`): « this
 * Leader cannot attack your opponent's Characters with a base cost of 7 or less during this turn ».
 *
 * <a id="lue-au-choix-de-la-cible"></a>
 * **Read when the target is chosen** (7.1.1.2, `AttackRights::targets()`): the effect in progress `cannot` on the
 * attacker, its verb `attack_target`, keeps the identity of the instruction that produced it
 * (`Modification::$sourceEffect`); its `target` is read again from the artefact of the card that printed it — the
 * side (`opponents` of the effect's seat, or both), the category (`leader`, `character`, both), the filters by the one
 * reading of `CardFilters`, the base cost read as the rules read it then (4.9.2). A card it designates is not a target
 * the attacker may choose; the attacker may still declare an attack while one target is left (1.3.2).
 */
#[Draft]
final readonly class AttackBans
{
    private const array ZONES = [
        'leader' => [ZoneKind::Leader],
        'character' => [ZoneKind::Character],
        'leader_or_character' => [ZoneKind::Leader, ZoneKind::Character],
        'leader,character' => [ZoneKind::Leader, ZoneKind::Character],
    ];

    public function __construct(private CompiledTexts $texts, private CardFilters $filters)
    {
    }

    /** Whether an effect in progress forbids `$attacker` to attack `$target`, of the seat `$side`. */
    public function forbids(GameState $state, string $attacker, CardInstance $target, int $side): bool
    {
        foreach ($state->effects->effects as $effect) {
            $modification = $effect->modification;
            if (ModifiedValue::Cannot === $modification->modifies
                && Prohibitions::TARGETED === $modification->keyword && in_array($attacker, $effect->cards, true)
                && $this->designates($state, $effect, $target, $side)) {
                return true;
            }
        }

        return false;
    }

    private function designates(GameState $state, ActiveEffect $effect, CardInstance $target, int $side): bool
    {
        $selector = $this->instruction($state, $effect)?->node('target')
            ?? throw new \LogicException('A prohibition restricted to a target names its target.');
        $owner = $selector->string('owner');
        if (('opponents' === $owner && $side === $effect->seat) || ('your' === $owner && $side !== $effect->seat)) {
            return false;
        }
        $zones = self::ZONES[implode(',', $selector->strings('categories'))] ?? [];
        $in = array_filter($zones, static fn (ZoneKind $zone): bool => in_array(
            $target->id,
            $state->seat($side)->zone($zone)->ids(),
            true,
        ));

        return [] !== $in && $this->filters->hold(
            $state,
            $side,
            $target,
            $selector->nodes('filters'),
            $effect->modification->sourceCard,
        );
    }

    /** The instruction that produced the prohibition, read from the artefact of the card that printed it. */
    private function instruction(GameState $state, ActiveEffect $effect): ?Node
    {
        $source = $effect->modification;
        $card = $state->seat($effect->seat)->cardsById()[$source->sourceCard] ?? null;
        foreach (null === $card ? [] : $this->texts->effects($card->cardNumber) as $compiled) {
            $found = self::find($compiled->instructions(), $source->sourceEffect);
            if (null !== $found) {
                return $found;
            }
        }

        return null;
    }

    /** @param list<Node> $instructions */
    private static function find(array $instructions, string $id): ?Node
    {
        foreach ($instructions as $instruction) {
            if ($instruction->id() === $id) {
                return $instruction;
            }
            foreach (Alternative::branches($instruction) as $branch) {
                $found = self::find($branch, $id);
                if (null !== $found) {
                    return $found;
                }
            }
        }

        return null;
    }
}
