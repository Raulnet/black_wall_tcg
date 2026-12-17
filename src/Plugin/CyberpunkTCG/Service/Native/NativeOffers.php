<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;

/**
 * <a id="le-corpus-des-offres"></a>
 * The offers of the measured games and of the fixture games, and what the PHP answers to a few identifiers judged
 * against each — cyberpunk E11/2.3, written by `cyberpunk:state:export` BESIDE the states and the facts, which it does
 * not touch. An offer is not part of the state (`LegalActions::offer()` recomputes it), so it is exported on its own.
 *
 * Each game is played by its referee as the parity harness plays it (`ParityHarness::answer()`): before every answer,
 * the state at rest (`Referee::settle()`) and its offer — the offer the harness sends to `legal-actions` —, the measured
 * games answered by `baseline`, the fixtures by their declaration until it has no answer left (two answers further
 * than the last recorded point, whose log `NativeFacts` writes). The answer must be accepted and the game must give at
 * least the facts of its log, else the export stops. Two states without an offer are added: the origin (nothing asked
 * yet, the refusal cites 7.4) and, when the game ends without a request open, the end (8.1).
 *
 * - `offers/{games|fixtures}/{name}.jsonl` — one line per state, `{"offer":…}` as `ParityBodies::offer()` writes it
 *   (`Offer::toArray()`), or `{"offer":null}`;
 * - `offers/{games|fixtures}/{name}.probes.jsonl` — the same lines, each `{"turn", "probes"}`: the state's turn, and
 *   identifiers judged by the PHP. A probe carries `form`, the verdict of the offer rebuilt WITHOUT its reading of the
 *   rules (`new Offer($request, $actions, null, $ask)`: the shape alone), and `engine`, the verdict of the referee's
 *   offer when it differs — `null` when it is the same, `{"raised": …}` when the reading raises. Without an offer, both
 *   are `Referee::answer()`'s;
 * - `offers.json` — the closed lists with each rule and label, and per file its counts and the SHA-256 of its bytes.
 *
 * Every offered identifier is judged by the asked seat and must be accepted (else the export stops); only the first is
 * kept as a probe, the Rust engine judging them all.
 */
final class NativeOffers
{
    public const string DIR = 'offers';
    public const string MANIFEST = 'offers.json';

    /** An identifier of no action: `ActionKind::tryFrom()` refuses its kind. */
    private const string UNKNOWN = 'nope';

    /**
     * The game played by its referee from its origin, as the parity harness plays it: the state at rest, its offer,
     * the answer of `$answerer` — `null` ends a fixture whose declaration has no answer left for the seat asked.
     *
     * @param \Closure(Offer, FactLog): ?string $answerer
     *
     * @return array{path: string, states: int, offers: int, probes: int, read: int, raised: int, sha256: string}
     */
    public static function write(string $dir, string $path, Referee $referee, FactLog $log, \Closure $answerer): array
    {
        $offers = [];
        $probes = [];
        $state = $log->origin;
        self::none($referee, $state, $offers, $probes);
        $played = new FactLog($log->origin);
        while (true) {
            $state = $referee->settle($state)->state;
            $offer = $referee->offer($state);
            $id = null === $offer ? null : $answerer($offer, $played);
            if (null === $offer || null === $id) {
                break;
            }
            self::offer($state, $offer, $offers, $probes, $path);
            $answer = $referee->answer($state, $offer->request->seat, $id);
            $fact = $answer->fact ?? throw new \LogicException(sprintf('%s : « %s » refusé.', $path, $id));
            $played = $played->append($fact);
            $state = $answer->state;
        }
        if (null === $offer) {
            self::none($referee, $state, $offers, $probes);
        }
        if ($played->count() < $log->count()) {
            throw new \LogicException(sprintf(
                '%s : %d faits rejoués, le journal en a %d.',
                $path,
                $played->count(),
                $log->count(),
            ));
        }

        return self::files($dir, $path, $offers, $probes);
    }

    /**
     * @param list<string> $offers
     * @param list<string> $probes
     *
     * @return array{path: string, states: int, offers: int, probes: int, read: int, raised: int, sha256: string}
     */
    private static function files(string $dir, string $path, array $offers, array $probes): array
    {
        $bytes = implode("\n", $offers) . "\n";
        file_put_contents($dir . '/' . self::DIR . '/' . $path . '.jsonl', $bytes);
        $probeBytes = implode("\n", $probes) . "\n";
        file_put_contents($dir . '/' . self::DIR . '/' . $path . '.probes.jsonl', $probeBytes);

        return [
            'path' => $path,
            'states' => count($offers),
            'offers' => count(array_filter($offers, static fn (string $line): bool => '{"offer":null}' !== $line)),
            'probes' => substr_count($probeBytes, '"action":'),
            'read' => substr_count($probeBytes, '"engine":{"rule"'),
            'raised' => substr_count($probeBytes, '"engine":{"raised"'),
            'sha256' => hash('sha256', $bytes . $probeBytes),
        ];
    }

