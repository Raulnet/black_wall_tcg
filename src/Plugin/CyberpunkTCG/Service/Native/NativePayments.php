<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Effect\ActivationCost;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\Pay;

/**
 * <a id="le-corpus-des-paiements"></a>
 * Every payment of the measured games and of the fixture games, isolated — cyberpunk E11/2.4, written by
 * `cyberpunk:state:export` BESIDE the states, the facts and the offers, which it does not touch.
 *
 * A payment is not a step of its own: it is a piece of the consequence of an answer (`Turn\Pay::spend()` called by a
 * call, a card played, an activation) or of an instruction (`Effect\Handler\PayHandler`), and the engine keeps no
 * state between it and what follows. What is observable without touching `Game/` is what the engine returns beside
 * the state: `Engine\Answer::$paid`, and the `paid` / `spent` an instruction `pay` reveals (`StepTaken::$revealed`).
 * So each game is played by its referee as the parity harness plays it, and every payment found is **rebuilt**: the
 * seat as `Pay::spend()` receives it (the state before the answer or the step; the card played out of the hand), the
 * cost (what was paid, or the activation cost `ActivationCost::eddies()` reads), the card excepted (the Legend played,
 * the card an activation spends) — then `Pay::spend()` is CALLED on it, and must give exactly the cards the engine
 * paid, else the export stops.
 *
 * - `payments/{games|fixtures}/{name}.jsonl` — one line per payment: `caller` (the action kind, or `pay` for the
 *   instruction), `seat` (`SeatState::toArray()` before), `cost`, `except`, `what` (the label its offer gives a
 *   shortfall), `after` (the seat `spend()` returns) and `paid`; then, on the same seat, `payable`, `refusal` (the
 *   verdict `Payment::shortfall()` gives for one €$ more than payable) and `raised` (what `spend()` throws for it);
 * - `payments.json` — per file, its count of payments by caller and the SHA-256 of its bytes; per caller its total;
 *   and the cards spent that no captured payment explains, counted by the answer or step that spent them.
 *
 * @phpstan-type Tally array{byCaller: array<string, int>, refusedByEffect: int, unexplained: array<string, int>}
 */
final class NativePayments
{
    public const string DIR = 'payments';
    public const string MANIFEST = 'payments.json';

    /** The verb whose instruction pays (`PayHandler::verb()`), the caller of its lines. */
    public const string VERB = 'pay';

    /**
     * @param \Closure(Offer, FactLog): ?string $answerer
     *
     * @return array{path: string, payments: int, byCaller: array<string, int>, refusedByEffect: int,
     *     unexplained: array<string, int>, sha256: string}
     */
    public static function write(
        string $dir,
        string $path,
        Referee $referee,
        AbilityCharacteristics $cards,
        FactLog $log,
        \Closure $answerer,
    ): array {
        $payment = new Payment($cards);
        $lines = [];
        $tally = ['byCaller' => [], 'refusedByEffect' => 0, 'unexplained' => []];
        $state = $log->origin;
        $played = new FactLog($log->origin);
        while (true) {
            while (null !== $step = $referee->advance($state)) {
                self::step($payment, $path, $state, $step, $lines, $tally);
                $state = $step->state;
            }
            $offer = $referee->offer($state);
            $id = null === $offer ? null : $answerer($offer, $played);
            if (null === $offer || null === $id) {
                break;
            }
            $answer = $referee->answer($state, $offer->request->seat, $id);
            $fact = $answer->fact ?? throw new \LogicException(sprintf('%s : « %s » refusé.', $path, $id));
            $explained = self::answer($payment, $cards, $path, $state, $fact, $answer->paid, $lines, $tally);
            self::unexplained($state, $answer->state, $explained, $fact->action->kind->value, $tally);
            $played = $played->append($fact);
            $state = $answer->state;
        }
        $bytes = [] === $lines ? '' : implode("\n", $lines) . "\n";
        file_put_contents($dir . '/' . self::DIR . '/' . $path . '.jsonl', $bytes);
        ksort($tally['byCaller']);
        ksort($tally['unexplained']);

        return [
            'path' => $path,
            'payments' => count($lines),
            ...$tally,
            'sha256' => hash('sha256', $bytes),
        ];
    }

