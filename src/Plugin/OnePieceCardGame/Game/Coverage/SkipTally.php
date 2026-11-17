<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Run\Tally;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;

/**
 * What N games did not execute, gathered game after game from what each one counted (`Run/Tally`): by missing
 * capability, keyed by its CAUSE and its label together — an `ast` gap and a `moteur` gap of the same words stay two
 * entries, never one — and by card. `SkipReport` turns it into the report.
 *
 * A skip of `Resolve/Interference` carries, as its node, « number identifier » of the card IN PLAY that caused it
 * (fiche 3.2): that number is gathered apart (`causedBy`), never mistaken for the card whose effect was skipped.
 */
#[Draft]
final class SkipTally
{
    /** @var array<string, array<string, mixed>> */
    public array $missing = [];
    /** @var array<string, array<string, mixed>> */
    public array $cards = [];
    /** @var array<string, int> card number → identities seen at a Main request, summed over the games */
    public array $unknownCosts = [];
    /** @var array<string, int> */
    public array $unknownPowers = [];
    /** @var array<string, array<int, true>> card number → the games it was seen in, power « - » */
    public array $powerGames = [];

    public function game(int $game, Tally $tally): void
    {
        foreach ($tally->effects as $outcome) {
            $this->outcome($game, $outcome);
        }
        foreach ($tally->unoffered as $key => $unoffered) {
            $effect = (string) substr((string) $key, (int) strpos((string) $key, ' ') + 1);
            $entry = &$this->entry($unoffered['cause'], $unoffered['missing']);
            $entry['unoffered'][$unoffered['number'] . ' ' . $effect] = true;
            $entry['cards'][$unoffered['number']] = true;
            $entry['games'][$game] = true;
            unset($entry);
            $card = &$this->card($unoffered['number']);
            $card['unoffered'][$effect] = ['cause' => $unoffered['cause'], 'missing' => $unoffered['missing']];
            unset($card);
        }
        foreach ($tally->unknownCosts as $number) {
            $this->unknownCosts[$number] = ($this->unknownCosts[$number] ?? 0) + 1;
        }
        foreach ($tally->unknownPowers as $number) {
            $this->unknownPowers[$number] = ($this->unknownPowers[$number] ?? 0) + 1;
            $this->powerGames[$number][$game] = true;
        }
    }

    private function outcome(int $game, EffectOutcome $outcome): void
    {
        $card = &$this->card($outcome->number);
        if (EffectOutcome::EXECUTED === $outcome->status) {
            ++$card['executed'];

            return;
        }
        $key = implode("\0", [$outcome->effect, $outcome->window, (string) $outcome->cause,
            (string) $outcome->missing]);
        $kind = EffectOutcome::SKIPPED === $outcome->status ? 'skipped' : 'notActivated';
        $card[$kind][$key] ??= ['effect' => $outcome->effect, 'window' => $outcome->window,
            'cause' => $outcome->cause, 'missing' => $outcome->missing, 'raw' => 0];
        ++$card[$kind][$key]['raw'];
        unset($card);
        if (EffectOutcome::SKIPPED !== $outcome->status) {
            return;
        }
        $entry = &$this->entry((string) $outcome->cause, (string) $outcome->missing);
        ++$entry['raw'];
        $entry['distinct'][$outcome->number . ' ' . $outcome->effect] = true;
        $entry['cards'][$outcome->number] = true;
        $entry['windows'][$outcome->window] = ($entry['windows'][$outcome->window] ?? 0) + 1;
        $entry['games'][$game] = true;
        if (null !== $outcome->node && str_contains($outcome->node, ' ')) {
            $entry['causedBy'][strstr($outcome->node, ' ', true)] = true;
        }
    }

    /** @return array<string, mixed> */
    private function &entry(string $cause, string $missing): array
    {
        $key = $cause . "\0" . $missing;
        $this->missing[$key] ??= ['cause' => $cause, 'missing' => $missing, 'raw' => 0, 'distinct' => [],
            'unoffered' => [], 'cards' => [], 'windows' => [], 'games' => [], 'causedBy' => []];

        return $this->missing[$key];
    }

    /** @return array<string, mixed> */
    private function &card(string $number): array
    {
        $this->cards[$number] ??= [];
        $this->cards[$number] += ['executed' => 0, 'skipped' => [], 'notActivated' => [], 'unoffered' => []];

        return $this->cards[$number];
    }
}
