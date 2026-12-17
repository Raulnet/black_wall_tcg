<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * `projection.board` — what the screen paints and the state does not write, derived at each reading and never stored
 * (cyberpunk E8/4.6, `state.md#projection`). The state stays served beside it as it is (masked for a seat): the dice of
 * each Gig and Fixer area with their value and owner, the attack in progress, the overtime, the result are there.
 *
 * <a id="forme"></a>
 * `{seats: [two], attack}`. A seat is `{seat, counts, payable, readyLegends, gigs, streetCred, bodies, legendsAway,
 * eddies, dice}`:
 *
 * - `counts` — the number of cards of each of its seven card areas (5.4.4, 5.5.5, 5.7.4, 5.8.3, 5.9, 5.13), public
 *   whatever the seat reading;
 * - `payable` — the €$ it can pay now (11.11.1, `Payment::payable()`: its ready Eddies whatever their face, ADR 0689,
 *   and its ready Legends that pay, 5.7.2), read from orientations and faces, both public;
 * - `readyLegends` — those of its payers that are Legends (5.7.2, `Payment::payers()`), the kit's « Legends prêtes »
 *   beside its « Eddies prêts » and « €$ payables » (`cp-pay`, cyberpunk E9/5.25): `payable` is `eddies.ready` plus
 *   them, the screen adding nothing;
 * - `gigs` and `streetCred` — the count of its Gig area and the sum of their values (5.11.3), `null` without a Gig: the
 *   kit's « Null », distinct from 0 (`cp-anim-kit.html`, primitive 20);
 * - `bodies` — each face-up Unit and Legend of its field and Legends area, in area order: `{id, zone, power,
 *   modifiers, state, lag, gears, cannotAttack, cannotAttackReason, goSolo}` — its current power (3.17.2,
 *   [`CurrentPower`](../../Game/Card/CurrentPower.php), its Gears' power and the effects that modify it included),
 *   what modifies it beyond its Gears
 *   ([`CurrentPower::modifiers()`](../../Game/Card/CurrentPower.php#ce-qui-la-modifie), E8/2.15: each `{source, card,
 *   amount, duration}` — the kit's power over the printed one, up or down; a seat reads a source it does not see by
 *   its place, `card` `null`, [the board masked](CyberpunkSeatMask.php#plateau)), its orientation, its Lag, the
 *   identities of the Gears equipped to it (11.9.1.3), and the rule that forbids it to attack
 *   ([`CyberpunkBoardAttack`](CyberpunkBoardAttack.php#ne-peut-pas-attaquer), E9/4.2) and that reason in words — the
 *   Lag, or the prohibition and its printed card ([the reason](CyberpunkBoardAttack.php#la-raison), E9/5.25.1,
 *   ADR 0830), and the badge of a Legend its {Go Solo} lets attack this turn (`goSolo`, [{Go
 *   Solo}](CyberpunkLegendsAway.php#go-solo), E9/5.38). A face-down card is no body
 *   here: nobody sees it (5.3.1.2, 5.7.4.1), and its place stays in the state;
 * - `legendsAway` — its Legends face up out of its Legends area, and what their place there says of where they are
 *   ([{Go Solo}](CyberpunkLegendsAway.php#go-solo), E9/5.38);
 * - `eddies` and `dice` — its ready Eddies and their total, the dice of its fixer and Gig areas with the identifier the
 *   offers designate and their min / max ([`CyberpunkBoardDice`](CyberpunkBoardDice.php#les-des), E9/4.2).
 *
 * `attack` is `null` out of an attack, otherwise `{attacker, target, chosen, toSteal}`: the current power of the
 * attacking Unit and of the defending one, `null` for the Gig area (9.4.4, 9.4.5) — what the kit writes at the
 * declaration, « V (10) attaque Screw (7) » (B6) —, the Gigs chosen and the Gigs it steals
 * ([`CyberpunkBoardAttack`](CyberpunkBoardAttack.php#l-attaque), E9/4.2). Nothing here depends on a card a seat does
 * not see: the same board for both seats.
 */
final class CyberpunkBoard
{
    private const array COUNTED = [
        ZoneKind::Hand,
        ZoneKind::Deck,
        ZoneKind::Field,
        ZoneKind::Legends,
        ZoneKind::Eddies,
        ZoneKind::Trash,
        ZoneKind::Removed,
    ];

    /**
     * `$abilities` given (the routes), a body's `cannotAttack` reads the persistent effects; without, only its Lag.
     *
     * @return array{seats: list<array<string, mixed>>, attack: array<string, mixed>|null}
     */
    public static function of(GameState $state, CharacteristicsReader $cards, ?Abilities $abilities = null): array
    {
        $power = new CurrentPower($cards);
        $attack = new CyberpunkBoardAttack($cards, $abilities);
        $away = new CyberpunkLegendsAway($cards, $abilities);

        return [
            'seats' => array_map(
                static fn (SeatState $seat): array => self::seat($state, $seat, $cards, $power, $attack, $away),
                $state->seats,
            ),
            'attack' => $attack->of($state),
        ];
    }

    /** @return array<string, mixed> */
    private static function seat(
        GameState $state,
        SeatState $seat,
        CharacteristicsReader $cards,
        CurrentPower $power,
        CyberpunkBoardAttack $attack,
        CyberpunkLegendsAway $away,
    ): array {
        $counts = [];
        foreach (self::COUNTED as $zone) {
            $counts[$zone->value] = count($seat->cards($zone));
        }
        $gigs = $seat->dice(ZoneKind::Gig);

        return [
            'seat' => $seat->seat,
            'counts' => $counts,
            'payable' => (new Payment($cards))->payable($seat),
            'readyLegends' => self::readyLegends($seat, $cards),
            'gigs' => count($gigs),
            'streetCred' => [] === $gigs ? null : array_sum(array_map(static fn ($die): int => $die->value, $gigs)),
            'bodies' => [
                ...self::bodies($state, $seat, ZoneKind::Field, $cards, $power, $attack, $away),
                ...self::bodies($state, $seat, ZoneKind::Legends, $cards, $power, $attack, $away),
            ],
            'legendsAway' => $away->away($state, $seat->seat),
            'eddies' => CyberpunkBoardDice::eddies($seat),
            'dice' => CyberpunkBoardDice::of($seat),
        ];
    }

    /** The payers of a seat that are Legends (5.7.2): ready, face down or face up with a Sell Tag. */
    private static function readyLegends(SeatState $seat, CharacteristicsReader $cards): int
    {
        $legends = array_map(static fn (CardInstance $card): string => $card->id, $seat->cards(ZoneKind::Legends));

        return \count(array_filter(
            (new Payment($cards))->payers($seat),
            static fn (CardInstance $payer): bool => \in_array($payer->id, $legends, true),
        ));
    }

    /** @return list<array<string, mixed>> */
    private static function bodies(
        GameState $state,
        SeatState $seat,
        ZoneKind $zone,
        CharacteristicsReader $cards,
        CurrentPower $power,
        CyberpunkBoardAttack $attack,
        CyberpunkLegendsAway $away,
    ): array {
        $area = $seat->cards($zone);
        $bodies = [];
        foreach ($area as $card) {
            if (!$card->faceUp || null !== $card->equippedTo || !self::isBody($card, $cards)) {
                continue;
            }
            $cannot = ZoneKind::Field === $zone ? $attack->cannotAttack($state, $seat->seat, $card) : null;
            $bodies[] = [
                'id' => $card->id,
                'zone' => $zone->value,
                'power' => $power->of($state, $card->id),
                'modifiers' => $power->modifiers($state, $card->id),
                'state' => $card->readiness?->value,
                'lag' => $card->lag,
                'gears' => array_values(array_map(
                    static fn (CardInstance $gear): string => $gear->id,
                    array_filter($area, static fn (CardInstance $gear): bool => $gear->equippedTo === $card->id),
                )),
                'cannotAttack' => $cannot,
                'cannotAttackReason' => ZoneKind::Field === $zone
                    ? $attack->cannotAttackReason($state, $seat->seat, $card)
                    : null,
                'goSolo' => ZoneKind::Field === $zone && null === $cannot ? $away->solo($state, $card) : null,
            ];
        }

        return $bodies;
    }

    private static function isBody(CardInstance $card, CharacteristicsReader $cards): bool
    {
        $type = $cards->characteristics($card->card)->type;

        return CardType::Unit === $type || CardType::Legend === $type;
    }
}
