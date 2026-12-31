<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Trial;

use App\Plugin\CyberpunkTCG\Playbook\DeckDraws;
use App\Plugin\CyberpunkTCG\Playbook\Mulligan;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * The confrontation of ONE list as a person reads it (cyberpunk E18/3.3,
 * `document/playbook/README.md#confronter-lire`). It computes nothing and judges nothing: a share comes with its count.
 *
 * @phpstan-import-type Agreement from TrialCounts
 * @phpstan-import-type Gap from TrialCounts
 * @phpstan-import-type Computed from HandTrial
 */
final readonly class TrialTables
{
    public const array AGREEMENT = [
        'Où', 'Poids', 'Mains', 'Parties', 'Sans réponse', 'Mesure muette', 'Tranchées', 'Accord', 'Toujours garder',
        'Dit garder, mesure changer', 'Dit changer, mesure garder',
    ];

    public const array GAPS = [
        'Où', 'Mains lues', 'Qui ont', 'Mains', 'Parties', 'Biais', 'Écart moyen', 'Écart sans les poids',
    ];

    public const array POSITIONS = ['first' => 'premier', 'second' => 'second'];

    private const array READINGS = [
        MulliganTrials::GIVEN => 'gardées, poids du livre',
        MulliganTrials::WITHOUT => 'gardées, sans elle',
        MulliganTrials::RECEIVED => 'reçues',
    ];

    private const array WEIGHTS = [MulliganTrials::GIVEN => 'du livre', MulliganTrials::WITHOUT => 'sans elle'];

    private const array SAID = [
        Mulligan::KEEP => 'garder',
        Mulligan::CHANGE => 'changer',
        Mulligan::UNMEASURED => 'sans réponse',
        HandTrial::UNSETTLED => 'mesure muette',
        HandTrial::AGREED => 'ACCORD',
        HandTrial::DISAGREED => 'DÉSACCORD',
    ];

    /** @param array<string, mixed> $playbook */
    public function __construct(private array $playbook, private MulliganTrials $trials)
    {
    }

    /**
     * All the opponents by position and together, then each matchup and all of them; the book's weights, then those
     * without the hand itself.
     *
     * @param string|null $signature this matchup alone
     *
     * @return list<list<string>> the rows of {@see AGREEMENT}
     */
    public function agreement(?string $signature = null): array
    {
        $rows = [];
        foreach (null === $signature ? [[null], $this->signatures()] : [[$signature]] as $signatures) {
            $all = [];
            foreach ($signatures as $of) {
                foreach (CampaignCombos::POSITIONS as $position) {
                    $trials = $this->trials->at($of, $position);
                    if ([] !== $trials) {
                        array_push($rows, ...self::agreed(self::place($of, $position), $trials));
                        array_push($all, ...$trials);
                    }
                }
            }
            $name = \count($signatures) > 1 ? 'chaque matchup' : $signatures[0] ?? 'tous';
            array_push($rows, ...self::agreed($name.', les deux positions', $all));
        }

        return $rows;
    }

    /**
     * The hands with a second copy of a card and the others, which the weights read alike (ADR 0970).
     *
     * @return list<list<string>> the rows of {@see AGREEMENT}
     */
    public function repeats(?string $signature = null): array
    {
        $rows = [];
        foreach (CampaignCombos::POSITIONS as $position) {
            $trials = $this->trials->at($signature, $position);
            foreach (['avec un doublon' => true, 'sans doublon' => false] as $name => $repeats) {
                $of = array_values(array_filter(
                    $trials,
                    static fn (HandTrial $trial): bool => $repeats === $trial->repeats(),
                ));
                array_push($rows, ...self::agreed(self::place($signature, $position).', '.$name, $of));
            }
        }

        return $rows;
    }

    /**
     * By number of pieces, then with and without a second copy, for all the opponents or for the matchup asked; the
     * other matchups in one line each.
     *
     * @return list<list<string>> the rows of {@see GAPS}
     */
    public function gaps(?string $signature = null): array
    {
        $rows = [];
        foreach (null === $signature ? [null, ...$this->signatures()] : [$signature] as $of) {
            foreach (CampaignCombos::POSITIONS as $position) {
                $trials = $this->trials->at($of, $position);
                foreach (self::READINGS as $reading => $name) {
                    $values = $this->trials->values($of, $position, $trials, $reading);
                    foreach (self::parts($values, $signature === $of) as [$part, $gap]) {
                        $rows[] = [
                            self::place($of, $position),
                            $name,
                            $part,
                            (string) $gap['hands'],
                            (string) $gap['games'],
                            self::signed($gap['bias']),
                            Markdown::number($gap['error'], DeckDraws::VALUE),
                            Markdown::number($gap['none'], DeckDraws::VALUE),
                        ];
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * Two lines a hand, from the one the weights value most to the least: what each side says, then its cards and
     * their weights, which show where the sum comes from.
     *
     * @return list<string>
     */
    public function hands(?string $signature, string $position): array
    {
        $trials = $this->trials->at($signature, $position);
        usort($trials, static fn (HandTrial $one, HandTrial $other): int
            => (HandTrial::predicted($other->given) ?? -\INF) <=> (HandTrial::predicted($one->given) ?? -\INF));
        $weights = array_column($this->at($signature, $position)['cards'] ?? [], 'weight', 'card');
        $lines = [];
        foreach ($trials as $rank => $trial) {
            $lines[] = \sprintf(
                '%2d. %s : dit %s, mesure %s (gardée %s, changée %s) ; sans elle, %s : %s ; %d pièce(s)%s',
                $rank + 1,
                self::SAID[$trial->verdict($trial->given)],
                self::said($trial->given),
                match ($trial->measured()) {
                    HandTrial::UNSETTLED => null === $trial->gap() ? 'rien, jamais changée' : 'une égalité',
                    default => self::SAID[$trial->measured()].' '.self::signed($trial->gap()),
                },
                self::won($trial->kept),
                self::won($trial->changed),
                self::said($trial->without),
                self::SAID[$trial->verdict($trial->without)],
                $trial->pieces,
                $trial->repeats() ? ', un doublon' : '',
            );
            $cards = [];
            foreach (array_count_values($trial->hand) as $card => $copies) {
                $cards[] = $card.(1 < $copies ? ' ×'.$copies : '').' '.self::signed($weights[$card] ?? null);
            }
            $lines[] = '      '.implode(', ', $cards);
        }

        return $lines;
    }

    /** What keeping and changing won there, every hand together, beside the redraw the weights compute. */
    public function played(?string $signature, string $position): string
    {
        $trials = $this->trials->at($signature, $position);
        $sum = static fn (\Closure $of): array => [
            'games' => array_sum(array_map(static fn (HandTrial $trial): int => $of($trial)['games'], $trials)),
            'wins' => array_sum(array_map(static fn (HandTrial $trial): int => $of($trial)['wins'], $trials)),
        ];
        $kept = $sum(static fn (HandTrial $trial): array => $trial->kept);
        $changed = $sum(static fn (HandTrial $trial): array => $trial->changed);

        return \sprintf(
            '%s : %d mains, gardées %s, changées %s, soit %s points à garder ; une repioche vaut %s.',
            self::place($signature, $position),
            \count($trials),
            self::won($kept),
            self::won($changed),
            self::signed(HandTrial::points($kept, $changed)),
            Markdown::number($this->at($signature, $position)['redraw'] ?? null, DeckDraws::VALUE),
        );
    }

    /**
     * @param list<HandValue> $values
     *
     * @return list<array{string, Gap}>
     */
    private static function parts(array $values, bool $whole): array
    {
        $parts = [];
        foreach (TrialCounts::gaps($values) as $gap) {
            if (null === $gap['pieces']) {
                $parts[] = ['toutes', $gap];
            } elseif ($whole) {
                $parts[] = [$gap['pieces'].' pièce(s)', $gap];
            }
        }
        foreach ($whole ? ['un doublon' => true, 'aucun doublon' => false] : [] as $name => $repeats) {
            $of = array_filter($values, static fn (HandValue $value): bool => $repeats === $value->repeats);
            foreach (\array_slice(TrialCounts::gaps(array_values($of)), -1) as $gap) {
                $parts[] = [$name, $gap];
            }
        }

        return $parts;
    }

    /**
     * @param list<HandTrial> $trials
     *
     * @return list<list<string>> one by reading of the weights; none without a hand
     */
    private static function agreed(string $place, array $trials): array
    {
        $rows = [];
        foreach ([] === $trials ? [] : self::WEIGHTS as $of => $name) {
            $count = TrialCounts::agreement($trials, $of);
            $rows[] = [
                $place,
                $name,
                (string) $count['hands'],
                (string) $count['games'],
                (string) $count['unmeasured'],
                (string) $count['unsettled'],
                (string) $count['settled'],
                self::share($count['agreed'], $count['settled']),
                self::share($count['keepWins'], $count['settled']),
                (string) $count['keptWrongly'],
                (string) $count['changedWrongly'],
            ];
        }

        return $rows;
    }

    /** @return array<string, mixed> what the book writes there */
    private function at(?string $signature, string $position): array
    {
        $hands = $this->playbook['hands'];
        $of = null === $signature
            ? $hands['generalist']
            : array_column($hands['matchups'], null, 'signature')[$signature];

        return $of[$position];
    }

    /** @return list<string> */
    private function signatures(): array
    {
        return array_column($this->playbook['hands']['matchups'], 'signature');
    }

    private static function place(?string $signature, string $position): string
    {
        return \sprintf('%s, %s', $signature ?? 'tous', self::POSITIONS[$position]);
    }

    /** @param Computed $computed */
    private static function said(array $computed): string
    {
        $predicted = HandTrial::predicted($computed);

        return null === $predicted
            ? self::SAID[$computed['decision']]
            : self::SAID[$computed['decision']].' '.self::signed($predicted);
    }

    /** @param array{games: int, wins: int} $of */
    private static function won(array $of): string
    {
        return \sprintf('%d/%d', $of['wins'], $of['games']);
    }

    private static function share(int $count, int $of): string
    {
        return 0 === $of ? '—' : \sprintf('%d (%s %%)', $count, Markdown::number(100 * $count / $of, 0));
    }

    private static function signed(int|float|null $points): string
    {
        return (null !== $points && 0 < $points ? '+' : '').Markdown::number($points, DeckDraws::VALUE);
    }
}
