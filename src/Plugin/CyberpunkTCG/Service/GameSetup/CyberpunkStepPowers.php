<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The powers a step shows and its view does not carry — cyberpunk E8/4.6, what fiches 2.8 and 2.9 sent here:
 * `CyberpunkStepView` has no reader of the cards, so the current power (3.17.2, `CurrentPower`, read on the state the
 * answer left) is added here, to the step `/advance` returns and to the one `/state?sequence=N` rederives alike.
 *
 * <a id="les-powers"></a>
 * - **a card played** (`played`, B3, B5): `powers` = `{played, holder}` — the power of the Unit or Legend played,
 *   `null` for a Gear or a Program; the power of the holder a Gear is equipped to, its Gear counted (the kit's
 *   `A.power(carrier, …)`), `null` for anything else; and, the state before the answer given (the routes),
 *   `holderBefore`, the holder's power before the Gear (E9/4.2: the kit's delta, `holder − holderBefore`);
 * - **an attack declared** (`attack`, B6, « V (10) attaque Screw (7) »): `powers` = `{attacker, target}`, `null` for
 *   the Gig area.
 *
 * - **a power given** (`resolve_instruction` of `give`, `gain_power`, `lose_power`, E8/2.15, the kit's « le power
 *   affiché change »): `powers` = `{given: {card: power}}`, the current power of each card given to.
 *
 * Every card read is face up (revealed when played, 4.6, 4.10, 4.14; on the field when attacking or attacked): what
 * is added here is the same for both seats, and the mask leaves it as it is.
 */
final class CyberpunkStepPowers
{
    /**
     * @param array<string, mixed> $view the view of a step, as `CyberpunkStepView` builds it
     *
     * @return array<string, mixed>
     */
    public static function add(
        array $view,
        GameState $after,
        CharacteristicsReader $cards,
        ?GameState $before = null,
    ): array {
        $power = new CurrentPower($cards);
        if (isset($view['played']['card']) && null !== $view['played']['zone']) {
            $played = (string) $view['played']['card'];
            $holder = $view['played']['holder'];
            $view['powers'] = [
                'played' => self::isBody($view['played']['printed'], $cards) ? $power->of($after, $played) : null,
                'holder' => null === $holder ? null : $power->of($after, (string) $holder),
            ];
            if (null !== $before) {
                $view['powers']['holderBefore'] = null === $holder ? null : $power->of($before, (string) $holder);
            }
        }
        if (isset($view['revealed']['given']['cards'])) {
            $view['powers'] = ['given' => array_combine(
                (array) $view['revealed']['given']['cards'],
                array_map(
                    static fn (mixed $id): int => $power->of($after, (string) $id),
                    (array) $view['revealed']['given']['cards'],
                ),
            )];
        }
        if (isset($view['attack']) && null !== $after->attack) {
            $view['powers'] = [
                'attacker' => $power->of($after, $after->attack->attacker),
                'target' => null === $after->attack->target ? null : $power->of($after, $after->attack->target),
            ];
        }

        return $view;
    }

    private static function isBody(mixed $printed, CharacteristicsReader $cards): bool
    {
        if (!is_string($printed)) {
            return false;
        }
        $type = $cards->characteristics($printed)->type;

        return CardType::Unit === $type || CardType::Legend === $type;
    }
}
