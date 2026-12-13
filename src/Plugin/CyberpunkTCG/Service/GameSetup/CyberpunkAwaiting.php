<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * `projection.awaiting` as the seat reading it is served — cyberpunk E9/4.2, readings 13 and 14: the open request
 * (`Offer::toArray()['request']`, public whichever seat it asks, ADR 0681), two things said for the reader.
 *
 * <a id="le-libelle"></a>
 * - **`label` follows the seat that reads**: a label addressed to the seat asked (« Main Phase · à vous ») is served
 *   as it is to that seat only; the other seat reads « … · à l'adversaire », a caller without a seat the label without
 *   its addressee (« Main Phase »). Every other label names no one and is served as it is.
 * - **the React Step names the attack** (9.7): a `react` request also serves `attack`, `{attacker, target}` — the
 *   attacking Unit and its target, `s{n}-gig` for the Gig area (9.3.2.2), both public on the field (5.9) — and
 *   `question`, « {attacker} attaque {target}. Réagir ? », their printed names read from the corpus, the Gig area
 *   named « le Gig area ».
 */
final class CyberpunkAwaiting
{
    /** The addressee a label names when it speaks to the seat asked. */
    private const string TO_THE_ASKED = ' · à vous';

    private const string TO_THE_OTHER = ' · à l\'adversaire';

    /**
     * @param array<string, mixed>|null $request `Offer::toArray()['request']`
     *
     * @return array<string, mixed>|null
     */
    public static function of(?array $request, GameState $state, ?int $viewer, TrackedPrintedCorpus $corpus): ?array
    {
        if (null === $request) {
            return null;
        }
        $label = (string) $request['label'];
        if (str_ends_with($label, self::TO_THE_ASKED) && $viewer !== $request['seat']) {
            $bare = substr($label, 0, -\strlen(self::TO_THE_ASKED));
            $request['label'] = null === $viewer ? $bare : $bare . self::TO_THE_OTHER;
        }
        $attack = $state->attack;
        if (RequestKind::React->value !== $request['kind'] || null === $attack) {
            return $request;
        }
        $target = $attack->target ?? Designation::gigArea(1 - (int) $state->activeSeat);
        $name = static fn (string $id): string => self::name($state, $id, $corpus);

        return [
            ...$request,
            'attack' => ['attacker' => $attack->attacker, 'target' => $target],
            'question' => sprintf(
                '%s attaque %s. Réagir ?',
                $name($attack->attacker),
                null === $attack->target ? 'le Gig area' : $name($attack->target),
            ),
        ];
    }

    /** The printed name of the card `$id` of a field (5.9: public), its identity when the state has none. */
    private static function name(GameState $state, string $id, TrackedPrintedCorpus $corpus): string
    {
        foreach ($state->seats as $seat) {
            $card = Board::card($seat, ZoneKind::Field, $id);
            if (null !== $card) {
                return $corpus->card($card->card)->name;
            }
        }

        return $id;
    }
}
