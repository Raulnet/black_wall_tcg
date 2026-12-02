<?php

declare(strict_types=1);

namespace App\Core\Session\Fixture;

/**
 * <a id="fichier"></a>
 * UNE PARTIE DE FIXTURE, telle que le dépôt la porte (task 242, ADR 0492, 0494) : `tests/js/e2e/fixtures/{slug}.json`.
 *
 * Deux moitiés dans un fichier :
 *
 *   - la DÉFINITION, écrite par l'auteur de la fixture : le jeu (`game`, un slug), les listes (`decks`, par nom), les
 *     sièges (`seats` : `controller`, `behaviour`, `user` pour un humain, `name`), la `declaration` (opaque au Core,
 *     passée au jeu), les gestes des sièges humains (`acts`, une suite de `[siège, identifiant]` rejouée par
 *     `GameSessionPlayService::apply()`), les points nommés (`points` : `name`, `rank`, `seat`, `expect` affirmé sur la
 *     projection du rang, `then` sur celle du rang suivant), et d'où la déclaration a été relevée (`harvestedFrom`) ;
 *   - l'ENREGISTREMENT, écrit par `app:e2e:fixture:record` seul, jamais à la main : `record` (la provenance, les états
 *     des points nommés rangés à la suite, le statut, les tailles mesurées) et `fingerprint`, l'empreinte SHA-256 de
 *     tout le reste. Une fixture retouchée à la main ne se charge plus et fait rougir son garde.
 */
final readonly class E2eFixtureFile
{
    private const array DEFINITION = ['game', 'decks', 'seats', 'declaration', 'acts', 'points'];

    /**
     * @param array<string, mixed> $data
     */
    private function __construct(
        public string $slug,
        public string $path,
        public array $data,
    ) {
    }

    /** @throws E2eFixtureRefused */
    public static function read(string $path): self
    {
        $slug = basename($path, '.json');
        $data = json_decode((string) file_get_contents($path), true);
        if (!\is_array($data)) {
            throw E2eFixtureRefused::of($slug, 'le fichier n’est pas un objet JSON');
        }
        foreach (self::DEFINITION as $key) {
            if (!\array_key_exists($key, $data)) {
                throw E2eFixtureRefused::of($slug, sprintf('la définition n’a pas de clef « %s »', $key));
            }
        }

        return new self($slug, $path, $data);
    }

    /** @return list<string> the fixture files of a directory, by name */
    public static function in(string $directory): array
    {
        $files = glob(rtrim($directory, '/') . '/*.json') ?: [];
        sort($files);

        return $files;
    }

    /**
     * The recorded half, its fingerprint checked.
     *
     * @return array<string, mixed>
     *
     * @throws E2eFixtureRefused
     */
    public function record(): array
    {
        $record = $this->data['record'] ?? null;
        if (!\is_array($record) || !\is_string($this->data['fingerprint'] ?? null)) {
            throw E2eFixtureRefused::of($this->slug, 'la fixture n’a jamais été enregistrée');
        }
        if (self::fingerprint($this->data) !== $this->data['fingerprint']) {
            throw E2eFixtureRefused::of(
                $this->slug,
                'son empreinte ne correspond plus à son contenu (retouchée à la main ?)',
            );
        }

        return $record;
    }

    /** @param array<string, mixed> $record */
    public function recorded(array $record): self
    {
        $data = [...$this->data, 'record' => $record];
        unset($data['fingerprint']);
        $data['fingerprint'] = self::fingerprint($data);

        return new self($this->slug, $this->path, $data);
    }

    public function encoded(): string
    {
        return json_encode($this->data, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
            | \JSON_THROW_ON_ERROR) . "\n";
    }

    /** @param array<string, mixed> $data */
    public static function fingerprint(array $data): string
    {
        unset($data['fingerprint']);

        return hash('sha256', json_encode($data, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
            | \JSON_THROW_ON_ERROR));
    }
}
