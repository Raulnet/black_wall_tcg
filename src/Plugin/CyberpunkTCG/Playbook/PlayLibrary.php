<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;

/**
 * The library of the plays, derived whole from stored campaigns (cyberpunk E17/3.1, `document/playbook/README.md#derivee`):
 * the plays, their drifts, their categories, their life cycle and their provenance. No line, no value and no reply: they
 * are in the playbook of each list (ADR 0932). It reads no index, adds nothing up and writes no file.
 *
 * The plays set aside for every deck stay in it, in that state (E17/3.3); nothing else moves.
 *
 * The same campaigns in the same order, and the same plays set aside, give the same library, to the byte.
 *
 * @phpstan-import-type Cited from LibraryCampaign
 * @phpstan-import-type Play from LibraryPlays
 *
 * @phpstan-type Library array{format: string, fingerprint: string, campaigns: list<Cited>, plays: list<Play>}
 */
final class PlayLibrary
{
    /** The version of the file and of the plays it carries. */
    public const string FORMAT = '1.2';

    /**
     * @param iterable<SimulationCampaign> $campaigns in the order they were stored; each is let go once read
     * @param DiscardedPlays               $discarded {@see DiscardedPlaysFile::read()}: never optional, or they would be forgotten
     *
     * @return Library
     *
     * @throws \InvalidArgumentException one that may not enter, named ({@see LibraryCampaign::refusal()}), or none at all; a play
     *                                   set aside that is not in it ({@see DiscardedPlays::applied()})
     */
    public function of(iterable $campaigns, DiscardedPlays $discarded): array
    {
        $cited = [];
        $plays = new LibraryPlays();
        foreach ($campaigns as $campaign) {
            $refusal = LibraryCampaign::refusal($campaign);
            if (null !== $refusal) {
                throw new \InvalidArgumentException($refusal.LibraryCampaign::WAY_OUT);
            }
            $of = LibraryCampaign::cited($campaign);
            // Two campaigns of the same games are one: the first stored is the one cited.
            $cited[$of['id']] ??= $of;
            $plays->add($of['id'], $campaign->getSynthesis() ?? []);
        }
        if ([] === $cited) {
            throw new \InvalidArgumentException('Aucune campagne finie : la bibliothèque n\'a rien dont sortir.');
        }

        return self::sealed(array_values($cited), $discarded->applied($plays->all()));
    }

    /**
     * @param list<Cited> $campaigns
     * @param list<Play>  $plays
     *
     * @return Library with its fingerprint
     *
     * @throws \LogicException it breaks its own contract ({@see LibraryGuard})
     */
    public static function sealed(array $campaigns, array $plays): array
    {
        $content = ['format' => self::FORMAT, 'campaigns' => $campaigns, 'plays' => $plays];
        $library = [
            'format' => self::FORMAT,
            'fingerprint' => self::fingerprint($content),
            'campaigns' => $campaigns,
            'plays' => $plays,
        ];
        foreach (LibraryGuard::violations($library) as $path => $violation) {
            throw new \LogicException(\sprintf('La bibliothèque dérivée ne tient pas son contrat, %s : %s.', $path, $violation));
        }

        return $library;
    }

    /** @param array<string, mixed> $library its `fingerprint` does not count */
    public static function fingerprint(array $library): string
    {
        return hash('sha256', json_encode([
            'format' => $library['format'],
            'campaigns' => $library['campaigns'],
            'plays' => $library['plays'],
        ], LibraryCampaign::COMPACT));
    }

    /**
     * The library as its file holds it: one campaign and one play a line, so that a diff shows the plays that move.
     *
     * @param Library $library
     */
    public static function text(array $library): string
    {
        $lines = static fn (array $rows): string => implode(",\n", array_map(
            static fn (array $row): string => '    '.json_encode($row, LibraryCampaign::COMPACT),
            $rows,
        ));

        return \sprintf(
            "{\n  \"format\": \"%s\",\n  \"fingerprint\": \"%s\",\n  \"campaigns\": [\n%s\n  ],\n  \"plays\": [\n%s\n  ]\n}\n",
            $library['format'],
            $library['fingerprint'],
            $lines($library['campaigns']),
            $lines($library['plays']),
        );
    }
}
