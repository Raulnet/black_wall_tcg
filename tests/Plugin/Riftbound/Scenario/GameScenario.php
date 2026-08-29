<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;

/**
 * One replayable scenario: **seed + decks + an ordered list of intents**, and what the engine is
 * expected to answer — the suite of step identifiers, and the facts the final state must hold.
 *
 * **It is data, and that is the whole design.** `.agent/roadmap.md` asks for a scenario test that
 * catches a skipped position of a turn, and the only way that test stays worth writing is if every
 * later slice (02 to 06) can add its own scenario by adding *one value* rather than one method of
 * a hundred lines. So a scenario declares nothing about how to run a game: the runner knows that,
 * and knows it once.
 *
 * **Decks and policies arrive as closures, not as objects**, for a reason the determinism test
 * would otherwise silently lose: it runs the same scenario twice, and reusing one `Deck` instance
 * across both runs would prove that a game replays from *the same objects* rather than from the
 * same *seed*. Rebuilding them is what makes the second run a genuine second run.
 */
final readonly class GameScenario
{
    /**
     * @param \Closure(): array{Deck, Deck}          $decks         seat 0's list, then seat 1's — the
     *                                                              order `RiftboundGameSetup` takes them in,
     *                                                              which is not the turn order (rule 115
     *                                                              draws that from the seed)
     * @param \Closure(): array<int, MulliganPolicy> $mulligans     seat index => how it answers rule 117;
     *                                                              empty means nobody is asked and setup
     *                                                              stops at 116, which leaves the turn
     *                                                              engine with nothing to walk (rule 118)
     * @param list<array{seat: int, action: string}> $intents       what a seat decides when the engine
     *                                                              stops and waits, in the order it is
     *                                                              asked. The run ends at the first
     *                                                              question this list does not answer
     * @param list<string>                           $expectedSteps the identifiers of every step the run
     *                                                              must take, in order — written by hand
     *                                                              from rules 315-317, never derived
     * @param array<string, mixed>                   $expectedFacts the facts of the final state, by the
     *                                                              keys `GameScenarioRunner` produces.
     *                                                              Partial on purpose: a scenario locks
     *                                                              what it is about
     * @param array<string, int>                     $might         `cardId => Might`, what the corpus prints
     *                                                              (142.4.b). Declared here for the same
     *                                                              reason a Total Cost is declared at the
     *                                                              call site — this path has no database
     *                                                              (`GameScenarioRunner` `#cout-declare`).
     *                                                              Empty means no unit of this board can
     *                                                              reach Lethal Damage, which is what every
     *                                                              scenario that is not about the Cleanup
     *                                                              wants
     * @param array<string, array<string, int>>      $keywords      `cardId => [keywordId => X]`, la valeur
     *                                                              des mots-clefs IMPRIMÉS que le résolveur
     *                                                              de couches applique — `[Assault X]` (807)
     *                                                              et `[Shield X]` (814). Déclarés pour la
     *                                                              raison exacte qui fait déclarer un Might :
     *                                                              ils viennent du corpus, et ce chemin n'a
     *                                                              pas de base de données
     *                                                              (`GameScenarioRunner` `#cout-declare`).
     *                                                              **Un `X` omis se déclare `1`** ici et non
     *                                                              par une absence : la 807.1.b.3 est
     *                                                              résolue par la source, et un scénario qui
     *                                                              écrirait `null` dirait « ce mot-clef n'est
     *                                                              pas là ». Vide partout ailleurs, ce qui
     *                                                              est vrai de tous les scénarios écrits
     *                                                              avant la task-23
     * @param array<string, int>                    $mightBonus    `cardId => Might Bonus imprimé` (137),
     *                                                              déclaré pour la raison exacte des deux
     *                                                              maps ci-dessus : il vient du corpus, et
     *                                                              ce chemin n'a pas de base de données.
     *                                                              **Le `+0` de la 137.2 se déclare `0`** et
     *                                                              une carte absente n'a pas de Might Bonus
     *                                                              (`PrintedCharacteristics` `#bonus`) —
     *                                                              la distinction est portée par la présence
     *                                                              de la clef, comme celle des mots-clefs.
     *                                                              Vide partout ailleurs, ce qui est vrai de
     *                                                              tous les scénarios écrits avant la
     *                                                              task-30
     * @param array<string, list<\App\Plugin\Riftbound\Game\Layers\FriendlyGrant>> $friendlyGrants
     *                                                              `cardId => accords` — ce que la passive
     *                                                              de cette carte donne aux AUTRES objets
     *                                                              amis (363, 740.1.a), déclaré pour la
     *                                                              raison exacte des trois maps ci-dessus.
     *                                                              **À QUI l'accord va n'est pas déclaré
     *                                                              ici** : les trois prédicats sont évalués
     *                                                              sur le plateau par le résolveur
     *                                                              (`LayersResolver` `#chaque-ami`), donc
     *                                                              un scénario déclare ce que la CARTE
     *                                                              imprime et jamais ce qu'un plateau en
     *                                                              fait. Vide partout ailleurs, ce qui est
     *                                                              vrai de tous les scénarios écrits avant
     *                                                              la task-43
     * @param \Closure(\App\Plugin\Riftbound\Game\Boardgame): void|null $board a state the ENGINE cannot yet
     *                                                              produce, applied once after setup and
     *                                                              before the walk. Marked damage is the
     *                                                              case that made it exist — and its
     *                                                              justification has changed: a real game
     *                                                              DOES deal damage since 355.8 got its
     *                                                              producer (task-16), but only through
     *                                                              the corpus, which this path cannot
     *                                                              read (`GameScenarioRunner`
     *                                                              `#cout-declare`). A scenario about the
     *                                                              Cleanup still has to put it there
     *                                                              itself, for the other reason.
     *                                                              **It is not a decision** — it never
     *                                                              appears in `intents`, never takes a
     *                                                              step, and a scenario that used it to
     *                                                              skip a rule would be a scenario that
     *                                                              proves nothing
     */
    public function __construct(
        public int $seed,
        public \Closure $decks,
        public \Closure $mulligans,
        public array $intents,
        public array $expectedSteps,
        public array $expectedFacts = [],
        public array $might = [],
        public array $keywords = [],
        public array $mightBonus = [],
        public array $friendlyGrants = [],
        public ?\Closure $board = null,
    ) {
    }
}
