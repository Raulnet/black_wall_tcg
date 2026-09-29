<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **411.1 / 355.10.e / 416 — « *Each player chooses 2 units, 2 gear, 2 runes, and 2 cards in their
 * hands. Recycle the rest.* »** (`Divine Judgment`, task-162) et « *Each player chooses a unit they
 * control. Kill the rest.* » (`Cataclysmic Duel`).
 *
 * ```
 * 411.1.    Game Actions may be the responsibility of up to one player. …
 * 355.10.e. It is part of a set of objects chosen in whole or in part by other players. …
 * 359.3.e.11. Instructions that can be partially followed are followed as much as possible …
 * 416.4.    When Recycling is part of an effect, a player must Recycle as many cards as possible …
 * ```
 *
 * <a id="garder-le-reste"></a>
 * ## Chaque siège GARDE, et c'est le reste qui subit
 *
 * La forme de `Cull the Weak` (`EffectStep` `#chaque-siege-designe`) retournée : là chaque siège
 * désigne ce qui MEURT, ici ce qui RESTE, et l'action tombe sur le complément. Ce n'est pas une cible
 * (355.10.e) : rien n'est demandé à l'étape 2, chaque siège choisit en résolution, dans l'ordre du
 * tour à partir du Turn Player (303.2.a), une population après l'autre et un objet à la fois
 * (`kept:{rang}:{siège}:{population}:{n}`, 355.15 — opaque, aucun schéma).
 *
 * Une population porte un NOMBRE (« *2 units* ») : un siège qui en a autant ou moins les garde tous
 * sans qu'on lui demande (359.3.e.11 — une question à réponse unique ne se pose pas). L'action du
 * reste est unique pour tout le pas (`kill` ou `recycle`), comme le texte l'écrit (« *the rest* »).
 */
final readonly class EachSeatKeepsInstruction implements CompiledInstruction
{
    /**
     * @param list<array{requirement: TargetRequirement, count: int}> $populations ce que chaque
     *                                                                            siège garde, lu
     *                                                                            depuis SES objets
     * @param ExecutableEffect $rest ce qui arrive au complément — `kill` (428) ou `recycle` (416)
     */
    public function __construct(
        public array $populations,
        public ExecutableEffect $rest,
    ) {
        if ($populations === []) {
            throw new \LogicException('Rule 411.1: each player keeps at least one population.');
        }

        if (!in_array($rest, [ExecutableEffect::Kill, ExecutableEffect::Recycle], true)) {
            throw new \LogicException('Rule 411.1: only a kill or a recycle falls on the rest.');
        }

        foreach ($populations as $population) {
            if ($population['count'] < 1) {
                throw new \LogicException('Rule 411.1: a player keeps at least one object of a population.');
            }
        }
    }

    /** 355.15 — la clef du n-ième objet qu'un siège garde d'une population. */
    public static function keptKey(int $rank, int $seatIndex, int $population, int $ordinal): string
    {
        return sprintf('kept:%d:%d:%d:%d', $rank, $seatIndex, $population, $ordinal);
    }

    /**
     * Ce qu'un siège a déjà gardé d'une population, dans l'ordre de ses réponses.
     *
     * @param array<string, mixed> $choices
     *
     * @return list<string>
     */
    public static function keptAt(array $choices, int $rank, int $seatIndex, int $population): array
    {
        $kept = [];

        for ($ordinal = 0; is_string($choices[self::keptKey($rank, $seatIndex, $population, $ordinal)] ?? null); ++$ordinal) {
            $kept[] = (string) $choices[self::keptKey($rank, $seatIndex, $population, $ordinal)];
        }

        return $kept;
    }

    public function rule(): string
    {
        return '411.1';
    }

    public function label(): string
    {
        return 'each_seat_keeps:' . $this->rest->value;
    }

    /** `false` — 355.10.e : un ensemble choisi par d'autres joueurs n'est pas une cible. */
    public function needsTarget(): bool
    {
        return false;
    }

    public function choosesFromHand(): bool
    {
        return false;
    }

    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
