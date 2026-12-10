<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * <a id="le-lecteur"></a>
 * The port the engine reads a card's abilities by — cyberpunk E8/1.6: the lines its CardAst carries, never its text.
 *
 * {@see KnowledgeAbilities} reads the artifacts `cyberpunk:ast:generate` writes (`Resources/Knowledge/CardAst/`) and
 * never compiles in a game; {@see ArtifactAbilities} reads artifacts already in memory (the register of the engine
 * compiles the corpus, as the coverage of the compiler does); a test writes its own by hand. `$card` is the `$card` of
 * a `State\CardInstance`, the slug of the card in the corpus.
 */
interface Abilities
{
    /** The lines of this card; throws {@see UnreadableAbilities}, naming it, when it has no readable artifact. */
    public function abilities(string $card): CardAbilities;
}
