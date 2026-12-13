<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="un-refus-lisible"></a>
 * **The message of a refusal, readable by the seat refused** — cyberpunk E9/4.4, ADR 0741: the engine's sentence
 * (`ActionVerdict::$reason`, English, kept English) with every card it names by its instance (`s0-m04`, `s1-l2`) or
 * by its slug (`augmented-negotiators`) named for the seat that tried:
 *
 * - **a card the seat sees** ([who sees a card](CyberpunkHiddenCards.php#qui-voit), the cards an effect resolving
 *   shows it included) — by its printed name, « Augmented Negotiators »;
 * - **a card it does not see** — a card of the Rival's hand, of a deck, a face-down Legend or Eddie — « a hidden card
 *   (s1-hand-03) », its [name by place](CyberpunkHiddenCards.php#nom-de-place), the one its masked offer gives it;
 *   a slug no card it sees carries, « a hidden card ». Neither its name nor its identity is ever served.
 *
 * What is not a card stays as written: a die (`s0-d6`), a Gig area (`s1-gig`), an effect (`e4`), a line (`l2`), a
 * seat number. The code and the rule of the refusal do not change; the journal keeps the engine's sentence word for
 * word (`refused_reason`), what its masked reading (E9/4.3) serves of it being that fiche's.
 */
final class CyberpunkRefusalText
{
    /** A card instance (`Setup\GameOrigin`, fiche 2.2): `s{seat}-l{n}` or `s{seat}-m{n}`. */
    private const string INSTANCE = 's[01]-[lm]\d+';

    private const string HIDDEN = 'a hidden card';

    public static function readable(
        string $reason,
        GameState $state,
        int $viewer,
        Abilities $abilities,
        TrackedPrintedCorpus $corpus,
    ): string {
        $hidden = CyberpunkHiddenCards::for($state, $viewer, Sights::of($state, $abilities));
        $slugs = [];
        $seen = [];
        $cards = [];
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cardZones() as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    $cards[$card->id] = $card->card;
                    $slugs[$card->card] = preg_quote($card->card, '/');
                    $seen[$card->card] = ($seen[$card->card] ?? false) || !$hidden->hides($card->id);
                }
            }
        }
        $pattern = '/(?<![\w-])(' . implode('|', [self::INSTANCE, ...array_values($slugs)]) . ')(?![\w-])/u';

        return (string) preg_replace_callback($pattern, static function (array $match) use (
            $cards,
            $seen,
            $hidden,
            $corpus,
        ): string {
            $token = $match[1];
            if (isset($cards[$token])) {
                return $hidden->hides($token)
                    ? sprintf('%s (%s)', self::HIDDEN, $hidden->name($token))
                    : $corpus->card($cards[$token])->name;
            }
            if (isset($seen[$token])) {
                return $seen[$token] ? $corpus->card($token)->name : self::HIDDEN;
            }

            return $token; // an instance pattern no card of the state carries: left as written
        }, $reason);
    }
}
