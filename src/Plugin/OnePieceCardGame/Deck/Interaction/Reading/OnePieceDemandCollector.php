<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionDemand;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionUnread;

/**
 * What the demand readers of one card find — one-piece E8/2.1. One demand per composed key, side and node: a node
 * read twice (an effect's condition read for its first instruction) is kept once.
 */
final class OnePieceDemandCollector
{
    /** @var array<string, OnePieceInteractionDemand> */
    private array $demands = [];

    /** @var array<string, OnePieceInteractionUnread> */
    private array $unread = [];

    /** @param array<string, mixed>|null $description */
    public function demand(
        OnePieceAstSpot $spot,
        string $form,
        OnePieceInteractionSide $side,
        ?string $value = null,
        ?array $description = null,
        ?string $key = null,
    ): void {
        $key ??= null === $value ? $form : $form . ':' . $value;
        $this->demands[implode('|', [$key, $side->value, $spot->nodeId()])] = new OnePieceInteractionDemand(
            $form,
            $key,
            $side,
            $value,
            $spot->printed(),
            $spot->effectId(),
            $spot->nodeId(),
            $description,
        );
    }

    public function unread(OnePieceAstSpot $spot, string $reason, string $form, string $detail = ''): void
    {
        $this->unread[implode('|', [$reason, $form, $detail, $spot->nodeId()])] = new OnePieceInteractionUnread(
            $reason,
            $form,
            $detail,
            $spot->printed(),
            $spot->effectId(),
            $spot->nodeId(),
        );
    }

    /** A demand whose form the dictionary does not declare on its side, named instead of kept. */
    public function outside(OnePieceInteractionDemand $demand): void
    {
        $this->unread[implode('|', ['outside', $demand->key, $demand->side->value, $demand->node])] =
            new OnePieceInteractionUnread(
                OnePieceInteractionUnread::OUTSIDE,
                $demand->form,
                $demand->side->value,
                $demand->printed,
                $demand->effect,
                $demand->node,
            );
    }

    /** @return list<OnePieceInteractionDemand> */
    public function demands(): array
    {
        return array_values($this->demands);
    }

    /** @return list<OnePieceInteractionUnread> */
    public function unreadEntries(): array
    {
        return array_values($this->unread);
    }
}
