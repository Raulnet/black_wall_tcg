<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * Every matchup of a deck list, and the campaigns whose numbers are added there (cyberpunk E17/3.2,
 * `document/playbook/README.md#deux-campagnes`).
 *
 * - **What must be the same is, or nothing is derived**: two campaigns of one matchup played in other conditions are
 *   refused, the difference named. The scale of the values is one for the whole playbook.
 * - **The same games count once**: of two campaigns that share some, the one of the most seeds stays, the first given of
 *   two equal ones, and the other says nothing in that matchup.
 */
final class DeckMatchups
{
    /** @var array<string, array<string, list<DeckMatchup>>> by the signature faced, by position, in the order given */
    private array $matchups = [];

    /** @var array<string, int>|null */
    private ?array $points = null;

    /** @throws \InvalidArgumentException another scale, or conditions that do not add up */
    public function add(DeckMatchup $matchup): void
    {
        $points = array_replace(['eddies' => 0, 'cards' => 0, 'power' => 0, 'gigs' => 0], $matchup->points);
        $this->points ??= $points;
        if ($points !== $this->points) {
            throw new \InvalidArgumentException(\sprintf(
                'La campagne `%s` chiffre ses values à l\'échelle %s, les précédentes à %s : elles ne s\'additionnent pas.',
                $matchup->campaign,
                self::said($points),
                self::said($this->points),
            ));
        }
        $there = $this->matchups[$matchup->rival][$matchup->position] ?? [];
        if ([] !== $there) {
            self::same($there[0], $matchup);
        }
        $this->matchups[$matchup->rival][$matchup->position] = self::once([...$there, $matchup]);
    }

    /** @return array<string, int> the scale of every value */
    public function points(): array
    {
        return $this->points ?? throw new \LogicException('No campaign, no scale.');
    }

    /** @return list<string> the signatures faced, in the order of their bytes */
    public function signatures(): array
    {
        $signatures = array_map(strval(...), array_keys($this->matchups));
        sort($signatures, \SORT_STRING);

        return $signatures;
    }

    /** @return list<DeckMatchup> none, nobody played it */
    public function at(string $signature, string $position): array
    {
        return $this->matchups[$signature][$position] ?? [];
    }

    /** @return list<array<string, mixed>> the key `matchups` of a playbook */
    public function played(): array
    {
        return array_map(function (string $signature): array {
            $row = ['signature' => $signature];
            foreach (CampaignCombos::POSITIONS as $position) {
                $row[$position] = ['campaigns' => array_map(static fn (DeckMatchup $of): array => [
                    'id' => $of->campaign,
                    'games' => $of->games,
                    'wins' => $of->wins,
                ], $this->at($signature, $position))];
            }

            return $row;
        }, $this->signatures());
    }

    /**
     * @param non-empty-list<DeckMatchup> $campaigns
     *
     * @return list<DeckMatchup> without those whose games another one has
     */
    private static function once(array $campaigns): array
    {
        $bySeeds = $campaigns;
        usort($bySeeds, static fn (DeckMatchup $one, DeckMatchup $other): int => $other->seeds <=> $one->seeds);
        $kept = [];
        foreach ($bySeeds as $campaign) {
            if ([] === array_filter($kept, $campaign->shares(...))) {
                $kept[] = $campaign;
            }
        }

        return array_values(array_filter(
            $campaigns,
            static fn (DeckMatchup $campaign): bool => \in_array($campaign, $kept, true),
        ));
    }

    private static function same(DeckMatchup $one, DeckMatchup $other): void
    {
        foreach ($one->conditions as $condition => $value) {
            if ($value !== $other->conditions[$condition]) {
                throw new \InvalidArgumentException(\sprintf(
                    'Contre `%s`, sous `%s`, les campagnes `%s` et `%s` ne s\'additionnent pas : `%s` vaut %s, puis %s.',
                    $one->rival,
                    $one->position,
                    $one->campaign,
                    $other->campaign,
                    $condition,
                    self::said($value),
                    self::said($other->conditions[$condition]),
                ));
            }
        }
    }

    private static function said(mixed $value): string
    {
        return json_encode($value, LibraryCampaign::COMPACT);
    }
}
