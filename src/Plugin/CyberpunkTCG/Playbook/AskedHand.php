<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * What {@see Mulligan} is asked: a hand and a board, against a signature, at a position (cyberpunk E18/2.3,
 * `document/playbook/README.md#main-reponse`).
 */
final readonly class AskedHand
{
    /**
     * @param string|null  $signature of the opponent, `null` when it is not known
     * @param string       $position  `first` or `second`
     * @param list<string> $hand      six cards, repeated as they are held
     * @param list<string> $board     the Legends that are there
     * @param list<string> $faceDown  those of the board that are face down
     * @param int          $turn      0, the mulligan: nothing is answered later (`#croyance`)
     */
    public function __construct(
        public ?string $signature,
        public string $position,
        public array $hand,
        public array $board,
        public array $faceDown,
        public int $turn = 0,
    ) {
    }

    /** @return list<string> every card that is there, once */
    public function held(): array
    {
        return array_values(array_unique([...$this->hand, ...$this->board]));
    }

    /**
     * @param array<string, int> $copies  the main deck, by card
     * @param list<string>       $legends of the list
     *
     * @return list<string> what makes it no hand of this list before its first turn, one sentence each
     */
    public function faults(array $copies, array $legends): array
    {
        $faults = [];
        if (!\in_array($this->position, CampaignCombos::POSITIONS, true)) {
            $faults[] = \sprintf('position « %s » : %s', $this->position, implode(' ou ', CampaignCombos::POSITIONS));
        }
        if (0 !== $this->turn) {
            $faults[] = \sprintf('tour %d : seul le mulligan, au tour 0, a une réponse', $this->turn);
        }
        if (CyberpunkTurnModel::OPENING_HAND !== \count($this->hand)) {
            $faults[] = \sprintf(
                '%d cartes en main au lieu de %d',
                \count($this->hand),
                CyberpunkTurnModel::OPENING_HAND,
            );
        }
        foreach (array_count_values($this->hand) as $card => $held) {
            $of = $copies[$card] ?? 0;
            if ($held > $of) {
                $faults[] = \sprintf('%s : %d en main, %d dans le main deck', $card, $held, $of);
            }
        }
        foreach (array_diff($this->board, $legends) as $card) {
            $faults[] = \sprintf('%s : sur le board, et n\'est pas une Legend de la liste', $card);
        }
        foreach (array_diff($this->faceDown, $this->board) as $card) {
            $faults[] = \sprintf('%s : face cachée, et n\'est pas sur le board', $card);
        }

        return $faults;
    }
}
