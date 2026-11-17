<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Card;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * THE PORT from the engine to the CardAst artefacts: what the compiler READ in a card's text, by card number.
 *
 * <a id="le-port"></a>
 * The engine executes what the artefact says, never a case per card (CADRAGE.md#lecons, point 4). Its first question
 * is the narrowest one: the activation windows of a card's text effects (`text[].windows[].keyword` of
 * `Resources/Knowledge/CardAst/{number}.json`), which tell whether an Event has `[Principale]` and so may be activated
 * from the hand in the Main phase (6.5.3.1, 10.2.3.1). The `[Trigger]` section is not read: a `[Main]` reached
 * through a `[Trigger]` is 10.2.3.1.1, wave 3. The executor (fiche 3.2) extends this port with the effects themselves.
 *
 * Beside `PrintedCards`, which reads what a card PRINTS from the corpus: two ports, two sources, never merged.
 * A number without an artefact THROWS — the artefacts are generated (`make onepiece-ast-generate`), never guessed.
 */
#[Draft]
interface CompiledTexts
{
    /**
     * The window keywords of the card's text effects, in text order, one per window (`main`, `on_play`, `counter`…);
     * a window the compiler did not name is left out.
     *
     * @return list<string>
     */
    public function windows(string $number): array;
}
