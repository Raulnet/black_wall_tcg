<?php

/*
 * Le vecteur PHP du paiement (cyberpunk E11/2.4) : ce que `Request\Turn\Payment` et `Turn\Pay` rendent et lèvent sur
 * les sièges des tests PHP (`TurnStates::main()` et ses variantes de `MainPhaseSellAndCallTest`, `MainPhaseOfferTest`),
 * les cartes lues par `SlugCharacteristics` comme ces tests les lisent ; relu par `native/cyberpunk/tests/pay_contract.rs`.
 * Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/payments/php-vector.php \
 *       > native/cyberpunk/tests/payments/php-vector.json
 *
 * Aucun fichier de `Game/` n'est modifié : le script appelle les classes telles qu'elles sont. Chaque cas porte le siège
 * (`SeatState::toArray()`) et la Sell Tag de chaque carte des Legends que le lecteur décrit — ou ce qu'il lève.
 */

declare(strict_types=1);

require __DIR__ . '/../../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\{CardInstance, Readiness, SeatState, ZoneKind};
use App\Plugin\CyberpunkTCG\Game\Turn\Pay;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\{SlugCharacteristics, TurnStates};

$cards = new SlugCharacteristics();
$payment = new Payment($cards);
$with = static fn (SeatState $seat, ZoneKind $zone, string $id, callable $change): SeatState => $seat->withCards(
    $zone,
    array_map(static fn (CardInstance $card): CardInstance => $card->id === $id ? $change($card) : $card, $seat->cards($zone)),
);
$spent = static fn (CardInstance $card): CardInstance => $card->withReadiness(Readiness::Spent);

$main = TurnStates::main()->seat(0);
$broke = $with($with($with($main, ZoneKind::Eddies, 's0-m8', $spent), ZoneKind::Legends, 's0-l1', $spent), ZoneKind::Legends, 's0-l2', $spent);
[$m1, $m2, $m3, $m4] = $main->cards(ZoneKind::Hand);
$sold = $main->withCards(ZoneKind::Hand, [$m1, $m2, $m4])
    ->withCards(ZoneKind::Eddies, [...$main->cards(ZoneKind::Eddies), $m3->withFaceUp(true)->withReadiness(Readiness::Ready)])
    ->withTurnActions($m3->id, null);
$unknown = $with($main, ZoneKind::Legends, 's0-l3', static fn (CardInstance $card): CardInstance => new CardInstance(
    $card->id, 'no-such-card', $card->owner, true, Readiness::Ready,
));
$faceDownUnknown = $with($main, ZoneKind::Legends, 's0-l1', static fn (CardInstance $card): CardInstance => new CardInstance(
    $card->id, 'no-such-card', $card->owner, false, Readiness::Ready,
));
[$afterThree] = (new Pay($payment))->spend($main, 3);
$legendCost = (int) $cards->characteristics('legend-4-sell')->cost;

$seats = ['main' => $main, 'broke' => $broke, 'sold' => $sold, 'unknown' => $unknown, 'face_down_unknown' => $faceDownUnknown, 'after_three' => $afterThree];
$cases = [
    // MainPhaseSellAndCallTest: Eddies first, then the Legends left to right, never a face-up one without a Sell Tag.
    ['main_spend_3', 'main', 'spend', 3, null, null],
    ['after_three_payable', 'after_three', 'payable', null, null, null],
    ['main_spend_4', 'main', 'spend', 4, null, null],
    ['broke_call', 'broke', 'shortfall', 1, 'Call a Legend', null],
    // MainPhaseOfferTest: a card costing 9, and a Legend played that does not pay for itself.
    ['main_play_unit_9', 'main', 'shortfall', 9, 's0-m2', null],
    ['main_play_legend', 'main', 'shortfall', $legendCost, 's0-l2', 's0-l2'],
    ['main_payers_except', 'main', 'payers', null, null, 's0-l2'],
    // The card sold this turn pays from the turn of its sale (ADR 0689).
    ['sold_payers', 'sold', 'payers', null, null, null],
    ['sold_spend_4', 'sold', 'spend', 4, null, null],
    ['sold_spend_except', 'sold', 'spend', 3, null, 's0-l2'],
    // What `array_slice()` does of a cost no caller gives, and of nothing to pay.
    ['main_spend_0', 'main', 'spend', 0, null, null],
    ['main_spend_minus_1', 'main', 'spend', -1, null, null],
    ['main_shortfall_paid', 'main', 'shortfall', 3, 'Call a Legend', null],
    // A face-up Legend the reader cannot describe: what it throws; a face-down one is never described.
    ['unknown_payers', 'unknown', 'payers', null, null, null],
    ['face_down_unknown_payers', 'face_down_unknown', 'payers', null, null, null],
];

$out = ['seats' => [], 'cases' => []];
foreach ($seats as $name => $seat) {
    $tags = [];
    foreach ($seat->cards(ZoneKind::Legends) as $card) {
        try {
            $tags[$card->card] = $cards->characteristics($card->card)->sellTag;
        } catch (\Throwable $e) {
            $tags[$card->card] = ['raised' => $e->getMessage()];
        }
    }
    $out['seats'][$name] = ['seat' => $seat->toArray(), 'sellTags' => $tags];
}
foreach ($cases as [$name, $seatName, $call, $cost, $what, $except]) {
    $seat = $seats[$seatName];
    try {
        $result = match ($call) {
            'spend' => (static function () use ($payment, $seat, $cost, $except): array {
                [$after, $paid] = (new Pay($payment))->spend($seat, $cost, $except);

                return ['after' => $after->toArray(), 'paid' => $paid];
            })(),
            'payable' => $payment->payable($seat, $except),
            'payers' => array_map(static fn (CardInstance $card): string => $card->id, $payment->payers($seat, $except)),
            'shortfall' => (static function () use ($payment, $seat, $cost, $what, $except): ?array {
                $verdict = $payment->shortfall($seat, $cost, $what, $except);

                return null === $verdict ? null : ['rule' => $verdict->rule, 'reason' => $verdict->reason];
            })(),
        };
        $outcome = ['ok' => $result];
    } catch (\Throwable $e) {
        $outcome = ['raised' => get_class($e), 'message' => $e->getMessage()];
    }
    $out['cases'][] = ['name' => $name, 'seat' => $seatName, 'call' => $call, 'cost' => $cost, 'what' => $what, 'except' => $except, ...$outcome];
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
