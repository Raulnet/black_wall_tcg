<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckImport;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InvalidDeckListException;
use App\Repository\DeckRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Turns the plain-text deck lists of `Resources/Decks/*.txt` into `Deck` + `DeckCard`
 * rows for the Riftbound game. The decks are created without an owner: they are the
 * preconstructed lists shipped with the sets, usable as AI decks.
 *
 * Idempotent: a deck is matched by (game, name), its lines are updated in place and the
 * ones that left the file are dropped. The importer never flushes — the caller owns the
 * transaction boundary, exactly like `RiftboundCardImporter`.
 */
final class RiftboundDeckImporter
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DeckRepository $deckRepository,
        private readonly RiftboundDeckListParser $parser,
        private readonly RiftboundDeckCardResolver $resolver,
    ) {
    }

    /**
     * @param list<string>            $paths      deck list files
     * @param (callable(): void)|null $onProgress called once per file, for the CLI
     */
    public function import(array $paths, Game $game, ?callable $onProgress = null): RiftboundDeckImportReport
    {
        $this->resolver->prime($game);
        $report = new RiftboundDeckImportReport();

        foreach ($paths as $path) {
            if ($onProgress !== null) {
                $onProgress();
            }

            $name = $this->parser->deckNameFromPath($path);

            try {
                $lines = $this->parser->parse($this->read($path));
            } catch (InvalidDeckListException $exception) {
                $report->failures[] = ['deck' => $name, 'message' => $exception->getMessage()];

                continue;
            }

            $this->importDeck($name, $lines, $game, $report);
        }

        return $report;
    }

    /**
     * @param list<array{quantity: int, name: string, section: string}> $lines
     */
    private function importDeck(string $name, array $lines, Game $game, RiftboundDeckImportReport $report): void
    {
        // `imported => true` is part of the match, not just of the insert: without it, a
        // player who names a deck after a preconstructed one would have it rewritten from
        // the file on the next `make db`, silently and with nothing in the diff.
        $deck = $this->deckRepository->findOneBy(['game' => $game, 'name' => $name, 'imported' => true]);
        if ($deck === null) {
            $deck = new Deck();
            $deck->setName($name);
            $deck->setGame($game);
            $deck->setImported(true);
            $this->entityManager->persist($deck);
            $report->decksCreated++;
        } else {
            $report->decksUpdated++;
        }

        $this->syncDeckCards($deck, $this->resolveLines($name, $lines, $report), $report);
    }

    /**
     * Resolves every line to a card and merges the duplicates of a same (card, section)
     * pair — the schema holds one row per pair, so two lines have to become one quantity.
     *
     * @param list<array{quantity: int, name: string, section: string}> $lines
     * @return array<string, array{card: CardRiftbound, section: string, quantity: int}>
     */
    private function resolveLines(string $deckName, array $lines, RiftboundDeckImportReport $report): array
    {
        $resolved = [];
        foreach ($lines as $line) {
            $card = $this->resolver->resolve($line['name']);
            if ($card === null) {
                $report->unresolved[] = [
                    'deck' => $deckName,
                    'section' => $line['section'],
                    'name' => $line['name'],
                    'quantity' => $line['quantity'],
                ];

                continue;
            }

            $key = $card->getId() . '|' . $line['section'];
            $resolved[$key] ??= ['card' => $card, 'section' => $line['section'], 'quantity' => 0];
            $resolved[$key]['quantity'] += $line['quantity'];
        }

        return $resolved;
    }

    /**
     * @param array<string, array{card: CardRiftbound, section: string, quantity: int}> $wanted
     */
    private function syncDeckCards(Deck $deck, array $wanted, RiftboundDeckImportReport $report): void
    {
        $existing = [];
        foreach ($deck->getDeckCards() as $deckCard) {
            $existing[$deckCard->getCard()?->getId() . '|' . $deckCard->getSection()] = $deckCard;
        }

        foreach ($wanted as $key => $line) {
            $deckCard = $existing[$key] ?? null;
            if ($deckCard === null) {
                $deckCard = new DeckCard();
                $deckCard->setCard($line['card']);
                $deckCard->setSection($line['section']);
                $deck->addDeckCard($deckCard);
                $report->linesCreated++;
            } else {
                $report->linesUpdated++;
            }

            $deckCard->setQuantity($line['quantity']);
        }

        foreach ($existing as $key => $deckCard) {
            if (!isset($wanted[$key])) {
                $this->reportPrintingChange($deck, $deckCard, $wanted, $report);
                $deck->removeDeckCard($deckCard);
                $report->linesRemoved++;
            }
        }
    }

    /**
     * A line dropped while a line of the SAME name and section is kept is a printing that changed
     * (`RiftboundDeckCardResolver#une-impression-par-nom`): rules 132.1 and 132.3 make it the same
     * card, but its instance ids and its CardAst artifact are per printing — so it is reported,
     * never silent.
     *
     * @param array<string, array{card: CardRiftbound, section: string, quantity: int}> $wanted
     */
    private function reportPrintingChange(Deck $deck, DeckCard $dropped, array $wanted, RiftboundDeckImportReport $report): void
    {
        $name = (string) $dropped->getCard()?->getName();
        foreach ($wanted as $line) {
            if ($line['section'] === $dropped->getSection() && $line['card']->getName() === $name) {
                $report->printingsChanged[] = [
                    'deck' => (string) $deck->getName(),
                    'name' => $name,
                    'from' => (string) $dropped->getCard()?->getOriginId(),
                    'to' => (string) $line['card']->getOriginId(),
                ];
            }
        }
    }

    private function read(string $path): string
    {
        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new InvalidDeckListException(sprintf('Deck list not readable: %s', $path));
        }

        return $contents;
    }
}
