<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Exception\InvalidPlay;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\UnservablePlay;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * **Le magasin des Plays, et ce qui sert en partie** (task E2/3.2, `docs/tasks/phase-3/E2-chaine-offline/
 * 3.2-playstore.md`) — les fichiers de `Resources/Plays/` (task 1.10), suivis dans git (⚖️ E2-6), lus par
 * {@see PlayReader} (task 2.4) et indexés par `id` + `version`.
 *
 * <a id="lecture"></a>
 * ## Une lecture, au constructeur
 *
 * Le dossier se lit **une fois, au constructeur** : un magasin est la photographie d'un dossier suivi dans git,
 * pas un cache à invalider — un Play qui change est un commit, et un commit relance le processus. Lire au
 * constructeur fait aussi que le refus d'un doublon est un refus **à la construction**, comme la fiche le
 * demande : un magasin incohérent n'existe pas, au lieu d'exister jusqu'à sa première question.
 *
 * <a id="arbre"></a>
 * **Le dossier se lit avec ses sous-dossiers.** {@see PlayReader::read()} refuse un `id` autre que le nom du
 * fichier, donc deux Plays de même `id` ne peuvent tenir dans UN dossier : une version antérieure qu'on garde à
 * côté de la courante vit dans un sous-dossier, et c'est là seulement que deux fichiers de même `id` + `version`
 * peuvent se rencontrer — refusés, avec les deux chemins. Le lecteur reste celui de la 2.4, fichier par fichier
 * ({@see PlayReader::readAll()} ne rend pas les chemins, et le refus d'un doublon les nomme). Un dossier sans
 * fichier `.json` est un magasin **vide** ; un dossier absent est refusé, comme {@see PlayReader::readAll()}.
 */
final readonly class PlayStore
{
    /**
     * Les statuts qui servent en partie (guideline §5.4) ; les trois autres ne servent jamais. Une seule liste, celle
     * de l'index du deck qui refuse un Play non servi à un statut qui sert (task 3.4).
     */
    public const SERVING = UnservablePlay::SERVING;

    /** @var list<Play> triés par `id` puis `version` */
    private array $plays;

    /** @throws InvalidPlay deux fichiers de même `id` + `version`, ou un fichier que le lecteur refuse */
    public function __construct(string $playsDir, PlayReader $reader)
    {
        if (!is_dir($playsDir)) {
            throw new InvalidArgumentException(sprintf('Play directory "%s" does not exist.', $playsDir));
        }
        $files = [];
        $plays = [];
        foreach (self::files($playsDir) as $file) {
            $play = $reader->read($file);
            $key = $play->id . '@' . $play->version;
            if (isset($files[$key])) {
                throw InvalidPlay::duplicatePlay($play->id, $play->version, $files[$key], $file);
            }
            $files[$key] = $file;
            $plays[] = $play;
        }
        usort($plays, static fn (Play $a, Play $b): int => [$a->id, $a->version] <=> [$b->id, $b->version]);
        $this->plays = $plays;
    }

    /** @return list<Play> chaque Play du magasin, trié par `id` puis `version` ; `[]` : le magasin est vide */
    public function all(): array
    {
        return $this->plays;
    }

    public function find(string $id, int $version): ?Play
    {
        foreach ($this->plays as $play) {
            if ($play->id === $id && $play->version === $version) {
                return $play;
            }
        }

        return null;
    }

    /** La plus grande `version` de ce Play, ou `null` quand le magasin ne le porte pas. */
    public function latest(string $id): ?Play
    {
        $latest = null;
        foreach ($this->plays as $play) {
            if ($play->id === $id) {
                $latest = $play;
            }
        }

        return $latest;
    }

    /**
     * Les Plays que ce Playbook référence, à la version épinglée, dont le statut sert (guideline §5.4 : « seuls les
     * Plays `validated` ou `integrated` et référencés par un Playbook servent en partie »). Chaque référence qui ne
     * sert pas est rendue avec son statut, `null` quand le magasin n'a pas ce Play à cette version : la version
     * épinglée est un contrat, jamais remplacée par {@see self::latest()}.
     */
    public function servableFor(DeckPlaybook $playbook): ServablePlays
    {
        $served = [];
        $notServable = [];
        foreach ($playbook->plays as $reference) {
            $play = $this->find($reference->id, $reference->version);
            if ($play !== null && in_array($play->status, self::SERVING, true)) {
                $served[] = $play;
                continue;
            }
            $notServable[] = ['reference' => $reference, 'status' => $play?->status];
        }

        return new ServablePlays($this->plays === [], $playbook->plays === [], $notServable, $served);
    }

    /** @return list<string> les fichiers `.json` du dossier et de ses sous-dossiers, triés par chemin */
    private static function files(string $dir): array
    {
        $files = [];
        $tree = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        );
        foreach ($tree as $file) {
            if ($file instanceof SplFileInfo && $file->isFile() && $file->getExtension() === 'json') {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }
}
