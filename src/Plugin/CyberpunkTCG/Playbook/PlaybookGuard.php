<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCounters;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisGains;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * The guard of a playbook (cyberpunk E17/3.2, `document/playbook/README.md#garde-playbook`): what the document says and its
 * schema cannot hold. It reads one the schema accepts, in any version of {@see PlaybookFormat}, beside the library it comes from.
 */
final class PlaybookGuard
{
    /**
     * @param array<string, mixed> $playbook
     * @param array<string, mixed> $library
     *
     * @return iterable<string, string> what is wrong, by its path
     */
    public static function violations(array $playbook, array $library): iterable
    {
        if (DeckPlaybook::fingerprint($playbook) !== $playbook['fingerprint']) {
            yield '$.fingerprint' => 'pas celle de son contenu';
        }
        if (PlaybookFormat::of($playbook) !== $playbook['format']) {
            yield '$.format' => 'pas celui de ce qu\'il porte';
        }
        if ($library['fingerprint'] !== $playbook['library']) {
            yield '$.library' => 'pas celle de cette bibliothèque';
        }
        yield from self::matchups($playbook['matchups'], array_column($library['campaigns'], 'id'));
        yield from self::cited($playbook, $library);
        if (DeckPlaybook::startsOf($playbook['plays']) != array_map(self::node(...), $playbook['starts'])) {
            yield '$.starts' => 'pas les débuts de ses plays, une fois chacun et dans l\'ordre';
        }
        if (isset($playbook['plans'])) {
            yield from PlansGuard::violations($playbook, array_column($library['campaigns'], 'id'));
        }
        if (isset($playbook['hands'])) {
            yield from HandsGuard::violations($playbook, array_column($library['campaigns'], 'id'));
        }
        $plays = array_fill_keys(array_map(ComboLinks::name(...), $playbook['plays']), true);
        foreach (['plays', 'starts'] as $key) {
            foreach ($playbook[$key] as $rank => $row) {
                $path = \sprintf('$.%s[%d].matchups', $key, $rank);
                if (array_column($row['matchups'], 'signature') !== array_column($playbook['matchups'], 'signature')) {
                    yield $path => 'pas une ligne par signature jouée, dans leur ordre';

                    continue;
                }
                foreach ($row['matchups'] as $at => $answers) {
                    foreach (CampaignCombos::POSITIONS as $position) {
                        $campaigns = array_column($playbook['matchups'][$at][$position]['campaigns'], 'id');
                        $where = \sprintf('%s[%d].%s', $path, $at, $position);
                        yield from 'plays' === $key
                            ? self::play($row, $answers[$position], $campaigns, $playbook['points'], $where)
                            : self::start($row, $answers[$position], $campaigns, $plays, $where);
                    }
                }
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $matchups
     * @param list<string>               $known
     *
     * @return iterable<string, string>
     */
    private static function matchups(array $matchups, array $known): iterable
    {
        $signatures = $sorted = array_column($matchups, 'signature');
        sort($sorted, \SORT_STRING);
        if (array_values(array_unique($sorted)) !== $signatures) {
            yield '$.matchups' => 'pas dans l\'ordre des octets, ou une signature deux fois';
        }
        foreach ($matchups as $rank => $matchup) {
            foreach (CampaignCombos::POSITIONS as $position) {
                $campaigns = array_column($matchup[$position]['campaigns'], 'id');
                if (array_values(array_intersect($known, $campaigns)) !== $campaigns) {
                    yield \sprintf('$.matchups[%d].%s', $rank, $position)
                        => 'une campagne que la bibliothèque ne cite pas, ou pas dans leur ordre';
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $playbook
     * @param array<string, mixed> $library
     *
     * @return iterable<string, string>
     */
    private static function cited(array $playbook, array $library): iterable
    {
        $order = [];
        foreach ($library['plays'] as $rank => $play) {
            if ('discovered' === $play['lifecycle']['state']) {
                $order[ComboLinks::name($play)] = $rank;
            }
        }
        foreach (['plays', 'discarded'] as $key) {
            $before = -1;
            foreach ($playbook[$key] as $rank => $play) {
                $at = $order[ComboLinks::name($play)] ?? null;
                if (null === $at || $at <= $before) {
                    yield \sprintf('$.%s[%d]', $key, $rank) => null === $at
                        ? 'la bibliothèque ne le porte pas, ou l\'a écarté'
                        : 'pas dans l\'ordre de la bibliothèque, ou là deux fois';
                }
                $before = $at ?? $before;
            }
        }
        $both = array_intersect(
            array_map(ComboLinks::name(...), $playbook['plays']),
            array_map(ComboLinks::name(...), $playbook['discarded']),
        );
        if ([] !== $both) {
            yield '$.discarded' => 'un play écarté est resté dans `plays`';
        }
    }

    /**
     * @param array<string, mixed> $play
     * @param array<string, mixed> $answer
     * @param list<string>         $campaigns those of its matchup
     * @param array<string, int>   $points
     *
     * @return iterable<string, string>
     */
    private static function play(
        array $play,
        array $answer,
        array $campaigns,
        array $points,
        string $path,
    ): iterable {
        if ('weighed' !== $answer['answer']) {
            return;
        }
        if ((1 === \count($play['cards'])) === isset($answer['games'])) {
            yield $path => 'un counter d\'une seule carte se pèse forme par forme, une chaîne d\'un seul nombre de parties';

            return;
        }
        foreach (isset($answer['games']) ? [$answer] : $answer[SynthesisCounters::PART] as $weight) {
            yield from self::sum($weight, $campaigns, $path);
        }
        $fault = isset($answer['games']) ? SynthesisGains::fault($answer, $points) : null;
        if (null !== $fault) {
            yield $path.'.value' => $fault;
        }
    }

    /**
     * @param array<string, mixed> $weight
     * @param list<string>         $campaigns
     *
     * @return iterable<string, string>
     */
    private static function sum(array $weight, array $campaigns, string $path): iterable
    {
        if (array_values(array_intersect($campaigns, $weight['campaigns'])) !== $weight['campaigns']) {
            yield $path.'.campaigns' => 'une campagne que ce matchup n\'a pas, ou pas dans leur ordre';
        }
        if ($weight['wins'] > $weight['games']) {
            yield $path.'.wins' => 'plus de victoires que de parties';
        }
    }

    /**
     * @param array<string, mixed> $start
     * @param array<string, mixed> $answer
     * @param list<string>         $campaigns those of its matchup
     * @param array<string, true>  $plays     by name
     *
     * @return iterable<string, string>
     */
    private static function start(array $start, array $answer, array $campaigns, array $plays, string $path): iterable
    {
        if ('weighed' !== $answer['answer']) {
            return;
        }
        yield from self::sum($answer, $campaigns, $path);
        ['line' => $line, 'outcomes' => $outcomes] = $answer;
        if (null !== $line && (!isset($plays[ComboLinks::name($line)]) || !self::begins($line, $start))) {
            yield $path.'.line' => 'pas un play de ce playbook qui commence par ce début';
        }
        $whole = null === $line || \count($line['cards']) === \count($start['cards']);
        if ($whole !== (null === $outcomes)) {
            yield $path.'.outcomes' => 'des issues vont avec une ligne qui continue, et seulement avec elle';
        }
        if (null === $outcomes) {
            return;
        }
        $all = [$outcomes['held'], ...$outcomes['drifts'], $outcomes['break'], $outcomes['gameOver']];
        foreach (['games', 'wins'] as $count) {
            if (array_sum(array_column($all, $count)) !== $answer[$count]) {
                yield $path.'.outcomes' => \sprintf('leurs `%s` ne font pas ceux du début', $count);
            }
        }
        foreach (['drifts', 'heldDrifts'] as $key) {
            $before = null;
            foreach ($outcomes[$key] ?? [] as $drift) {
                $name = SynthesisRows::name($drift, ['card', 'links']);
                if (null !== $before && SynthesisRows::compare($before, $name) >= 0) {
                    yield $path.'.outcomes.'.$key => 'pas dans l\'ordre de leurs cartes puis de leurs liens, ou un deux fois';
                }
                $before = $name;
            }
        }
        if (isset($outcomes['heldDrifts'])) {
            yield from self::heldDrifts($outcomes, $all, $answer['games'], $path.'.outcomes.heldDrifts');
        }
    }

    /**
     * With them, what the rival played is known in every game of the start.
     *
     * @param array<string, mixed>        $outcomes
     * @param array<array<string, mixed>> $all      the issues that make the games of the start
     *
     * @return iterable<string, string>
     */
    private static function heldDrifts(array $outcomes, array $all, int $games, string $path): iterable
    {
        $held = $outcomes['heldDrifts'];
        $name = static fn (array $drift): string => json_encode([$drift['card'], $drift['links']], \JSON_THROW_ON_ERROR);
        if ([] !== array_intersect(array_map($name, $held), array_map($name, $outcomes['drifts']))) {
            yield $path => 'un DRIFT qui a aussi ses propres parties, dans `drifts`';
        }
        $replies = array_sum(array_column(array_column([...$all, ...$held], 'counter'), 'games'));
        if ($replies !== $games || array_sum(array_column($held, 'games')) > $outcomes['held']['games']) {
            yield $path => \sprintf('les contres font %d parties, le début en a %d', $replies, $games);
        }
    }

    /**
     * @param array<string, mixed> $line
     * @param array<string, mixed> $start
     */
    private static function begins(array $line, array $start): bool
    {
        while (\count($line['cards']) > \count($start['cards'])) {
            $line = ComboLinks::start($line);
        }

        return ComboLinks::name($line) === ComboLinks::name($start);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function node(array $row): array
    {
        return ['cards' => $row['cards'], 'links' => $row['links']];
    }
}
