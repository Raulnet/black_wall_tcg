<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkMainGroups;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkDeckPiles;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkRamCheck;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Repository\DeckCardRepository;

/**
 * A Cyberpunk deck → {@see CyberpunkDeckState}, the state the builder's screen receives — cyberpunk E4/3.5 (path B
 * of E4/0.1, ADR 0564).
 *
 * It reads the rows by section as the deck page does (`DeckCardRepository::findByDeckGroupedBySection`), groups the
 * main deck by type as that page does ({@see CyberpunkMainGroups}), reads the RAM Limits the 7.3.4 line compares to
 * ({@see CyberpunkRamCheck::limits()}) and runs the checklist ({@see CyberpunkDeckLegality}) once; a line is marked
 * `failing` when a `FAIL` check accuses its card. It judges nothing itself and writes nothing.
 *
 * **The version** ({@see self::version()}) is a hash of the deck's id, revision, name and composition: a mutation
 * moves the revision (`Deck::touch()`, E4/3.4), and an import that rewrites the rows without touching the deck still
 * changes the composition — either moves the version; reading twice does not.
 */
final readonly class CyberpunkDeckSerializer
{
    public function __construct(
        private DeckCardRepository $deckCards,
        private CyberpunkDeckLegality $legality,
        private CyberpunkRamCheck $ramCheck,
    ) {
    }

    /** `$format` is the format the checklist reads, `standard` when null (ADR 0563). */
    public function serialize(Deck $deck, ?string $format = null): CyberpunkDeckState
    {
        return $this->ofSections($deck, $this->deckCards->findByDeckGroupedBySection($deck), $format);
    }

    /**
     * The same, on rows already read.
     *
     * @param array<string, DeckCard[]> $sections
     */
    public function ofSections(Deck $deck, array $sections, ?string $format = null): CyberpunkDeckState
    {
        $checks = array_values($this->legality->checks($deck, $sections, $format));
        $failing = [];
        foreach ($checks as $check) {
            if (LegalityCheck::FAIL === $check->status) {
                $failing = [...$failing, ...array_map('intval', $check->cardIds)];
            }
        }
        $line = static fn (DeckCard $row): array => self::line($row, $failing);

        return new CyberpunkDeckState(
            $deck->getId(),
            (string) $deck->getName(),
            $deck->getRevision(),
            self::version($deck, $sections),
            $format,
            array_values(array_map($line, $sections[CyberpunkDeckSection::Legends->value] ?? [])),
            array_map(static fn (array $group): array => [
                'heading' => $group['heading'],
                'lines' => array_map($line, $group['lines']),
            ], CyberpunkMainGroups::of($sections[CyberpunkDeckSection::Main->value] ?? [])),
            array_values(array_map($line, $sections[CyberpunkDeckSection::Sideboard->value] ?? [])),
            $this->ramCheck->limits(CyberpunkDeckPiles::of($sections)),
            $checks,
        );
    }

    /**
     * The `ETag` of the state: a quoted hash of the id, the revision, the name and the composition (card, section,
     * quantity, sorted) — `If-Match` compares it as a string.
     *
     * @param array<string, DeckCard[]> $sections
     */
    public static function version(Deck $deck, array $sections): string
    {
        $composition = [];
        foreach ($sections as $section => $rows) {
            foreach ($rows as $row) {
                $composition[] = sprintf('%s|%d|%d', $section, (int) $row->getCard()?->getId(), $row->getQuantity());
            }
        }
        sort($composition);
        $payload = json_encode(
            [$deck->getId(), $deck->getRevision(), $deck->getName(), $composition],
            \JSON_THROW_ON_ERROR,
        );

        return '"'.substr(hash('sha256', $payload), 0, 32).'"';
    }

    /**
     * @param list<int> $failing the card ids a FAIL check accuses
     *
     * @return array<string, mixed>
     */
    private static function line(DeckCard $row, array $failing): array
    {
        $card = $row->getCard();
        $displayName = (string) $card?->getName();
        [$name, $subtitle] = CyberpunkDeckPiles::split($displayName);
        $cyberpunk = $card instanceof CardCyberpunk ? $card : null;

        return [
            'cardId' => (int) $card?->getId(),
            'name' => $name,
            'subtitle' => $subtitle,
            'displayName' => $displayName,
            'type' => $cyberpunk?->getCardType(),
            'color' => $cyberpunk?->getColor(),
            'cost' => $cyberpunk?->getCost(),
            'power' => $cyberpunk?->getPower(),
            'ram' => $cyberpunk?->getRam(),
            'image' => $card?->getImgUrl(),
            'quantity' => $row->getQuantity(),
            'failing' => \in_array((int) $card?->getId(), $failing, true),
        ];
    }
}
