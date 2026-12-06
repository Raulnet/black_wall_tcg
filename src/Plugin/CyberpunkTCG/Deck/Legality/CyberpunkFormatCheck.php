<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Legality;

use App\Core\Card\Legality\BannedCards;
use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Card\Legality\FormatLegality;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;

/**
 * Rule 7.3.6 — « All cards must be legal according to the current regulations for the game format » — cyberpunk
 * E4/3.1 and E4/3.7, the format `standard` by default (ADR 0563). Every section is read: 7.3.6 says « All cards ».
 *
 * **Two lists say a card not legal, and either one refuses it** (ADR 0568):
 *
 * - **the source's `legalities`** (`CardCyberpunk::$legalities`, derived by the card import from the corpus): `legal`
 *   passes, `not-legal` fails and is accused;
 * - **the list curated by hand**, read by the Core's {@see CardLegalityResolver} for the deck's game and this format —
 *   the `card_legality` rows of the format, or the `Card::$banned` flag when the format has none: a banned card fails;
 *   a restricted card fails when the deck holds more copies of it than the list allows, every section counted. No
 *   importer writes that list; this line only reads it. The comparison is made on the card the deck holds, its
 *   default printing (ADR 0563).
 *
 * The label says where each refusal comes from. A card the source says nothing of for this format — its legalities
 * never derived, the format absent from them, or a value other than the two — makes the line OPEN and is counted,
 * never passed: a format the source does not know (`--format=vintage`) is not « every card legal ». A deck without a
 * game (built in memory) has no curated list to read.
 */
final readonly class CyberpunkFormatCheck
{
    public const string RULE = '7.3.6';

    /** The format the checklist reads when the caller names none (ADR 0563 : « standard par default »). */
    public const string DEFAULT_FORMAT = 'standard';

    public const string LEGAL = 'legal';

    public const string NOT_LEGAL = 'not-legal';

    public function __construct(private CardLegalityResolver $resolver)
    {
    }

    public function check(CyberpunkDeckPiles $piles, ?string $format, ?Game $game = null): LegalityCheck
    {
        $format ??= self::DEFAULT_FORMAT;
        $illegal = [];
        $unknown = 0;
        foreach ($piles->all() as $line) {
            $value = $line['card']->getLegalities()[$format] ?? null;
            if (self::NOT_LEGAL === $value) {
                $illegal[(int) $line['card']->getId()] = (string) $line['card']->getName();
            } elseif (self::LEGAL !== $value) {
                $unknown += $line['quantity'];
            }
        }
        $curated = null === $game ? [] : $this->curated($piles, $this->resolver->forFormat($game, $format));
        $accused = array_values(array_unique([...array_keys($illegal), ...array_keys($curated)]));
        $status = match (true) {
            [] !== $accused => LegalityCheck::FAIL,
            $unknown > 0 => LegalityCheck::OPEN,
            default => LegalityCheck::PASS,
        };

        return new LegalityCheck(
            $this->label($format, $illegal, $curated, $unknown),
            $status,
            self::RULE,
            $accused,
            'formatLegality',
            \count($accused),
            0,
        );
    }

    /**
     * What the hand-curated list refuses: a banned card, a restricted card held beyond its copies.
     *
     * @return array<int, string> card id => the reason, worded for the label
     */
    private function curated(CyberpunkDeckPiles $piles, FormatLegality $legality): array
    {
        $where = BannedCards::SOURCE_FLAG === $legality->banned->source
            ? 'drapeau banned'
            : 'card_legality '.$legality->banned->format;
        $held = [];
        foreach ($piles->all() as $line) {
            $id = (int) $line['card']->getId();
            $held[$id] = ['card' => $line['card'], 'copies' => ($held[$id]['copies'] ?? 0) + $line['quantity']];
        }
        $refused = [];
        foreach ($held as $id => ['card' => $card, 'copies' => $copies]) {
            $allowed = $legality->copiesAllowed($card);
            if ($legality->banned->isBanned($card)) {
                $refused[$id] = sprintf('%s (interdite, %s)', $card->getName(), $where);
            } elseif (null !== $allowed && $copies > $allowed) {
                $refused[$id] = sprintf(
                    '%s (restreinte à %d, %d au deck, %s)',
                    $card->getName(),
                    $allowed,
                    $copies,
                    $where,
                );
            }
        }

        return $refused;
    }

    /**
     * @param array<int, string> $illegal
     * @param array<int, string> $curated
     */
    private function label(string $format, array $illegal, array $curated, int $unknown): string
    {
        $what = [];
        if ([] !== $illegal) {
            $what[] = 'non légale(s) selon la source du corpus : '.implode(', ', array_values(array_unique($illegal)));
        }
        if ([] !== $curated) {
            $what[] = 'refusée(s) par la liste saisie à la main : '.implode(', ', $curated);
        }
        if ($unknown > 0) {
            $what[] = sprintf('%d carte(s) dont la source ne dit pas la légalité dans ce format', $unknown);
        }

        return sprintf(
            'Format %s (source du corpus et liste saisie à la main) : %s',
            $format,
            [] === $what ? 'aucune carte non légale' : implode(' ; ', $what),
        );
    }
}
