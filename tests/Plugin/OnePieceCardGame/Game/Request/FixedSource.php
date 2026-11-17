<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * A TEST source: it offers the actions it was built with, whatever the state — it implements no rule. It shows how a
 * rule fiche plugs into the contract without inventing a rule in `src/`.
 */
final readonly class FixedSource implements LegalActionSource
{
    /** @param list<LegalAction> $actions */
    public function __construct(
        private RequestKind $kind,
        private array $actions,
    ) {
    }

    public function answers(): RequestKind
    {
        return $this->kind;
    }

    public function actions(LiveGame $game): array
    {
        return $this->actions;
    }
}
