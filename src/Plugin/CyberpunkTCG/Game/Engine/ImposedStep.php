<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Engine;

/**
 * The name of a step the rules impose, nobody asked — cyberpunk E8/2.6: the steps of the pre-game setup
 * (`Setup\SetupStep`) and those of the turn (`Turn\TurnStep`) are two vocabularies of one loop (`Referee`).
 *
 * Its value is what `/advance` serves (`imposed:{value}`) and the screen animates; `rules()` the rules it applies, in
 * the order it applies them, numbered rules only.
 *
 * @property-read string $value every imposed step is a string-backed enum
 */
interface ImposedStep extends \BackedEnum
{
    /** @return non-empty-list<string> */
    public function rules(): array;
}
