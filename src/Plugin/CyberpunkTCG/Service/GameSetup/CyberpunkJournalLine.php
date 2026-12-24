<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="masque"></a>
 * **One line of the journal as ONE seat reads it** — cyberpunk E9/4.3, ADR 0730: the action public, nothing hidden to
 * that seat. The line is the Core's (`GameSessionJournalController::describe()`), every key kept; what is masked:
 *
 * - `alternatives` — the offer, served to the seat **it asked** only, as the projection serves `legalActions`, its
 *   pieces named [as they were served](CyberpunkJournalSight.php#une-ligne); `null` to the other seat (the cards a
 *   Rival could play, sell or discard are its hand);
 * - `actionId`, `detail.fact.designates`, `detail.fact.actionId` — a card hidden to the seat by its place;
 * - `detail.effect` — when its source is hidden, its `source` by place, its `card` and `text` `null`: the printed
 *   text would name the card; and every other value that IS the identity of a hidden card by its place;
 * - a **refused** line — read by the seat refused only (the other seat never receives it,
 *   [`CyberpunkJournal`](CyberpunkJournal.php#un-refus-a-son-siege), ADR 0822): `refusedReason`
 *   [readable](CyberpunkRefusalText.php#un-refus-lisible), each card named for it.
 *
 * Without a seat the line is served whole. Every reading adds `text`, [the sentence](CyberpunkJournalText.php#phrases),
 * `publicBy`, the rule that makes the action public (the rule of the action played, `ActionKind::rule()`; `1.16` for a
 * concession; `null` for a refused line, which made nothing public), and `masked`, whether anything of the line was
 * withheld or named by place for this seat.
 *
 * <a id="le-tour"></a>
 * It adds `turn` too (cyberpunk E9/5.24): the turn of the state the line was given in — the state before an accepted
 * answer, the state a refused one was tried in —, `GameState::$turn` read as it is (`0` during the setup, 7.4). The
 * screen writes it in the first column of its journal; nothing is hidden by it, a turn is public.
 */
final class CyberpunkJournalLine
{
    /**
     * @param array<string, mixed> $row   the line as the Core describes it
     * @param array<int, string>   $seats the name of each seat, which a refusal names (E9/5.42)
     *
     * @return array<string, mixed>
     */
    public static function serve(
        array $row,
        CyberpunkJournalSight $sight,
        CyberpunkCards $cards,
        array $seats = [],
    ): array {
        $viewer = $sight->viewer;
        $accepted = 'accepted' === $row['outcome'];
        $served = null === $viewer ? $row : self::own($row, $sight, $accepted, $cards, $seats);

        return [
            ...$served,
            'text' => self::text($row, $sight, $served['refusedReason']),
            'publicBy' => $accepted ? self::publicBy($row) : null,
            'masked' => self::masked($row, $served),
            'turn' => $sight->before->turn,
        ];
    }

    /**
     * [The sentence](CyberpunkJournalText.php#phrases), each piece in words by the two states.
     *
     * @param array<string, mixed> $row
     */
    private static function text(array $row, CyberpunkJournalSight $sight, ?string $reason): string
    {
        $accepted = 'accepted' === $row['outcome'];
        $actor = (int) $row['seat'];
        $words = [];
        $pieces = $accepted ? (LegalAction::parse((string) $row['actionId'])->designates ?? []) : [];
        foreach ($pieces as $index => $piece) {
            $words[] = $sight->words($piece, $actor, null, $pieces[$index - 1] ?? null);
        }
        $effect = $row['detail']['effect'] ?? null;
        $source = $accepted && \is_string($effect['source'] ?? null)
            ? $sight->words($effect['source'], $actor, \is_string($effect['card'] ?? null) ? $effect['card'] : null)
            : null;
        $hand = \count($sight->before->seat($actor)->cards(ZoneKind::Hand));

        return CyberpunkJournalText::say($row, $reason, $words, $source, $hand);
    }

    /** @param array<string, mixed> $row the rule that makes an accepted line public */
    private static function publicBy(array $row): ?string
    {
        if (CyberpunkDecisionRow::CONCESSION === $row['kind']) {
            return (string) $row['rule'];
        }

        return LegalAction::parse((string) $row['actionId'])?->kind->rule();
    }

    /**
     * A line the seat reads: an accepted one, or a refusal of its own.
     *
     * @param array<string, mixed> $row
     * @param array<int, string>   $seats
     *
     * @return array<string, mixed>
     */
    private static function own(
        array $row,
        CyberpunkJournalSight $sight,
        bool $accepted,
        CyberpunkCards $cards,
        array $seats,
    ): array {
        $asked = $accepted ? $row['seat'] : ($row['detail']['asked'] ?? null);
        $detail = \is_array($row['detail']) ? $row['detail'] : [];
        if (isset($detail['fact']) && \is_array($detail['fact'])) {
            $detail['fact']['designates'] = array_map($sight->name(...), (array) $detail['fact']['designates']);
            $detail['fact']['actionId'] = self::rename((string) $detail['fact']['actionId'], $sight->name(...));
        }
        if (isset($detail['effect']['source']) && $sight->hides((string) $detail['effect']['source'])) {
            $detail['effect'] = [...$detail['effect'], 'card' => null, 'text' => null];
        }
        $reason = $row['refusedReason'];

        return [
            ...$row,
            'actionId' => self::rename((string) $row['actionId'], $sight->name(...)),
            'alternatives' => $asked === $sight->viewer ? self::offer($row, $sight) : null,
            'detail' => self::floor($detail, $sight),
            'refusedReason' => null === $reason || null === $sight->viewer ? $reason : CyberpunkStateNames::refusal(
                (string) $reason,
                $sight->after,
                $sight->viewer,
                $cards,
                $seats,
            ),
        ];
    }

    /**
     * The offer of the line as its seat was served it: pieces named by the state before, sorted again by identifier
     * but for an effect request, which keeps its written order (`CyberpunkSeatMask::actions()`).
     *
     * @param array<string, mixed> $row
     *
     * @return list<array<string, mixed>>
     */
    private static function offer(array $row, CyberpunkJournalSight $sight): array
    {
        $served = [];
        foreach ((array) $row['alternatives'] as $action) {
            $id = self::rename((string) $action['id'], $sight->offerName(...));
            $served[$id] = [
                ...$action,
                'id' => $id,
                'designates' => array_map($sight->offerName(...), (array) $action['designates']),
            ];
        }
        if (!(RequestKind::tryFrom((string) $row['kind'])?->isEffect() ?? false)) {
            ksort($served, SORT_STRING);
        }

        return array_values($served);
    }

    /** An action identifier, its designations renamed; an identifier that names no action reads as it is. */
    public static function rename(string $actionId, \Closure $name): string
    {
        $action = LegalAction::parse($actionId);
        if (null === $action || [] === $action->designates) {
            return $actionId;
        }

        return (new LegalAction($action->kind, array_map($name, $action->designates)))->id;
    }

    /**
     * Every value that is the identity of a card hidden to the seat, by its place (the floor of `CyberpunkSeatMask`).
     *
     * @param array<array-key, mixed> $view
     *
     * @return array<array-key, mixed>
     */
    private static function floor(array $view, CyberpunkJournalSight $sight): array
    {
        foreach ($view as $key => $value) {
            if (\is_array($value)) {
                $view[$key] = self::floor($value, $sight);
            } elseif (\is_string($value)) {
                $view[$key] = $sight->name($value);
            }
        }

        return $view;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $served
     */
    private static function masked(array $row, array $served): bool
    {
        foreach (['actionId', 'detail'] as $key) {
            if ($row[$key] !== $served[$key]) {
                return true;
            }
        }
        if (null !== $row['refusedReason'] && null === $served['refusedReason']) {
            return true;
        }
        if (str_contains((string) $served['refusedReason'], 'a hidden card')) {
            return true;
        }

        return [] !== $row['alternatives'] && null === $served['alternatives']
            || json_encode(array_column((array) $row['alternatives'], 'designates'))
                !== json_encode(array_column((array) $served['alternatives'], 'designates'));
    }
}
