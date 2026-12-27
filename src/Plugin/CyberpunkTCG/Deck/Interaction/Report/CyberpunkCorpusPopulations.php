<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Report;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationAsts;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;

/**
 * The tracked corpus and the tracked deck lists as analysis populations, WITHOUT a database — cyberpunk E5/2.9, for
 * `cyberpunk:interactions:report`. Each card of `Cards/cards.json` is read once, its CardAst compiled in memory
 * ({@see CyberpunkPopulationAsts}, ADR 0584); a list of `Resources/Decks/` names its cards by display name
 * (`Name: Subtitle`, compared without case, as the deck import does), its Legends and main deck read, its sideboard
 * not (ADR 0592). A name the corpus does not know is refused, never skipped.
 */
final class CyberpunkCorpusPopulations
{
    private const string DECKS = 'src/Plugin/CyberpunkTCG/Resources/Decks';

    /** @var array<string, CyberpunkPopulationCard>|null source card id => card, one copy */
    private ?array $cards = null;

    /** @var array<string, string> lower-cased display name => source card id */
    private array $names = [];

    /** @var array<string, string> source card id => slug, the key of a card in the engine */
    private array $slugs = [];

    public function __construct(private readonly string $projectDir)
    {
    }

    /** @return array<string, CyberpunkPopulationCard> every card of the corpus, one copy, by source id */
    public function cards(): array
    {
        if (null === $this->cards) {
            $this->cards = $this->read();
        }

        return $this->cards;
    }

    /**
     * The cards a deck list plays — its Legends and its main deck —, by slug. A name the corpus does not know is left out:
     * the reader that refuses a list says so better.
     *
     * @return array<string, CyberpunkPopulationCard>
     */
    public function played(string $list): array
    {
        $cards = $this->cards();
        $played = [];
        foreach ((new CyberpunkDeckListParser())->parse($list)->lines as $line) {
            $cardId = $this->names[mb_strtolower($line->displayName())] ?? null;
            if (null !== $cardId && CyberpunkDeckSection::Sideboard !== $line->section) {
                $played[$this->slugs[$cardId]] = $cards[$cardId];
            }
        }

        return $played;
    }

    /** @return array<string, CyberpunkPopulationCard> every card of the corpus, one copy, by slug */
    public function bySlug(): array
    {
        $cards = $this->cards();

        return array_combine(array_map(fn (string $id): string => $this->slugs[$id], array_keys($cards)), $cards);
    }

    /** @return array<string, string> slug => the list file, every tracked deck list in name order */
    public function lists(): array
    {
        $lists = [];
        foreach (glob($this->projectDir.'/'.self::DECKS.'/*.txt') ?: [] as $path) {
            $lists[basename($path, '.txt')] = $path;
        }
        ksort($lists);

        return $lists;
    }

    /** The population of one deck list: its Legends and its main deck, each card's copies summed. */
    public function deck(string $path): CyberpunkDeckPopulation
    {
        $cards = $this->cards();
        $list = (new CyberpunkDeckListParser())->parse((string) file_get_contents($path));
        $sections = [CyberpunkDeckSection::Legends->value => [], CyberpunkDeckSection::Main->value => []];
        foreach ($list->lines as $line) {
            if (!isset($sections[$line->section->value])) {
                continue;
            }
            $cardId = $this->names[mb_strtolower($line->displayName())] ?? null;
            if (null === $cardId) {
                throw new \RuntimeException(\sprintf(
                    '« %s » (%s) n\'est pas dans le corpus suivi.',
                    $line->displayName(),
                    $path,
                ));
            }
            $section = $line->section->value;
            $sections[$section][$cardId] = ($sections[$section][$cardId] ?? 0) + $line->quantity;
        }
        $population = [];
        foreach ($sections as $section => $copies) {
            foreach ($copies as $cardId => $quantity) {
                $population[$section][] = self::withCopies($cards[$cardId], $quantity);
            }
        }

        return new CyberpunkDeckPopulation(
            $population[CyberpunkDeckSection::Legends->value] ?? [],
            $population[CyberpunkDeckSection::Main->value] ?? [],
        );
    }

    /** @return array<string, CyberpunkPopulationCard> */
    private function read(): array
    {
        $corpus = json_decode(
            (string) file_get_contents($this->projectDir.'/'.CyberpunkGame::CORPUS_PATH),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        $entries = \is_array($corpus) && \is_array($corpus['cards'] ?? null) ? $corpus['cards'] : [];
        $asts = (new CyberpunkPopulationAsts($this->projectDir))->compile(array_column($entries, 'id'));
        $cards = [];
        foreach ($entries as $entry) {
            $cardId = (string) $entry['id'];
            $this->names[mb_strtolower((string) $entry['display_name'])] = $cardId;
            $this->slugs[$cardId] = (string) $entry['slug'];
            $cards[$cardId] = new CyberpunkPopulationCard(
                $cardId,
                (string) $entry['display_name'],
                1,
                (string) $entry['card_type'],
                CyberpunkColor::tryFrom((string) ($entry['color'] ?? '')),
                \is_int($entry['cost'] ?? null) ? $entry['cost'] : null,
                \is_int($entry['power'] ?? null) ? $entry['power'] : null,
                \is_int($entry['ram'] ?? null) ? $entry['ram'] : null,
                true === ($entry['is_eddiable'] ?? null),
                $asts[$cardId],
                self::tags($entry['classifications'] ?? null),
            );
        }

        return $cards;
    }

    /** @return list<string> */
    private static function tags(mixed $classifications): array
    {
        return \is_array($classifications) ? array_values(array_map('strval', $classifications)) : [];
    }

    private static function withCopies(CyberpunkPopulationCard $card, int $copies): CyberpunkPopulationCard
    {
        return new CyberpunkPopulationCard(
            $card->cardId,
            $card->name,
            $copies,
            $card->type,
            $card->color,
            $card->cost,
            $card->power,
            $card->ram,
            $card->sellTag,
            $card->ast,
            $card->tags,
        );
    }
}
