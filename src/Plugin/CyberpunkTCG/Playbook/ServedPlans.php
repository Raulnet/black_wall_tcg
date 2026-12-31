<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Deck\Playbook\PlaybookRefusal;
use App\Core\Deck\Playbook\PlaybookRefused;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * The plans of a playbook over the API (cyberpunk E18/4.2, `document/playbook/README.md#api-plans`): how many each
 * position has, then a slice of those of one, in the order of the book. Each is served as its file holds it, beside its
 * rank, which is what the answer to a hand names it by.
 */
final class ServedPlans
{
    /** The most one answer holds: what a campaign keeps against one signature, at one position. */
    private const int MOST = 100;

    private const int USUAL = 20;

    private const array QUESTION = ['opponent', 'position', 'offset', 'limit'];

    /**
     * @param array<string, mixed>    $playbook
     * @param array<array-key, mixed> $question
     *
     * @return array<string, mixed>
     *
     * @throws PlaybookRefused
     */
    public static function of(array $playbook, array $question): array
    {
        $plans = $playbook['plans'] ?? throw new PlaybookRefused(PlaybookRefusal::NotInPlaybook, \sprintf(
            'Le playbook de `%s` n\'a pas de plans : aucune de ses campagnes n\'a relevé de parcours.',
            $playbook['deck']['list'],
        ));
        $head = ['deck' => $playbook['deck'], 'library' => $playbook['library'], 'named' => $plans['named']];
        if ([] === $question) {
            return $head + [
                'matchups' => array_map(static fn (array $matchup): array => [
                    'signature' => $matchup['signature'],
                ] + self::counted($matchup), $plans['matchups']),
                'generalist' => self::counted($plans['generalist']),
            ];
        }
        $matchups = array_column($plans['matchups'], null, 'signature');
        $fault = self::fault($question, array_keys($matchups));
        if (null !== $fault) {
            throw new PlaybookRefused(PlaybookRefusal::InvalidQuestion, $fault);
        }
        $opponent = $question['opponent'] ?? null;
        $position = $question['position'];
        $of = (null === $opponent ? $plans['generalist'] : $matchups[$opponent])[$position];
        $offset = (int) ($question['offset'] ?? 0);
        $limit = (int) ($question['limit'] ?? self::USUAL);
        $answer = $head + ['opponent' => $opponent, 'position' => $position] + self::count($of);
        if (!isset($of['plans'])) {
            return $answer;
        }
        $slice = \array_slice($of['plans'], $offset, $limit, true);

        return $answer + [
            'offset' => $offset,
            'limit' => $limit,
            'plans' => array_map(
                static fn (int $rank, array $plan): array => ['rank' => $rank] + $plan,
                array_keys($slice),
                $slice,
            ),
        ];
    }

    /**
     * @param array<string, mixed> $matchup
     *
     * @return array<string, array<string, mixed>>
     */
    private static function counted(array $matchup): array
    {
        return array_map(self::count(...), array_intersect_key($matchup, array_flip(CampaignCombos::POSITIONS)));
    }

    /**
     * @param array<string, mixed> $of what a position answers
     *
     * @return array<string, mixed> the same, its plans counted: `total`. Nothing is counted where nothing is written
     */
    private static function count(array $of): array
    {
        return array_diff_key($of, ['plans' => true])
            + (isset($of['plans']) ? ['total' => \count($of['plans'])] : []);
    }

    /**
     * @param array<array-key, mixed> $question
     * @param list<string>            $signatures
     */
    private static function fault(array $question, array $signatures): ?string
    {
        $whole = static fn (mixed $text, int $least, int $most): bool => \is_string($text)
            && ctype_digit($text) && (int) $text >= $least && (int) $text <= $most;

        return match (true) {
            [] !== array_diff(array_keys($question), self::QUESTION) => \sprintf(
                'Se demandent : `%s`.',
                implode('`, `', self::QUESTION),
            ),
            !\in_array($question['position'] ?? null, CampaignCombos::POSITIONS, true) => \sprintf(
                '`position` est toujours demandée : %s.',
                implode(' ou ', CampaignCombos::POSITIONS),
            ),
            isset($question['opponent']) && !\in_array($question['opponent'], $signatures, true) => \sprintf(
                '`opponent` est une signature que cette liste a affrontée : %s ; sans elle, les plans généralistes.',
                implode(', ', $signatures),
            ),
            !$whole($question['offset'] ?? '0', 0, \PHP_INT_MAX) => '`offset` est un rang, compté de 0.',
            !$whole($question['limit'] ?? '1', 1, self::MOST) => \sprintf('`limit` va de 1 à %d.', self::MOST),
            default => null,
        };
    }
}
