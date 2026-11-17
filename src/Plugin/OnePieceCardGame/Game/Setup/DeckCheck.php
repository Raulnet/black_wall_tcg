<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Deck\Legality\DeckConstructionOverrides;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceCopyLimit;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListLine;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Plugin\OnePieceCardGame\Service\DeckImport\ParsedDeckList;

/**
 * 5.2.1.1 — « Chaque joueur présente le deck qu'il va utiliser [...] ce deck doit suivre les règles de construction du
 * deck décrites en 5.1.2. » A list of `Resources/Decks/` read, then checked; a deck that does not follow is REFUSED
 * with every reason (`DeckRefused`).
 *
 * <a id="ce-qu-il-reprend"></a>
 * **What it reuses of the plugin, and why not the rest.** The list is read by the plugin's own parser
 * (`OnePieceDeckListParser`, pure, no Doctrine); the copy limit of 5.1.2.3 is the plugin's (`OnePieceCopyLimit`, which
 * lifts it for the cards whose text says so). The deck legality of the builder (`OnePieceDeckLegality`, the
 * `DeckLegalityInterface` of the Core) reads Doctrine entities (`CardOnePiece`, `DeckCard`) and cannot run without a
 * database: the counts, the categories and the colours are written again here, over `PrintedCards`, with the SAME
 * readings — a colour shared with the Leader (5.1.2.2), copies counted by card number (5.1.2.3). The other
 * deck-building effects of the tracked list (5.1.2.4, `forbids`, `resizes`) are not applied, as the builder does not
 * apply them; the DON!! deck is ten, never resized.
 *
 * The imports point INTO the plugin from `Game/`, which the Draft guard allows; nothing outside `Game/` names this
 * class.
 */
#[Draft]
final readonly class DeckCheck
{
    /** 5.1.2 — « exactement 1 carte Leader, d'un deck de 50 cartes ». */
    private const int LEADERS = 1;
    private const int DECK_SIZE = 50;

    /** 5.1.2.1 — « des cartes Personnage, des cartes Événement et des cartes Lieu ». */
    private const array DECK_CATEGORIES = [
        OnePieceCardCategory::Character,
        OnePieceCardCategory::Event,
        OnePieceCardCategory::Stage,
    ];

    public function __construct(
        private PrintedCards $cards,
        private OnePieceDeckListParser $parser = new OnePieceDeckListParser(),
        private OnePieceCopyLimit $limit = new OnePieceCopyLimit(new DeckConstructionOverrides()),
    ) {
    }

    public function read(string $text): DeckList
    {
        try {
            $parsed = $this->parser->parse($text);
        } catch (\DomainException $unnamed) {
            throw new DeckRefused('?', [['rule' => '5.2.1.1', 'reason' => $unnamed->getMessage()]]);
        }
        $unread = $this->unread($parsed);
        if ([] !== $unread) {
            throw new DeckRefused($parsed->name, $unread);
        }
        [$leaders, $deck] = $this->split($parsed->lines);
        $reasons = [...$this->counts($leaders, $deck), ...$this->contents($leaders, $deck)];
        if ([] !== $reasons || [] === $leaders) {
            throw new DeckRefused($parsed->name, $reasons);
        }

        return new DeckList($parsed->name, $leaders[0]->cardNumber, self::expand($deck));
    }

    /** @return list<array{rule: string, reason: string}> what the parser refused, and the numbers the corpus lacks */
    private function unread(ParsedDeckList $parsed): array
    {
        $reasons = [];
        foreach ($parsed->report->refusals() as $issue) {
            $reasons[] = ['rule' => '5.2.1.1', 'reason' => sprintf(
                '%s : « %s » (%s)',
                $parsed->form->locus($issue->line),
                $issue->text,
                $issue->kind->value,
            )];
        }
        foreach ($parsed->lines as $line) {
            if (!$this->cards->knows($line->cardNumber)) {
                $reasons[] = self::reason('5.2.1.1', '« %s » : numéro inconnu', $line->cardNumber);
            }
        }

        return $reasons;
    }

    /**
     * @param list<DeckListLine> $lines
     *
     * @return array{0: list<DeckListLine>, 1: list<DeckListLine>} the Leader lines, the deck lines
     */
    private function split(array $lines): array
    {
        $leaders = [];
        $deck = [];
        foreach ($lines as $line) {
            if (OnePieceCardCategory::Leader === $this->cards->card($line->cardNumber)->category) {
                $leaders[] = $line;
            } else {
                $deck[] = $line;
            }
        }

        return [$leaders, $deck];
    }

    /**
     * @param list<DeckListLine> $leaders
     * @param list<DeckListLine> $deck
     *
     * @return list<array{rule: string, reason: string}>
     */
    private function counts(array $leaders, array $deck): array
    {
        $reasons = [];
        if (self::LEADERS !== self::size($leaders)) {
            $reasons[] = self::reason('5.1.2', '%d carte(s) Leader, exactement 1', self::size($leaders));
        }
        if (self::DECK_SIZE !== self::size($deck)) {
            $reasons[] = self::reason('5.1.2', 'un deck de %d cartes, 50 exactement', self::size($deck));
        }

        return $reasons;
    }

    /**
     * @param list<DeckListLine> $leaders
     * @param list<DeckListLine> $deck
     *
     * @return list<array{rule: string, reason: string}>
     */
    private function contents(array $leaders, array $deck): array
    {
        $leader = 1 === count($leaders) ? $this->cards->card($leaders[0]->cardNumber) : null;
        $reasons = [];
        foreach ($deck as $line) {
            $card = $this->cards->card($line->cardNumber);
            if (!in_array($card->category, self::DECK_CATEGORIES, true)) {
                $reasons[] = self::reason('5.1.2.1', '« %s » : catégorie %s', $card->number, $card->category->value);
            }
            if (null !== $leader && !$card->sharesAColourWith($leader)) {
                $reasons[] = self::reason('5.1.2.2', '« %s » : aucune couleur du Leader', $card->number);
            }
            $limit = $this->limit->of($card->number);
            if (null !== $limit && $line->quantity > $limit) {
                $reasons[] = self::reason(
                    '5.1.2.3',
                    '« %s » : %d exemplaires, %d au plus',
                    $card->number,
                    $line->quantity,
                    $limit,
                );
            }
        }

        return $reasons;
    }

    /** @return array{rule: string, reason: string} */
    private static function reason(string $rule, string $format, int|string ...$values): array
    {
        return ['rule' => $rule, 'reason' => sprintf($format, ...$values)];
    }

    /** @param list<DeckListLine> $lines */
    private static function size(array $lines): int
    {
        return array_sum(array_map(static fn (DeckListLine $line): int => $line->quantity, $lines));
    }

    /**
     * @param list<DeckListLine> $lines
     *
     * @return list<string> one number per copy, in list order
     */
    private static function expand(array $lines): array
    {
        $numbers = [];
        foreach ($lines as $line) {
            array_push($numbers, ...array_fill(0, $line->quantity, $line->cardNumber));
        }

        return $numbers;
    }
}
