<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Deck\Playbook\PlaybookRefusal;
use App\Core\Deck\Playbook\PlaybookRefused;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;

/**
 * The book as its files hold it (cyberpunk E17/4.2), read one file at a time and never served when a playbook or the
 * index of the plays was not derived from the library beside it. It reads neither the database nor the engine.
 *
 * @phpstan-import-type Index from PlayIndex
 */
final readonly class BookReader
{
    private const string DERIVE = '`make cyberpunk-playbook-derive`';

    public function __construct(private BookFiles $files, private CyberpunkCampaignLists $lists)
    {
    }

    /**
     * @return array<string, mixed>
     *
     * @throws PlaybookRefused no book is written, or it cannot be read
     */
    public function library(): array
    {
        return $this->read(BookFiles::LIBRARY, [PlayLibrary::FORMAT]) ?? throw new PlaybookRefused(
            PlaybookRefusal::NoBook,
            \sprintf('Aucun livre n\'est écrit : %s l\'écrit, depuis des campagnes stockées.', self::DERIVE),
        );
    }

    /**
     * @return Index what {@see PlayPools} answers from
     *
     * @throws PlaybookRefused no book is written, or its index is not there, cannot be read or is of another library
     */
    public function index(): array
    {
        $library = $this->library()['fingerprint'];
        /** @var Index|null $index */
        $index = $this->read(BookFiles::INDEX, [PlayIndex::FORMAT]);
        if (null === $index || $library !== $index['library']) {
            throw new PlaybookRefused(PlaybookRefusal::InconsistentBook, \sprintf(
                '%s %s : `make cyberpunk-playbook-derive ARGS=--index` l\'écrit de cette bibliothèque, sans campagne.',
                BookFiles::INDEX,
                null === $index ? 'n\'est pas écrit' : 'ne sort pas de la bibliothèque écrite',
            ));
        }

        return $index;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws PlaybookRefused
     */
    public function playbook(string $list): array
    {
        if (!\in_array($list, $this->lists->names(), true)) {
            throw new PlaybookRefused(
                PlaybookRefusal::UnknownList,
                \sprintf('Aucune liste « %s » sous Resources/Decks/.', $list),
            );
        }
        $playbook = $this->read(BookFiles::playbook($list), PlaybookFormat::READ) ?? throw new PlaybookRefused(
            PlaybookRefusal::NoPlaybook,
            \sprintf('La liste « %s » n\'a pas de playbook : aucune campagne du livre ne l\'étudie.', $list),
        );
        // The library is let go at once: only what it is matters here.
        $this->together($playbook, $this->read(BookFiles::LIBRARY, [PlayLibrary::FORMAT])['fingerprint'] ?? null);

        return $playbook;
    }

    /**
     * Every playbook there is, one at a time, so that they are never all in memory.
     *
     * @param array<string, mixed> $library
     *
     * @return iterable<array<string, mixed>>
     *
     * @throws PlaybookRefused at the first that is not of this library
     */
    public function playbooks(array $library): iterable
    {
        foreach ($this->files->playbooks() as $file) {
            $playbook = $this->read($file, PlaybookFormat::READ);
            if (null !== $playbook) {
                $this->together($playbook, $library['fingerprint']);
                yield $playbook;
            }
        }
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @throws PlaybookRefused
     */
    private function together(array $playbook, ?string $fingerprint): void
    {
        if ($playbook['library'] !== $fingerprint) {
            throw new PlaybookRefused(PlaybookRefusal::InconsistentBook, \sprintf(
                'Le playbook de `%s` ne sort pas de la bibliothèque écrite : %s les redérive ensemble.',
                $playbook['deck']['list'],
                self::DERIVE,
            ));
        }
    }

    /**
     * @param non-empty-list<string> $formats the versions it may be of
     *
     * @return array<string, mixed>|null `null` when the file is not there
     *
     * @throws PlaybookRefused it is not JSON, or of another format
     */
    private function read(string $file, array $formats): ?array
    {
        $text = $this->files->text($file);
        if (null === $text) {
            return null;
        }
        $read = json_decode($text, true);
        if (!\is_array($read) || !\in_array($read['format'] ?? null, $formats, true)) {
            throw new PlaybookRefused(PlaybookRefusal::InconsistentBook, \sprintf(
                '%s ne se lit pas : ce n\'est pas du JSON au format `%s`. %s le réécrit.',
                $file,
                implode('`, `', $formats),
                self::DERIVE,
            ));
        }

        return $read;
    }
}
