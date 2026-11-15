<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

use App\Core\Card\Legality\BannedCards;
use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Card\Legality\FormatLegality;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;

/**
 * The legality of a format — banned cards, restricted cards (`copies`), forbidden pairs — counted BY CARD NUMBER
 * (one-piece E2/3.1, ADR 0191, ADR 0185).
 *
 * The list comes from `CardLegalityResolver::forFormat()`, whose fallback is kept as it is: a format with no row is
 * answered by the `Card::$banned` flag, nothing restricted and no pair, and the line SAYS so. A row written on one
 * printing holds for every printing of its number, which is why {@see OnePiecePrintings} reads them all.
 *
 * **No rule of the Règles complètes founds this line**: the rulebook names no format, no banlist and no restriction
 * (searched: `format`, `interdit`, `restrein`, `tournoi`), and the tournament rules are not in this repository. A
 * line without a rule is OPEN, never PASS nor FAIL (`LegalityCheck::OPEN`) — the cards a list bans are still NAMED,
 * so the reader sees them without the checklist inventing the number that would found a refusal.
 */
final readonly class OnePieceFormatCheck
{
    public function __construct(
        private CardLegalityResolver $resolver,
        private OnePiecePrintings $printings,
    ) {
    }

    public function check(?Game $game, OnePieceDeckPiles $piles, ?string $format): LegalityCheck
    {
        $legality = $game === null
            ? new FormatLegality(new BannedCards(null, BannedCards::SOURCE_FLAG))
            : $this->resolver->forFormat($game, $format);
        $printings = $this->everyPrinting($game, $piles);
        $numberOf = array_map(static fn (CardOnePiece $card): string => (string) $card->getCardNumber(), $printings);
        $copies = OnePieceDeckPiles::countsByNumber([...$piles->leader, ...$piles->main]);

        $faults = [];
        foreach ($this->banned($legality->banned, $printings) as $number) {
            $faults[$number] = sprintf('%s bannie', $number);
        }
        foreach ($this->restricted($legality, $numberOf) as $number => $allowed) {
            if (($copies[$number] ?? 0) > $allowed) {
                $faults[$number] = sprintf('%s ×%d, restreinte à %d', $number, $copies[$number], $allowed);
            }
        }
        foreach ($this->pairs($legality, $numberOf) as [$one, $two]) {
            $faults[$one . '+' . $two] = sprintf('%s et %s, paire interdite', $one, $two);
        }

        $accused = $this->numbersIn(array_keys($faults));

        return new LegalityCheck(
            $this->label($legality->banned, $faults),
            LegalityCheck::OPEN,
            null,
            OnePieceDeckPiles::idsOfNumbers([...$piles->leader, ...$piles->main], $accused),
            'formatLegality',
            \count($faults),
        );
    }

    /**
     * Every printing of the numbers of the deck, by card id — the deck's own rows included.
     *
     * @return array<int, CardOnePiece>
     */
    private function everyPrinting(?Game $game, OnePieceDeckPiles $piles): array
    {
        $cards = array_column([...$piles->leader, ...$piles->main], 'card');
        if ($game !== null) {
            $cards = [...$cards, ...$this->printings->ofNumbers($game, $piles->numbers())];
        }

        $printings = [];
        foreach ($cards as $card) {
            if ($card->getId() !== null) {
                $printings[$card->getId()] = $card;
            }
        }

        return $printings;
    }

    /**
     * Either source answers per printing — the table by id, the flag by `Card::$banned` — and a number is banned as
     * soon as one of its printings is.
     *
     * @param array<int, CardOnePiece> $printings
     *
     * @return list<string> the numbers of which one printing is banned
     */
    private function banned(BannedCards $banned, array $printings): array
    {
        $numbers = [];
        foreach ($printings as $card) {
            if ($banned->isBanned($card)) {
                $numbers[] = (string) $card->getCardNumber();
            }
        }

        return array_values(array_unique($numbers));
    }

    /**
     * @param array<int, string> $numberOf
     *
     * @return array<string, int> number → copies allowed, the smallest when two printings disagree
     */
    private function restricted(FormatLegality $legality, array $numberOf): array
    {
        $allowed = [];
        foreach ($legality->restricted() as $id => $copies) {
            $number = $numberOf[$id] ?? null;
            if ($number !== null) {
                $allowed[$number] = min($copies, $allowed[$number] ?? $copies);
            }
        }

        return $allowed;
    }

    /**
     * @param array<int, string> $numberOf
     *
     * @return list<array{0: string, 1: string}> the forbidden pairs of two numbers the deck both holds
     */
    private function pairs(FormatLegality $legality, array $numberOf): array
    {
        $pairs = [];
        foreach ($legality->pairs() as [$first, $second]) {
            $one = $numberOf[$first] ?? null;
            $two = $numberOf[$second] ?? null;
            if ($one !== null && $two !== null && $one !== $two) {
                $sorted = [min($one, $two), max($one, $two)];
                $pairs[implode('+', $sorted)] = $sorted;
            }
        }

        return array_values($pairs);
    }

    /**
     * @param array<string, string> $faults
     */
    private function label(BannedCards $banned, array $faults): string
    {
        $where = $banned->isFormatKnown()
            ? sprintf('Format %s', (string) $banned->format)
            : 'Aucun format saisi (repli sur le drapeau Card::$banned)';
        $what = $faults === [] ? 'aucune carte bannie, restreinte ou en paire interdite' : implode(' ; ', $faults);

        return sprintf('%s : %s — aucune règle des Règles complètes ne fonde la légalité de format', $where, $what);
    }

    /**
     * @param list<int|string> $keys fault keys, a number or `one+two`
     *
     * @return list<string>
     */
    private function numbersIn(array $keys): array
    {
        $numbers = [];
        foreach ($keys as $key) {
            array_push($numbers, ...explode('+', (string) $key));
        }

        return array_values(array_unique($numbers));
    }
}
