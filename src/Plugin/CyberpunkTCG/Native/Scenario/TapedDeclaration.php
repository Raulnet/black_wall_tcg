<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Game\Chance\DrawList;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredSetupDraws;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The declaration a referee without a seed drew from, as `http.md#declared` writes it (cyberpunk E12/2.9).
 *
 * A declared game gives its own. A test that gives its draws BY RANK (`DrawList`) has none: its throws are the integers
 * it lists first, and the orders of its piles are read from the state each shuffle left, hand on top — the same draws,
 * written by the identity of every card.
 */
final class TapedDeclaration
{
    private const array SHUFFLED = ['shuffle_and_draw' => 'decks', 'mulligan_redraw' => 'mulligans'];

    /** Keeps the orders a step of this referee showed. */
    public static function shown(object $draws, StepTaken $step): void
    {
        $pile = self::SHUFFLED[$step->step->value] ?? null;
        if (!$draws instanceof DrawList || null === $pile) {
            return;
        }
        $kept = EngineOrigins::of($draws);
        foreach (null === $step->seat ? [0, 1] : [$step->seat] as $seat) {
            $kept[$pile][$seat] = [
                ...self::ids($step->state, $seat, ZoneKind::Hand),
                ...self::ids($step->state, $seat, ZoneKind::Deck),
            ];
            if ('decks' === $pile) {
                $kept['legends'][$seat] = self::ids($step->state, $seat, ZoneKind::Legends);
            }
        }
        EngineOrigins::keep($draws, $kept);
    }

    /** @return array<string, mixed> */
    public static function of(object $draws): array
    {
        $from = EngineOrigins::of($draws);
        if ($draws instanceof DeclaredSetupDraws && $from instanceof Declaration) {
            return $from->toArray();
        }
        if (!$draws instanceof DrawList || !\is_array($from)) {
            throw new \LogicException(sprintf('No declaration is known for the draws of %s.', $draws::class));
        }
        $orders = static fn (string $pile): array => [$from[$pile][0] ?? [], $from[$pile][1] ?? []];

        return Declaration::fromArray([
            'rolls' => array_chunk(array_filter($from, \is_int(...)), 2),
            'decks' => $orders('decks'),
            'legends' => $orders('legends'),
            'mulligans' => $orders('mulligans'),
        ])->toArray();
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }
}
