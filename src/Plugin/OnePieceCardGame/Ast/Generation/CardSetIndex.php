<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Generation;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The Set of a card number, as the tracked corpus says it** (one-piece E4/4.1): `cards[].set` of
 * `Cards/cards.normalized.json` is the `seriesId` of the number's BASE printing, and `sets[]` names that series with a
 * `code` (`OP-01`). A number reprinted in another Set stays in the Set of its base card — one number, one Set, as one
 * number is one artifact (ADR 0206).
 *
 * `--set` names a Set by its `code` or by its `seriesId` (two series carry no code). Read once, on the first call.
 */
final class CardSetIndex
{
    /** @var array<string, list<string>>|null set key (code and seriesId) => numbers */
    private ?array $numbers = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json')]
        private readonly string $corpusFile,
    ) {
    }

    /** @return list<string>|null the numbers of a Set, in number order; `null` when no Set has that code or series */
    public function numbersOf(string $set): ?array
    {
        return $this->index()[$set] ?? null;
    }

    /** @return array<string, list<string>> */
    private function index(): array
    {
        if ($this->numbers !== null) {
            return $this->numbers;
        }
        $corpus = json_decode((string) file_get_contents($this->corpusFile), true, 512, \JSON_THROW_ON_ERROR);
        $corpus = \is_array($corpus) ? $corpus : [];
        $codes = [];
        foreach ((array) ($corpus['sets'] ?? []) as $set) {
            $codes[(string) $set['seriesId']] = \is_string($set['code'] ?? null) ? $set['code'] : null;
        }
        $numbers = [];
        foreach ((array) ($corpus['cards'] ?? []) as $card) {
            $series = (string) $card['set'];
            $numbers[$series][] = (string) $card['number'];
            if (($codes[$series] ?? null) !== null) {
                $numbers[$codes[$series]][] = (string) $card['number'];
            }
        }
        foreach ($numbers as &$list) {
            $list = array_values(array_unique($list));
            sort($list, \SORT_STRING);
        }
        unset($list);

        return $this->numbers = $numbers;
    }
}
