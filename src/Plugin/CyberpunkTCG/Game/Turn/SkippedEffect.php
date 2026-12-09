<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

/**
 * <a id="effet-saute"></a>
 * One effect a step did not resolve — cyberpunk E8/2.7, ADR 0692: WHICH card (`$card`, its identity in the game, and
 * `$printed`, the card of the corpus it is) and WHAT genre of effect ([`SkippedGenre`](SkippedGenre.php), with its
 * rule). It is the one form by which a step says « effect skipped »: an answer carries the list
 * ([`Played::$skipped`](Played.php)), the view of the step serves it (`skipped`), and the measure of a game (fiche 5.2)
 * counts it by genre and by card — the backlog of the palier C.
 *
 * Nothing of it is stored in the state: it is rederived by playing the fact again from the state before it. Every card
 * it names is public at that moment (a Legend called is face up, a card played is revealed).
 */
final readonly class SkippedEffect
{
    public function __construct(
        public string $card,
        public string $printed,
        public SkippedGenre $genre,
    ) {
    }

    /** @return array{card: string, printed: string, genre: string, rule: string} */
    public function toArray(): array
    {
        return [
            'card' => $this->card,
            'printed' => $this->printed,
            'genre' => $this->genre->value,
            'rule' => $this->genre->rule(),
        ];
    }
}
