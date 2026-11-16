<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **Two tallies per family** (one-piece E4/0.2): the forms it FILED, and what it met and could not file — the second
 * is never folded into the first, so a coverage is the share of what the family met, not of what it understood.
 */
final class CensusTallies
{
    /** @var array<string, FormTally> */
    private array $filed = [];

    /** @var array<string, FormTally> */
    private array $unfiled = [];

    public function file(CensusFamily $family, string $form, string $card, string $detail = ''): void
    {
        $this->filed($family)->add($form, $card, $detail);
    }

    public function reject(CensusFamily $family, string $form, string $card, string $detail = ''): void
    {
        $this->unfiled($family)->add($form, $card, $detail);
    }

    public function filed(CensusFamily $family): FormTally
    {
        return $this->filed[$family->value] ??= new FormTally();
    }

    public function unfiled(CensusFamily $family): FormTally
    {
        return $this->unfiled[$family->value] ??= new FormTally();
    }
}
