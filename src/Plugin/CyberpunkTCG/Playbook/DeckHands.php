<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * The opening hand of a deck list, derived from its campaigns that counted it (cyberpunk E18/3.2,
 * `document/playbook/README.md#main-derivee`): `hands` of its playbook, against each signature and all the opponents.
 *
 * **Only campaigns played the same way are added**, as the plans are ({@see CampaignGroup}); the plays they named
 * change no game and do not part them.
 *
 * No answer to a mulligan is written: {@see Mulligan} computes it.
 */
final class DeckHands
{
    /**
     * @param DeckMatchups                                            $matchups
     * @param list<string>                                            $cited    the campaigns of the library, by `id`
     * @param list<array{card: string, copies: int, sellTag: bool}>   $main     the main deck, in byte order
     * @param array<string, mixed>                                    $playbook its `deck`, `plays`, and `plans` if any
     *
     * @return array<string, mixed>|null `null` when no campaign kept a hand it counted
     */
    public static function of(DeckMatchups $matchups, array $cited, array $main, array $playbook): ?array
    {
        $read = CampaignGroup::most($matchups, array_flip($cited), static fn (DeckMatchup $of): ?string
            => [] === ($of->kept ?? []) ? null : json_encode($of->conditions, LibraryCampaign::COMPACT));
        if ([] === $read) {
            return null;
        }
        $draws = new DeckDraws(array_column($main, 'copies', 'card'));
        $pools = PositionHands::pools($playbook['plays']);
        $at = static fn (?string $signature, string $position): array => PositionHands::of(
            CampaignGroup::only($read, $signature, $position),
            $draws,
            self::plans($playbook, $signature, $position),
            $pools,
        );
        $rows = $functional = $generalist = [];
        foreach ($matchups->signatures() as $signature) {
            $row = ['signature' => $signature];
            foreach (CampaignCombos::POSITIONS as $position) {
                $row[$position] = $at($signature, $position);
            }
            $rows[] = $row;
        }
        foreach (CampaignCombos::POSITIONS as $position) {
            $generalist[$position] = $at(null, $position);
            $functional[$position] = self::functional($draws, $playbook, $position);
        }

        return ['cards' => $main, 'functional' => $functional, 'matchups' => $rows, 'generalist' => $generalist];
    }

    /**
     * @param array<string, mixed> $playbook
     * @param string|null          $signature `null` for all of them
     *
     * @return list<array<string, mixed>> the plans written there
     */
    public static function plans(array $playbook, ?string $signature, string $position): array
    {
        $of = null === $signature
            ? $playbook['plans']['generalist'] ?? []
            : array_column($playbook['plans']['matchups'] ?? [], null, 'signature')[$signature] ?? [];

        return $of[$position]['plans'] ?? [];
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return array{pool: list<string>, chance: int|float}|null
     */
    public static function functional(DeckDraws $draws, array $playbook, string $position): ?array
    {
        return $draws->functional(self::plans($playbook, null, $position)[0] ?? null, $playbook['deck']['legends']);
    }

    /**
     * The key as a file holds it: one card and one ultimate hand a line, so that a diff shows what moves.
     *
     * @param array<string, mixed> $hands
     */
    public static function text(array $hands): string
    {
        return \sprintf(
            '{"cards": %s, "functional": %s, %s}',
            PositionsText::rows($hands['cards'], '  '),
            PositionsText::json($hands['functional']),
            PositionsText::of($hands, ['cards', 'ultimate']),
        );
    }
}
