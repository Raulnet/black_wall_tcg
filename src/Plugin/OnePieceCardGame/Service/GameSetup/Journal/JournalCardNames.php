<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The hole `{cardname}` of the journal (one-piece E5/4.10) — the name of a card in the language served, filled at every
 * reading and never stored, as `{subject}` is (ADR 0374).
 *
 * <a id="cardname"></a>
 * **A line that names a card carries its NUMBER** (`params.number`), which says the card in every language; the
 * reading adds `params.cardname`, the name of that number in the language served: `CardOnePiece::$name` in French,
 * `$englishName` in English — the other when that one is missing, the number itself when the game has neither. The
 * printing read is the base one (`originId = cardNumber`, ADR 0191), in the game of the session only. The board's JS
 * receives the hole filled, like `{subject}`, and composes nothing (ADR 0360).
 */
final readonly class JournalCardNames
{
    /** The hole a template fills with the name, and the param the line carries for it. */
    public const string HOLE = 'cardname';
    public const string NUMBER = 'number';

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param list<JournalEntry> $lines
     *
     * @return list<JournalEntry> the same lines, `cardname` added to each that carries a number
     */
    public function named(Game $game, array $lines, string $locale): array
    {
        $numbers = [];
        foreach ($lines as $line) {
            if (isset($line->params[self::NUMBER])) {
                $numbers[] = (string) $line->params[self::NUMBER];
            }
        }
        if ([] === $numbers) {
            return $lines;
        }
        $names = $this->names($game, array_values(array_unique($numbers)));

        return array_map(static function (JournalEntry $line) use ($names, $locale): JournalEntry {
            if (!isset($line->params[self::NUMBER])) {
                return $line;
            }
            $number = (string) $line->params[self::NUMBER];
            [$french, $english] = $names[$number] ?? [null, null];
            $params = [...$line->params, self::HOLE => self::pick($french, $english, $locale) ?? $number];

            return new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, $params);
        }, $lines);
    }

    /** The name in `$locale` — French for `fr…`, English otherwise —, else the other, else null. */
    public static function pick(?string $french, ?string $english, string $locale): ?string
    {
        [$french, $english] = ['' === $french ? null : $french, '' === $english ? null : $english];

        return str_starts_with($locale, 'fr') ? $french ?? $english : $english ?? $french;
    }

    /**
     * @param list<string> $numbers
     *
     * @return array<string, array{string|null, string|null}> by number, its French then its English name
     */
    private function names(Game $game, array $numbers): array
    {
        /** @var list<CardOnePiece> $cards */
        $cards = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(CardOnePiece::class, 'c')
            ->where('c.game = :game')
            ->andWhere('c.cardNumber IN (:numbers)')
            ->andWhere('c.originId = c.cardNumber')
            ->setParameter('game', $game)
            ->setParameter('numbers', $numbers)
            ->getQuery()
            ->getResult();
        $names = [];
        foreach ($cards as $card) {
            $names[(string) $card->getCardNumber()] = [$card->getName(), $card->getEnglishName()];
        }

        return $names;
    }
}
