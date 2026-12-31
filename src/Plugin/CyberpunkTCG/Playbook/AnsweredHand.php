<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

/**
 * The answer of {@see Mulligan} for one hand, beside the sample it stands on (cyberpunk E18/4.1,
 * `document/playbook/README.md#demander`): what the book has written of each card held, and of the plans named. It
 * computes nothing: every number is one of the answer or one of the file.
 *
 * @phpstan-import-type Answer from Mulligan
 *
 * @phpstan-type Held array{
 *     card: string, held: int, weight: int|float|null, hands: int, games: int, wins: int, sellTag: bool,
 * }
 */
final readonly class AnsweredHand
{
    /** @var Answer */
    public array $answer;

    /** @var array<string, mixed> the position of `hands` the weights come from */
    private array $weighed;

    /** @var list<array<string, mixed>> the plans the ranks of the answer are those of */
    public array $plans;

    /**
     * @param array<string, mixed> $playbook
     *
     * @throws \InvalidArgumentException the playbook has no hands, or this is no hand of its list
     */
    public function __construct(private array $playbook, public AskedHand $asked)
    {
        $this->answer = (new Mulligan($playbook))->answer($asked);
        $this->weighed = $this->at('hands', $this->answer['weights']);
        $this->plans = $this->at('plans', $this->answer['plans'])['plans'] ?? [];
    }

    /** @return array{hands: int, games: int, wins: int}|null the kept hands the weights come from */
    public function kept(): ?array
    {
        return $this->weighed['kept'] ?? null;
    }

    /** @return list<Held> the cards of the hand, each once, in the order they were given */
    public function cards(): array
    {
        $main = array_column($this->playbook['hands']['cards'], null, 'card');
        $written = array_column($this->weighed['cards'] ?? [], null, 'card');
        $cards = [];
        foreach (array_count_values($this->asked->hand) as $card => $held) {
            $cards[] = [
                'card' => $card,
                'held' => $held,
                'weight' => $written[$card]['weight'] ?? null,
                'hands' => $written[$card]['hands'] ?? 0,
                'games' => $written[$card]['games'] ?? 0,
                'wins' => $written[$card]['wins'] ?? 0,
                'sellTag' => $main[$card]['sellTag'],
            ];
        }

        return $cards;
    }

    /**
     * The redraw needs the weight of every card of the list: those the fewest kept hands held.
     *
     * @return array{hands: int, cards: list<string>}|null `null` when no hand was counted there
     */
    public function leastSeen(): ?array
    {
        $hands = array_column($this->weighed['cards'] ?? [], 'hands', 'card');

        return [] === $hands ? null : ['hands' => min($hands), 'cards' => array_keys($hands, min($hands), true)];
    }

    /**
     * What `--format=json` writes: the question, the answer as the contract has it, and its sample.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return [
            'list' => $this->playbook['deck']['list'],
            'opponent' => $this->asked->signature,
            'position' => $this->asked->position,
            'hand' => $this->asked->hand,
            'board' => $this->asked->board,
            'faceDown' => $this->asked->faceDown,
            'answer' => $this->answer,
            'sample' => [
                'campaigns' => $this->weighed['campaigns'] ?? [],
                'kept' => $this->kept(),
                'leastSeen' => $this->leastSeen(),
                'cards' => $this->cards(),
            ],
        ];
    }

    /** @return array<string, mixed> what `plans` or `hands` says of the source the answer names */
    private function at(string $part, string $source): array
    {
        $of = $this->playbook[$part];

        return ($of[$source] ?? array_column($of['matchups'], null, 'signature')[$source])[$this->asked->position];
    }
}
