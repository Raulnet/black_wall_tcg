<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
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
 *
 * <a id="les-des-choisis"></a>
 * - **a number asked names the dice it is about** (cyberpunk E9/5.34, 10.31.3): a `choose_number` request also serves
 *   `effect.dice`, the dice already chosen for the instruction whose number is asked — those bound in the effect
 *   resolving under its next place (`Resolution::$done`), each by the designation the offers use (`s0-d4`); `[]` when
 *   none was chosen (« draw up to N »). The Gig an adjustment is about (6.4, kit B11) is so read, never guessed.
 *   Given the offer and the abilities, it also serves `effect.arrivals` for a Gig: the value of the die and the Street
 *   Cred each offer leads to ([`CyberpunkGigArrivals`](CyberpunkGigArrivals.php#l-arrivee), cyberpunk E9/5.34.1).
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
    public static function of(
        ?array $request,
        GameState $state,
        ?int $viewer,
        TrackedPrintedCorpus $corpus,
        ?Offer $offer = null,
        ?Abilities $abilities = null,
    ): ?array {
        if (null === $request) {
            return null;
        }
        $request = self::source($request, $state, $viewer, $abilities);
        $label = (string) $request['label'];
        if (str_ends_with($label, self::TO_THE_ASKED) && $viewer !== $request['seat']) {
            $bare = substr($label, 0, -\strlen(self::TO_THE_ASKED));
            $request['label'] = null === $viewer ? $bare : $bare . self::TO_THE_OTHER;
        }
        if (RequestKind::ChooseNumber->value === $request['kind'] && \is_array($request['effect'] ?? null)) {
            $request['effect']['dice'] = self::chosenDice($state);
            $arrivals = null === $offer || null === $abilities
                ? null : CyberpunkGigArrivals::of($state, $abilities, $offer);
            if (null !== $arrivals) {
                $request['effect']['arrivals'] = $arrivals;
            }

            return $request;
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

    /**
     * <a id="la-source"></a>
     * **The source of the effect asking, as the seat sees it** (cyberpunk E9/5.43): a source gone to an area the seat
     * does not see — a hand, a deck — is served by its [name by place](CyberpunkHiddenCards.php#nom-de-place),
     * `effect.card` `null`, the rule the effects queue follows ([`CyberpunkEffectsView`](CyberpunkEffectsView.php#forme));
     * the seat that sees it (its own hand) reads it as it is. **`effect.text` follows the seat asked** (E9/5.44): the
     * seat asked always reads what it is asked, the instruction's printed words, even once the source has left its
     * sight; the other seat, which does not see the source, reads `null` — those words would say which card it is.
     * `options` keep their text ([`CyberpunkOptionTexts`](CyberpunkOptionTexts.php#les-options)): the seat asked
     * answers by them, and no option of the corpus prints the name of its card.
     *
     * @param array<string, mixed> $request
     *
     * @return array<string, mixed>
     */
    private static function source(array $request, GameState $state, ?int $viewer, ?Abilities $abilities): array
    {
        $source = $request['effect']['source'] ?? null;
        if (null === $viewer || !\is_string($source)) {
            return $request;
        }
        $hidden = CyberpunkHiddenCards::for($state, $viewer, null === $abilities ? [] : Sights::of($state, $abilities));
        if ($hidden->hides($source)) {
            $request['effect']['source'] = $hidden->name($source);
            $request['effect']['card'] = null;
            if ($viewer !== $request['seat']) {
                $request['effect']['text'] = null;
            }
        }

        return $request;
    }

    /** @return list<string> the dice bound so far for the next instruction of the effect resolving, as designated */
    private static function chosenDice(GameState $state): array
    {
        $resolving = $state->effects->resolving;
        if (null === $resolving) {
            return [];
        }
        $dice = [];
        foreach ($resolving->done as $binding) {
            if (str_starts_with($binding->at, $resolving->next . '.')) {
                foreach ($binding->dice as $die) {
                    $dice[] = Designation::die($die);
                }
            }
        }

        return $dice;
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
