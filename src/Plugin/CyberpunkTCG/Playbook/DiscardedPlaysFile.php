<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\NamedPlays;

/**
 * `Resources/Plays/discarded.json`, the only file of the book a person writes (cyberpunk E17/3.3,
 * `document/playbook/README.md#ecarter`). Whatever is wrong in it stops the reading, and each fault seen is named: a mistake
 * that passed would leave in the book a play its author believes set aside. Whether the library has each play is asked
 * when it is derived ({@see DiscardedPlays::applied()}).
 *
 * @phpstan-import-type Entry from DiscardedPlays
 */
final readonly class DiscardedPlaysFile
{
    public const string FILE = 'src/Plugin/CyberpunkTCG/Resources/Plays/discarded.json';

    private const string SCHEMA = __DIR__.'/../Resources/Schema/DiscardedPlays.schema.json';

    public function __construct(
        private string $projectDir,
        private CyberpunkCampaignLists $lists,
        private DeckAccess $access,
    ) {
    }

    /** @throws \InvalidArgumentException it is missing, or {@see parsed()} */
    public function read(): DiscardedPlays
    {
        $file = $this->projectDir.'/'.self::FILE;

        return $this->parsed(is_file($file) ? (string) file_get_contents($file) : throw new \InvalidArgumentException(
            \sprintf('Le fichier des plays écartés manque : %s. Sans écart, il porte une liste vide.', self::FILE),
        ));
    }

    /** @throws \InvalidArgumentException everything that is wrong in it, by its path */
    public function parsed(string $json): DiscardedPlays
    {
        try {
            $document = json_decode($json, true, 32, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $unreadable) {
            throw self::refused(['ce n\'est pas du JSON : '.$unreadable->getMessage()], $unreadable);
        }
        $faults = CyberpunkJsonSchema::validate(
            $document,
            json_decode((string) file_get_contents(self::SCHEMA), true, 512, \JSON_THROW_ON_ERROR),
        );
        if (self::written($json) !== self::keys($document)) {
            $faults[] = 'une clef y est écrite deux fois dans le même objet, et la première se perdrait';
        }
        if ([] !== $faults) {
            // The schema has one `anyOf`, and the validator does not say what it wanted.
            throw self::refused(str_replace('aucune branche de anyOf ne valide', 'ni `"all"`, ni des noms de listes', $faults));
        }
        /** @var array{discarded: list<Entry>} $document */
        $faults = iterator_to_array($this->faults($document['discarded']), false);

        return [] === $faults ? DiscardedPlays::of($document['discarded']) : throw self::refused($faults);
    }

    /**
     * @param list<Entry> $entries
     *
     * @return iterable<string>
     */
    private function faults(array $entries): iterable
    {
        $said = [];
        foreach ($entries as $rank => $entry) {
            $path = \sprintf('$.discarded[%d]', $rank);
            $fault = 1 === \count($entry['cards'])
                ? ([] === $entry['links'] ? null : 'un counter d\'une seule carte n\'a aucun lien')
                : NamedPlays::fault($entry);
            if (null !== $fault) {
                yield $path.'.links : '.$fault;
            }
            $name = ComboLinks::name(['links' => ComboLinks::sorted($entry['links'])] + $entry);
            $lists = DiscardedPlays::EVERY_DECK === $entry['lists'] ? [DiscardedPlays::EVERY_DECK] : $entry['lists'];
            foreach ($said[$name] ?? [] as [$before, $scope]) {
                if (\in_array(DiscardedPlays::EVERY_DECK, [...$scope, ...$lists], true) || [] !== array_intersect($scope, $lists)) {
                    yield \sprintf('%s : `$.discarded[%d]` écarte déjà ce play, pour `%s`', $path, $before, implode('`, `', $scope));
                }
            }
            $said[$name][] = [$rank, $lists];
            if (DiscardedPlays::EVERY_DECK !== $entry['lists']) {
                yield from $this->strangers($entry['cards'], $entry['lists'], $path.'.lists');
            }
        }
    }

    /** How many keys the text has, a string followed by a colon being one. */
    private static function written(string $json): int
    {
        preg_match_all('/"(?:[^"\\\\]|\\\\.)*+"(\s*:)?/', $json, $strings);

        return \count(array_filter($strings[1]));
    }

    /** How many keys were read: fewer than {@see written()}, one was there twice and the last won. */
    private static function keys(mixed $of): int
    {
        return !\is_array($of) ? 0 : (array_is_list($of) ? 0 : \count($of)) + array_sum(array_map(self::keys(...), $of));
    }

    /**
     * @param list<string> $cards
     * @param list<string> $lists
     *
     * @return iterable<string> the lists that do not exist, or that cannot play these cards
     */
    private function strangers(array $cards, array $lists, string $path): iterable
    {
        foreach ($lists as $rank => $list) {
            try {
                $missing = $this->access->missing($cards, $this->lists->read($list)['list']);
            } catch (\InvalidArgumentException $unreadable) {
                yield \sprintf('%s[%d] : %s', $path, $rank, $unreadable->getMessage());

                continue;
            }
            if ([] !== $missing) {
                yield \sprintf('%s[%d] : la liste « %s » n\'y a pas accès, il lui manque %s', $path, $rank, $list, implode(', ', $missing));
            }
        }
    }

    /** @param list<string> $faults */
    private static function refused(array $faults, ?\Throwable $previous = null): \InvalidArgumentException
    {
        return new \InvalidArgumentException(
            \sprintf("Le fichier des plays écartés (%s) ne se lit pas :\n- %s", self::FILE, implode("\n- ", $faults)),
            previous: $previous,
        );
    }
}