    /**
     * A state without an offer: `Referee::answer()` for one identifier per seat.
     *
     * @param list<string> $offers
     * @param list<string> $probes
     */
    private static function none(Referee $referee, GameState $state, array &$offers, array &$probes): void
    {
        if (null !== $referee->offer($state)) {
            throw new \LogicException('Un état sans offre en a une.');
        }
        $judged = [];
        foreach ([[0, 'go_first'], [1, 'pass_turn']] as [$seat, $id]) {
            $judged[] = self::probe($seat, $id, $referee->answer($state, $seat, $id)->verdict, null);
        }
        $offers[] = '{"offer":null}';
        $probes[] = self::json(['turn' => $state->turn, 'probes' => $judged]);
    }

    /**
     * @param list<string> $offers
     * @param list<string> $probes
     */
    private static function offer(GameState $state, Offer $offer, array &$offers, array &$probes, string $path): void
    {
        $form = new Offer($offer->request, $offer->actions, null, $offer->ask);
        $seat = $offer->request->seat;
        foreach ($offer->actions as $action) {
            if (!$offer->judge($seat, $action->id)->isAccepted() || !$form->judge($seat, $action->id)->isAccepted()) {
                throw new \LogicException(sprintf('%s : « %s » est offert et refusé.', $path, $action->id));
            }
        }
        $judged = [];
        foreach (self::identifiers($offer) as [$by, $id]) {
            $verdict = $form->judge($by, $id);
            try {
                $engine = $offer->judge($by, $id);
                $differs = $engine->rule !== $verdict->rule || $engine->reason !== $verdict->reason
                    || $engine->action?->id !== $verdict->action?->id;
                $judged[] = self::probe($by, $id, $verdict, $differs ? self::verdict($engine) : null);
            } catch (\Throwable $raised) {
                $judged[] = self::probe($by, $id, $verdict, ['raised' => $raised->getMessage()]);
            }
        }
        $offers[] = '{"offer":' . self::json($offer->toArray()) . '}';
        $probes[] = self::json(['turn' => $state->turn, 'probes' => $judged]);
    }

    /**
     * The identifiers judged against an offer, each with the seat that sends it: the first offered by the seat asked
     * and by the other; one no kind names; one of another request; each answer of this request not offered bare; the
     * first offered kind with a designation off the offer, then with one that is not an identity.
     *
     * @return list<array{0: int, 1: string}>
     */
    private static function identifiers(Offer $offer): array
    {
        $seat = $offer->request->seat;
        $first = $offer->actions[0];
        $other = RequestKind::FirstOrSecond === $offer->request->kind ? ActionKind::KeepHand : ActionKind::GoFirst;
        $ids = [[$seat, $first->id], [1 - $seat, $first->id], [$seat, self::UNKNOWN], [$seat, $other->value]];
        $offered = array_map(static fn ($action): string => $action->id, $offer->actions);
        foreach ($offer->request->kind->answers() as $kind) {
            if (!in_array($kind->value, $offered, true)) {
                $ids[] = [$seat, $kind->value];
            }
        }
        $ids[] = [$seat, $first->kind->value . ':zz-off'];
        $ids[] = [$seat, $first->kind->value . ':a=b'];

        return $ids;
    }

    /**
     * @param array<string, mixed>|null $engine
     *
     * @return array<string, mixed>
     */
    private static function probe(int $seat, string $id, ActionVerdict $form, ?array $engine): array
    {
        return ['seat' => $seat, 'action' => $id, 'form' => self::verdict($form), 'engine' => $engine];
    }

    /** @return array{rule: ?string, reason: ?string, accepted: ?string} */
    private static function verdict(ActionVerdict $verdict): array
    {
        return ['rule' => $verdict->rule, 'reason' => $verdict->reason, 'accepted' => $verdict->action?->id];
    }

    /**
     * @param list<array{path: string, states: int, offers: int, probes: int, read: int, raised: int, sha256: string}> $files
     *
     * @return array<string, mixed>
     */
    public static function manifest(array $files): array
    {
        $actionKinds = [];
        foreach (ActionKind::cases() as $kind) {
            $actionKinds[] = [
                'kind' => $kind->value,
                'request' => $kind->request()->value,
                'rule' => $kind->rule(),
                'label' => $kind->label(),
            ];
        }
        $requestKinds = [];
        foreach (RequestKind::cases() as $kind) {
            $requestKinds[] = [
                'kind' => $kind->value,
                'rule' => $kind->rule(),
                'label' => $kind->label(),
                'setup' => $kind->isSetup(),
                'effect' => $kind->isEffect(),
            ];
        }

        return [
            'version' => GameStateVersion::CURRENT,
            'actionKinds' => $actionKinds,
            'requestKinds' => $requestKinds,
            'files' => $files,
        ];
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
