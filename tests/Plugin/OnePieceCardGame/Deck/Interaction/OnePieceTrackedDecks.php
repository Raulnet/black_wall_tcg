<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck\Interaction;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationCard;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterFields;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;

/**
 * The tracked corpus (`Cards/cards.normalized.json`), the compiler's ledger, the CardAst artifacts on disk and the
 * deck lists of `Resources/Decks/`, read in memory — one-piece E8/2.1, a test helper and not a class of `src/`.
 *
 * Each number becomes the `CardOnePiece` the importer would write (its validator and its field list, first printing
 * of the number), never a row of a database; a list becomes the `OnePiecePopulation` the analysis measures.
 */
final class OnePieceTrackedDecks
{
    public const string PROJECT = __DIR__ . '/../../../../..';
    private const string PLUGIN = self::PROJECT . '/src/Plugin/OnePieceCardGame';

    /** @var array<string, CardOnePiece>|null */
    private ?array $cards = null;

    /** @var array<string, string>|null */
    private ?array $states = null;

    /** @return list<string> every number of the tracked corpus */
    public function numbers(): array
    {
        return array_keys($this->cards());
    }

    public function card(string $number): CardOnePiece
    {
        return $this->cards()[$number] ?? throw new \OutOfBoundsException($number);
    }

    public function populationCard(string $number): OnePiecePopulationCard
    {
        return OnePiecePopulationCard::of($this->card($number), 1);
    }

    /** The compiler's state of a number: `treated`, `no_text`, `partial`, `unread`, or `absent`. */
    public function state(string $number): string
    {
        if (null === $this->states) {
            $ledger = $this->decode(self::PROJECT . OnePieceCompiledKnowledge::AST_LEDGER);
            $this->states = [];
            foreach ((array) ($ledger['cards'] ?? []) as $line) {
                if (\is_array($line) && isset($line['number'], $line['state'])) {
                    $this->states[(string) $line['number']] = (string) $line['state'];
                }
            }
        }

        return $this->states[$number] ?? 'absent';
    }

    /** @return array<string, mixed>|null the artifact `onepiece:ast:generate` wrote, null without one */
    public function artifact(string $number): ?array
    {
        $file = self::PROJECT . OnePieceCompiledKnowledge::ARTIFACTS . '/' . $number . '.json';

        return is_file($file) ? $this->decode($file) : null;
    }

    public static function artifactsOnDisk(): bool
    {
        return is_dir(self::PROJECT . OnePieceCompiledKnowledge::ARTIFACTS)
            && is_file(self::PROJECT . OnePieceCompiledKnowledge::INDEX);
    }

    /** @return list<string> the files of `Resources/Decks/`, sorted */
    public static function lists(): array
    {
        $files = array_map('basename', glob(self::PLUGIN . '/Resources/Decks/*.txt') ?: []);
        sort($files);

        return $files;
    }

    public function population(string $file): OnePiecePopulation
    {
        return (new OnePieceDeckPopulation())->of($this->deck($file));
    }

    /** A list as the `Deck` the importer would write, its cards those of the tracked corpus — one-piece E8/3.1. */
    public function deck(string $file): Deck
    {
        $parsed = (new OnePieceDeckListParser())->parse((string) file_get_contents(self::PLUGIN . '/Resources/Decks/'
            . $file));
        $deck = (new Deck())->setName($parsed->name)->setGame((new Game())->setName('One Piece')->setSlug('one_piece'));
        foreach ($parsed->quantities() as $number => $quantity) {
            $card = $this->card($number);
            $section = OnePieceCardCategory::Leader === $card->getCategory() ? 'leader' : 'main';
            $deck->addDeckCard((new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section));
        }

        return $deck;
    }

    /** @return array<string, CardOnePiece> */
    private function cards(): array
    {
        if (null !== $this->cards) {
            return $this->cards;
        }
        $document = $this->decode(self::PLUGIN . '/Cards/cards.normalized.json');
        $validator = new OnePieceCardImporterValidator();
        $sets = $validator->sets($document);
        $this->cards = [];
        foreach ((array) $document['cards'] as $entry) {
            $row = $validator->rows($entry, $sets)[0];
            $card = new CardOnePiece();
            $set = (new CardSet())->setOriginId($row->set)->setName($row->set);
            OnePieceCardImporterFields::sync($card, $row, $set, true);
            $this->cards[$row->number] = $card;
        }

        return $this->cards;
    }

    /** @return array<string, mixed> */
    private function decode(string $file): array
    {
        $decoded = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($decoded) ? $decoded : [];
    }
}
