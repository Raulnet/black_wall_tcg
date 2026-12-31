<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Playbook\ChainLabel;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * What the chains of the book bring and cost (cyberpunk E18/2.6, `document/playbook/README.md#etiquette`): for each
 * list, the weight of the greatest value among those that carry their eight sums.
 *
 * @phpstan-import-type Label from ChainLabel
 *
 * @phpstan-type Weight array{play: array<string, mixed>, signature: string, position: string,
 *     answer: array<string, mixed>, label: Label}
 */
final class LabelTable
{
    private const array POSITIONS = ['first' => 'premier', 'second' => 'second'];

    /**
     * @param list<array<string, mixed>> $playbooks
     *
     * @return array{played: int, labelled: int} the weights of a chain somebody played, and those that have a label
     */
    public static function count(array $playbooks): array
    {
        $count = ['played' => 0, 'labelled' => 0];
        foreach ($playbooks as $playbook) {
            foreach (self::played($playbook) as [, , , , $label]) {
                ++$count['played'];
                $count['labelled'] += null === $label ? 0 : 1;
            }
        }

        return $count;
    }

    /** @param list<array<string, mixed>> $playbooks */
    public static function of(array $playbooks): string
    {
        $rows = [];
        foreach ($playbooks as $playbook) {
            $best = self::best($playbook);
            if (null !== $best) {
                $rows[] = [
                    '`'.$playbook['deck']['list'].'`',
                    implode(' → ', array_map(static fn (string $card): string => '`'.$card.'`', $best['play']['cards'])),
                    '`'.ComboLinks::of($best['play']['links']).'`',
                    '`'.$best['signature'].'`',
                    self::POSITIONS[$best['position']],
                    ChainLabel::text($best['label']['brings']),
                    ChainLabel::text($best['label']['costs']),
                    (string) $best['answer']['games'],
                    Markdown::number($best['answer']['value']['total'], 0),
                ];
            }
        }

        return Markdown::table(
            ['Liste', 'Play', 'Liens', 'Adversaire', 'Position', 'Apporte', 'Coûte', 'Parties', 'Value'],
            $rows,
            7,
        );
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return Weight|null the first in the order of the file when two are equal
     */
    private static function best(array $playbook): ?array
    {
        $best = null;
        foreach (self::played($playbook) as [$play, $signature, $position, $answer, $label]) {
            if (null !== $label && $answer['value']['total'] > ($best['answer']['value']['total'] ?? \PHP_INT_MIN)) {
                $best = compact('play', 'signature', 'position', 'answer', 'label');
            }
        }

        return $best;
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return iterable<array{array<string, mixed>, string, string, array<string, mixed>, Label|null}>
     */
    private static function played(array $playbook): iterable
    {
        foreach ($playbook['plays'] as $play) {
            foreach (BookRows::isChain($play) ? BookRows::weighed($play) : [] as [$signature, $position, $answer]) {
                // Eight zeros nobody played do not say that it brings nothing.
                if (0 < $answer['games']) {
                    yield [$play, $signature, $position, $answer, ChainLabel::of($answer, $playbook['points'])];
                }
            }
        }
    }
}