    /**
     * An imposed step: the instruction `pay` that paid (its `revealed`), or that could not (`paid` 0, 11.1.2).
     *
     * @param list<string> $lines
     * @param Tally        $tally
     */
    private static function step(
        Payment $payment,
        string $path,
        GameState $before,
        StepTaken $step,
        array &$lines,
        array &$tally,
    ): void {
        $revealed = $step->revealed;
        $explained = [];
        if (self::VERB === ($revealed['verb'] ?? null) && \array_key_exists('paid', $revealed)) {
            if (0 === $revealed['paid'] && !isset($revealed['spent'])) {
                ++$tally['refusedByEffect'];
            } else {
                $seat = $before->seat((int) $step->seat);
                $spent = array_values((array) ($revealed['spent'] ?? []));
                $cost = (int) $revealed['paid'];
                $lines[] = self::line($payment, $path, self::VERB, $seat, $cost, null, 'the payment', $spent);
                $tally['byCaller'][self::VERB] = ($tally['byCaller'][self::VERB] ?? 0) + 1;
                $explained = $spent;
            }
        }
        self::unexplained($before, $step->state, $explained, 'step:' . $step->step->value, $tally);
    }

    /**
     * An accepted answer: the payment of its consequence, rebuilt as `Turn\TurnAnswers` makes it.
     *
     * @param list<string>                                                                          $paid  `Answer::$paid`
     * @param list<string> $lines
     * @param Tally        $tally
     *
     * @return list<string> the cards the answer spent that this payment, or the card an activation spends, explains
     */
    private static function answer(
        Payment $payment,
        AbilityCharacteristics $cards,
        string $path,
        GameState $state,
        Fact $fact,
        array $paid,
        array &$lines,
        array &$tally,
    ): array {
        $kind = $fact->action->kind;
        $id = $fact->action->designates[0] ?? '';
        $owner = $state->seat($fact->seat);
        $spender = null;
        $input = match ($kind) {
            ActionKind::CallLegend, ActionKind::ReactCallLegend => [$owner, count($paid), null, 'Call a Legend', $paid],
            ActionKind::PlayUnit, ActionKind::PlayGear, ActionKind::PlayProgram, ActionKind::ReactPlayProgram => [
                $owner->withCards(ZoneKind::Hand, array_values(array_filter(
                    $owner->cards(ZoneKind::Hand),
                    static fn (CardInstance $one): bool => $one->id !== $id,
                ))),
                count($paid),
                null,
                $id,
                $paid,
            ],
            ActionKind::PlayLegend => [$owner, count($paid), $id, $id, $paid],
            ActionKind::GoSolo => [$owner, count($paid), null, $id, $paid],
            ActionKind::Activate, ActionKind::ReactActivate => self::activation($cards, $owner, $fact, $paid, $spender),
            default => null,
        };
        if (null === $input) {
            if ([] !== $paid) {
                throw new \LogicException(sprintf('%s : « %s » a payé sans appelant connu.', $path, $fact->action->id));
            }

            return [];
        }
        [$seat, $cost, $except, $what, $expected] = $input;
        if (null !== $cost) {
            $lines[] = self::line($payment, $path, $kind->value, $seat, $cost, $except, $what, $expected);
            $tally['byCaller'][$kind->value] = ($tally['byCaller'][$kind->value] ?? 0) + 1;
        }

        return null === $spender ? $paid : [...$paid, $spender];
    }

    /**
     * `ActivateAnEffect::consequence()`: the line activated, its `{Spend}` (the card, or the Unit holding the Gear),
     * its €$ (`ActivationCost::eddies()`) paid with the card spent excepted; no payment when it costs no €$.
     *
     * @param list<string> $paid
     *
     * @return array{0: SeatState, 1: ?int, 2: ?string, 3: string, 4: list<string>}
     */
    private static function activation(
        AbilityCharacteristics $cards,
        SeatState $owner,
        Fact $fact,
        array $paid,
        ?string &$spender,
    ): array {
        $id = $fact->action->designates[0] ?? '';
        $card = Board::card($owner, ZoneKind::Field, $id) ?? Board::card($owner, ZoneKind::Legends, $id)
            ?? throw new \LogicException(sprintf('%s : ni au terrain ni aux Legends.', $id));
        $index = Designation::indexOf('l', $fact->action->designates[1] ?? '') ?? -1;
        $ability = null;
        foreach ($cards->abilities()->abilities($card->card)->lines as $line) {
            if ($line->index === $index && LineGenre::Activated === $line->genre && null !== $line->ability) {
                $ability = $line->ability;
                break;
            }
        }
        $ability ?? throw new \LogicException(sprintf('%s : aucune ligne activée %d.', $card->card, $index));
        if (true === ($ability->cost['spend'] ?? null)) {
            $holder = null === $card->equippedTo ? null : self::find($owner, $card->equippedTo);
            $spender = ($holder ?? $card)->id;
        }
        $eddies = ActivationCost::eddies($ability, $owner);
        $expected = array_values(array_filter($paid, static fn (string $one): bool => $one !== $spender));

        return [$owner, $eddies > 0 ? $eddies : null, $spender, 'This effect', $expected];
    }

