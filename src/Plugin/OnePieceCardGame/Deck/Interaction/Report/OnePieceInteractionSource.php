<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Report;

use App\Core\Game\Entity\CardSet;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CompleteRun;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationCard;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterFields;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;

/**
 * What `onepiece:interactions:report` reads — one-piece E8/2.2: the tracked corpus (`Cards/cards.normalized.json`),
 * the compiler's tracked ledger, the CardAst artifacts `onepiece:ast:generate` left, and the deck lists of
 * `Resources/Decks/`. No database, no network.
 *
 * Each number becomes the `CardOnePiece` the importer would write (its validator and its field list, first printing
 * of the number), never a row of a database; a list becomes its card numbers and their copies, the Leader included.
 * **Without one complete run of artifacts, or without the ledger, nothing is counted**: {@see self::missing()} says
 * why, and the command exits non-zero rather than print zeros.
 */
final class OnePieceInteractionSource
{
    private const string PLUGIN = '/src/Plugin/OnePieceCardGame';

    /** @var array<string, CardOnePiece>|null */
    private ?array $cards = null;

    /** @var array<string, string>|null */
    private ?array $states = null;

    private ?ArtifactShelf $shelf = null;

    public function __construct(private readonly string $projectDir)
    {
    }

    /** Why nothing can be counted, or null when the artifacts are one complete run and the ledger is there. */
    public function missing(): ?string
    {
        try {
            $this->shelf = ArtifactShelf::open($this->projectDir . OnePieceCompiledKnowledge::ARTIFACTS);
            CompleteRun::assert($this->shelf);
        } catch (\InvalidArgumentException $e) {
            $this->shelf = null;

            return 'artefacts CardAst inutilisables — ' . $e->getMessage();
        }
        if (!is_file($this->projectDir . OnePieceCompiledKnowledge::AST_LEDGER)) {
            return 'registre du compilateur absent : ' . OnePieceCompiledKnowledge::AST_LEDGER;
        }

        return null;
    }

    /** @return list<OnePiecePopulationCard> every number of the tracked corpus, one copy each */
    public function corpus(): array
    {
        return array_values(array_map(
            static fn (CardOnePiece $card): OnePiecePopulationCard => OnePiecePopulationCard::of($card, 1),
            $this->cards(),
        ));
    }

    /** @return array<string, string> slug (the file name without `.txt`) => path, sorted */
    public function lists(): array
    {
        $lists = [];
        foreach (glob($this->projectDir . self::PLUGIN . '/Resources/Decks/*.txt') ?: [] as $path) {
            $lists[basename($path, '.txt')] = $path;
        }
        ksort($lists, \SORT_STRING);

        return $lists;
    }

    /**
     * @return array{name: string, cards: list<OnePiecePopulationCard>} the list's numbers with their copies
     *
     * @throws \DomainException when the list does not read, or names a number the corpus lacks
     */
    public function deck(string $path): array
    {
        $parsed = (new OnePieceDeckListParser())->parse((string) file_get_contents($path));
        if ([] !== $parsed->report->refusals()) {
            throw new \DomainException(basename($path) . ' : la liste ne se lit pas telle quelle.');
        }
        $cards = [];
        foreach ($parsed->quantities() as $number => $copies) {
            $card = $this->cards()[$number]
                ?? throw new \DomainException(basename($path) . " : {$number} est absent du corpus suivi.");
            $cards[] = OnePiecePopulationCard::of($card, $copies);
        }

        return ['name' => $parsed->name, 'cards' => $cards];
    }

    /** The compiler's state of a number: `treated`, `no_text`, `partial`, `unread`, or `absent`. */
    public function state(string $number): string
    {
        if (null === $this->states) {
            $ledger = $this->decode($this->projectDir . OnePieceCompiledKnowledge::AST_LEDGER);
            $this->states = [];
            foreach ((array) ($ledger['cards'] ?? []) as $line) {
                if (\is_array($line) && isset($line['number'], $line['state'])) {
                    $this->states[(string) $line['number']] = (string) $line['state'];
                }
            }
        }

        return $this->states[$number] ?? 'absent';
    }

    /** @return array<string, mixed>|null the artifact of a number, null without one */
    public function artifact(string $number): ?array
    {
        return $this->shelf?->artifact($number);
    }

    /** @return list<string> the forms of `Resources/Dictionary/interactions.json`, in the order of the file */
    public function forms(): array
    {
        $forms = [];
        $dictionary = $this->decode($this->projectDir . OnePieceInteractionVocabulary::PATH);
        foreach ((array) ($dictionary['keys'] ?? []) as $key) {
            if (\is_array($key) && \is_string($key['id'] ?? null)) {
                $forms[] = $key['id'];
            }
        }

        return $forms;
    }

    /** @return array<string, CardOnePiece> */
    private function cards(): array
    {
        if (null !== $this->cards) {
            return $this->cards;
        }
        $document = $this->decode($this->projectDir . self::PLUGIN . '/Cards/cards.normalized.json');
        $validator = new OnePieceCardImporterValidator();
        $sets = $validator->sets($document);
        $this->cards = [];
        foreach ((array) ($document['cards'] ?? []) as $entry) {
            $row = $validator->rows($entry, $sets)[0];
            if (isset($this->cards[$row->number])) {
                continue;
            }
            $card = new CardOnePiece();
            $set = (new CardSet())->setOriginId($row->set)->setName($row->set);
            OnePieceCardImporterFields::sync($card, $row, $set, true);
            $this->cards[$row->number] = $card;
        }
        ksort($this->cards, \SORT_STRING);

        return $this->cards;
    }

    /** @return array<string, mixed> */
    private function decode(string $file): array
    {
        $decoded = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($decoded) ? $decoded : [];
    }
}
