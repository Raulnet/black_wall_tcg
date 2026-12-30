<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Deck\Playbook\PlaybookRefused;

/**
 * The index of the plays from the library on the disk (cyberpunk E18/2.4, `document/playbook/README.md#deriver`): the
 * one file of the book that asks no campaign, so neither a database. {@see StoredBook} derives it with the others.
 */
final readonly class WrittenIndex
{
    public function __construct(private BookReader $book, private DiscardedPlaysFile $discarded)
    {
    }

    /**
     * @return non-empty-array<string, string> its text, by its file
     *
     * @throws PlaybookRefused           no library is written, or it cannot be read
     * @throws \InvalidArgumentException the plays set aside cannot be read, or changed since that library
     */
    public function texts(): array
    {
        $library = $this->book->library();
        if (!$this->discarded->read()->areIn($library)) {
            throw new \InvalidArgumentException(\sprintf(
                'La bibliothèque écrite ne porte pas les plays écartés de `%s` : '
                .'`make cyberpunk-playbook-derive` la redérive, et l\'index avec elle.',
                DiscardedPlaysFile::FILE,
            ));
        }

        return [BookFiles::INDEX => PlayIndex::text(PlayIndex::of($library))];
    }
}
