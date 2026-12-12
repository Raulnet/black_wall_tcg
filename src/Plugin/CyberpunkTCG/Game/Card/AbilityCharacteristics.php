<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;

/**
 * <a id="deux-sources"></a>
 * The {@see CharacteristicsReader} of a game — cyberpunk E8/1.6: what is printed in the card's FIELDS (type, cost, Sell
 * Tag, Power) from the tracked corpus ({@see TrackedPrintedCorpus::printed()}), and what the card's TEXT prints from
 * its CardAst ({@see Abilities}), never from the text itself:
 *
 * - `effectText` — the card has at least one line of ability (the palier B skips its text, ADR 0692): a reminder
 *   or a line of ambiance alone is no text to resolve (E8/2.13, `mantis-blades`);
 * - `call`, `play` — one of its abilities is triggered by the keyword `call` (11.22.1) or `play` (11.24.1);
 * - `triggers` — the triggers of an attack ({@see Trigger::among()}).
 *
 * The four read on every card of the corpus what the palier B read from the English text (E8/2.5 to 2.9): the measure
 * did not move. Each card is read once.
 */
final class AbilityCharacteristics implements CharacteristicsReader
{
    /** @var array<string, Characteristics> by slug */
    private array $read = [];

    public function __construct(private readonly TrackedPrintedCorpus $corpus, private readonly Abilities $abilities)
    {
    }

    /** The tracked corpus and the artifacts of the plugin directory given. */
    public static function inPlugin(string $pluginDir, string $corpus = 'Cards/cards.json'): self
    {
        return new self(
            TrackedPrintedCorpus::fromFile($pluginDir . '/' . $corpus),
            KnowledgeAbilities::inPlugin($pluginDir),
        );
    }

    public function corpus(): TrackedPrintedCorpus
    {
        return $this->corpus;
    }

    /** The reader of the CardAst it reads the text from — what the executor reads the lines of (E8/2.12). */
    public function abilities(): Abilities
    {
        return $this->abilities;
    }

    public function characteristics(string $card): Characteristics
    {
        return $this->read[$card] ??= $this->read($card);
    }

    private function read(string $card): Characteristics
    {
        $printed = $this->corpus->printed($card);
        $abilities = $this->abilities->abilities($card);
        $named = $this->corpus->card($card);

        return new Characteristics(
            $printed->type,
            $printed->cost,
            $printed->sellTag,
            $printed->power,
            [] !== $abilities->abilityLines(),
            $abilities->triggersOn('call'),
            $abilities->triggersOn('play'),
            Trigger::among($abilities->triggers()),
            $printed->tags,
            $named->name,
            null === $named->color ? null : strtolower($named->color->value),
        );
    }
}
