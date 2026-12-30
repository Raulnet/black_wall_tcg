<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

/**
 * The deck lists a campaign names (cyberpunk E14/3.3): the files of `Resources/Decks/`, those of `community/` included,
 * each with its text and its signature ({@see CyberpunkDeckSignature}), as the campaign route reads them
 * (`document/engine/http.md#campaign`). No database: a campaign plays the FILE, not the imported deck.
 *
 * An opponent signature asks every file that carries it (`document/engine/campaign.md#clefs`).
 */
final readonly class CyberpunkCampaignLists
{
    private const string FOLDER = __DIR__.'/../Resources/Decks/';

    public function __construct(private CyberpunkDeckSignature $signatures)
    {
    }

    /**
     * What the configuration names and cannot be played, by its path.
     *
     * @param array<string, mixed> $configuration valid against its schema
     *
     * @return array<string, string>
     */
    public function violations(array $configuration): array
    {
        $violations = [];
        $named = ['$.deck' => $configuration['deck']];
        foreach ($configuration['opponents']['lists'] ?? [] as $rank => $name) {
            $named[\sprintf('$.opponents.lists[%d]', $rank)] = $name;
        }
        foreach ($named as $path => $name) {
            try {
                $this->read($name);
            } catch (\InvalidArgumentException $unreadable) {
                $violations[$path] = $unreadable->getMessage();
            }
        }
        $signature = $configuration['opponents']['signature'] ?? null;
        if (null === $signature) {
            return $violations;
        }
        try {
            if ([] === $this->signed($signature)) {
                $violations['$.opponents.signature'] = \sprintf('aucune liste ne porte `%s`', $signature);
            }
        } catch (\InvalidArgumentException $unreadable) {
            $violations['$.opponents.signature'] = $unreadable->getMessage();
        }

        return $violations;
    }

    /**
     * @param array<string, mixed> $configuration without {@see violations()}
     *
     * @return array{name: string, list: string, signature: string}
     */
    public function deck(array $configuration): array
    {
        return $this->read($configuration['deck']);
    }

    /**
     * @param array<string, mixed> $configuration without {@see violations()}
     *
     * @return list<array{name: string, list: string, signature: string}>
     */
    public function opponents(array $configuration): array
    {
        return isset($configuration['opponents']['signature'])
            ? $this->signed($configuration['opponents']['signature'])
            : array_map($this->read(...), array_values($configuration['opponents']['lists']));
    }

    /**
     * How many games it announces, without asking the engine: seeds × lists × variants
     * (`document/engine/campaign.md#le-rang`). `null` when the lists of its signature cannot be read.
     *
     * @param array<string, mixed> $configuration valid against its schema
     */
    public function games(array $configuration): ?int
    {
        $signature = $configuration['opponents']['signature'] ?? null;
        try {
            $lists = \count(null === $signature ? $configuration['opponents']['lists'] : $this->signed($signature));
        } catch (\InvalidArgumentException) {
            return null;
        }

        return 0 === $lists ? null : (int) $configuration['seeds'] * $lists * \count($configuration['variants']);
    }

    /**
     * Every list of this signature. A file without a readable signature stops it: left out, the campaign would play
     * fewer lists than it says.
     *
     * @return list<array{name: string, list: string, signature: string}>
     *
     * @throws \InvalidArgumentException
     */
    private function signed(string $signature): array
    {
        $lists = array_map($this->read(...), $this->names());

        return array_values(array_filter($lists, static fn (array $list): bool => $signature === $list['signature']));
    }

    /** @return list<string> every list a campaign may name, those of `community/` last */
    public function names(): array
    {
        return array_map(
            static fn (string $file): string => substr($file, \strlen(self::FOLDER), -\strlen('.txt')),
            [...glob(self::FOLDER.'*.txt') ?: [], ...glob(self::FOLDER.'community/*.txt') ?: []],
        );
    }

    /** @return list<string> those a study plays, `community/` left out */
    public function tracked(): array
    {
        return array_values(array_filter($this->names(), static fn (string $name): bool => !str_contains($name, '/')));
    }

    /**
     * @return array{name: string, list: string, signature: string}
     *
     * @throws \InvalidArgumentException
     */
    public function read(string $name): array
    {
        $file = self::FOLDER.$name.'.txt';
        if (!is_file($file)) {
            throw new \InvalidArgumentException(\sprintf('la liste « %s » n\'existe pas sous Resources/Decks/', $name));
        }
        $list = (string) file_get_contents($file);
        try {
            return ['name' => $name, 'list' => $list, 'signature' => $this->signatures->of($list)];
        } catch (\InvalidArgumentException $unsigned) {
            throw new \InvalidArgumentException(
                \sprintf('la liste « %s » n\'a pas de signature : %s', $name, $unsigned->getMessage()),
                previous: $unsigned,
            );
        }
    }
}