    private static function find(SeatState $owner, string $id): ?CardInstance
    {
        $zone = $owner->zoneOf($id);

        return null === $zone ? null : Board::card($owner, $zone, $id);
    }

    /**
     * One payment, called again on its rebuilt input; the cards it spends must be the engine's.
     *
     * @param list<string> $expected
     */
    private static function line(
        Payment $payment,
        string $path,
        string $caller,
        SeatState $seat,
        int $cost,
        ?string $except,
        string $what,
        array $expected,
    ): string {
        [$after, $spent] = (new Pay($payment))->spend($seat, $cost, $except);
        if ($spent !== $expected) {
            throw new \LogicException(sprintf(
                '%s : le paiement « %s » rebâti dépense [%s], le moteur a payé [%s].',
                $path,
                $caller,
                implode(', ', $spent),
                implode(', ', $expected),
            ));
        }
        $payable = $payment->payable($seat, $except);
        $refusal = $payment->shortfall($seat, $payable + 1, $what, $except);
        try {
            (new Pay($payment))->spend($seat, $payable + 1, $except);
            $raised = null;
        } catch (\LogicException $exception) {
            $raised = $exception->getMessage();
        }

        return json_encode([
            'caller' => $caller,
            'seat' => $seat->toArray(),
            'cost' => $cost,
            'except' => $except,
            'what' => $what,
            'after' => $after->toArray(),
            'paid' => $spent,
            'payable' => $payable,
            'refusal' => ['rule' => $refusal?->rule, 'reason' => $refusal?->reason],
            'raised' => $raised,
        ], \JSON_THROW_ON_ERROR);
    }

    /**
     * The cards of an Eddies or Legends area ready before and spent after, that the payment captured does not explain.
     *
     * @param list<string> $explained
     * @param Tally        $tally
     */
    private static function unexplained(
        GameState $before,
        GameState $after,
        array $explained,
        string $by,
        array &$tally,
    ): void {
        $ready = [];
        foreach ($before->seats as $seat) {
            foreach ([ZoneKind::Eddies, ZoneKind::Legends] as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    if (Readiness::Ready === $card->readiness) {
                        $ready[$card->id] = true;
                    }
                }
            }
        }
        foreach ($after->seats as $seat) {
            foreach ([ZoneKind::Eddies, ZoneKind::Legends] as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    if (Readiness::Spent === $card->readiness && isset($ready[$card->id])
                        && !\in_array($card->id, $explained, true)) {
                        $tally['unexplained'][$by] = ($tally['unexplained'][$by] ?? 0) + 1;
                    }
                }
            }
        }
    }

    /**
     * @param list<array{path: string, payments: int, byCaller: array<string, int>, refusedByEffect: int,
     *     unexplained: array<string, int>, sha256: string}> $files
     *
     * @return array<string, mixed>
     */
    public static function manifest(array $files): array
    {
        $byCaller = [];
        $unexplained = [];
        foreach ($files as $file) {
            foreach ($file['byCaller'] as $caller => $count) {
                $byCaller[$caller] = ($byCaller[$caller] ?? 0) + $count;
            }
            foreach ($file['unexplained'] as $by => $count) {
                $unexplained[$by] = ($unexplained[$by] ?? 0) + $count;
            }
        }
        ksort($byCaller);
        ksort($unexplained);

        return [
            'version' => GameStateVersion::CURRENT,
            'byCaller' => (object) $byCaller,
            'refusedByEffect' => array_sum(array_column($files, 'refusedByEffect')),
            'unexplained' => (object) $unexplained,
            'files' => array_map(static fn (array $file): array => [
                ...$file,
                'byCaller' => (object) $file['byCaller'],
                'unexplained' => (object) $file['unexplained'],
            ], $files),
        ];
    }
}
