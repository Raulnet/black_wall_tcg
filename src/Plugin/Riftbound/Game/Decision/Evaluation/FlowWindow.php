<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **La fenêtre sur laquelle un flux se lit** — `05-3-3` §8 : « *la fenêtre d'un flux est un tour par défaut et les
 * tours clés du Play actif quand il y en a un : deux classes côte à côte, jamais une moyenne* ».
 *
 * <a id="deux-genres"></a>
 * ## Deux genres, que rien ne fond en un
 *
 * - {@see self::oneTurn()} — du début de mon dernier tour à maintenant : deux rangs de l'historique public. Toujours
 *   disponible, aucun réglage : la règle découpe déjà la partie en tours.
 * - {@see self::keyTurns()} — les jalons d'un Play actif, les rangs de ses tours clés, nommés par l'identifiant du
 *   Play.
 *
 * **Il n'y a pas de `merge`, et il n'y en aura pas** : deux fenêtres donnent deux classes posées côte à côte, jamais
 * une fenêtre moyenne ni une fenêtre glissante de N tours — un N choisi n'aurait aucune règle qui le fonde.
 *
 * Les rangs sont ceux de {@see \App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory::upTo()} ; ce type ne les
 * lit pas, il refuse seulement un rang négatif et un ordre inversé.
 */
final readonly class FlowWindow
{
    /**
     * @param 'one_turn'|'key_turns' $kind
     * @param non-empty-list<int>    $ranks
     */
    private function __construct(
        private string $kind,
        public array $ranks,
        public ?string $playId,
    ) {
        $previous = null;
        foreach ($ranks as $rank) {
            if ($rank < 0) {
                throw new \InvalidArgumentException(sprintf('A history rank is never negative: %d.', $rank));
            }
            if (null !== $previous && $rank < $previous) {
                throw new \InvalidArgumentException(sprintf(
                    'A flow window never runs backwards: rank %d after rank %d.',
                    $rank,
                    $previous,
                ));
            }
            $previous = $rank;
        }
    }

    /** Du début de mon dernier tour (`$fromRank`) à maintenant (`$toRank`). */
    public static function oneTurn(int $fromRank, int $toRank): self
    {
        return new self('one_turn', [$fromRank, $toRank], null);
    }

    /**
     * Les jalons d'un Play actif, dans l'ordre de l'historique ; au moins un.
     *
     * @param list<int> $ranks
     */
    public static function keyTurns(string $playId, array $ranks): self
    {
        if ('' === $playId) {
            throw new \InvalidArgumentException('A key-turns window names the Play it follows.');
        }
        if ([] === $ranks) {
            throw new \InvalidArgumentException('A key-turns window names at least one rank.');
        }

        return new self('key_turns', $ranks, $playId);
    }

    /** @return 'one_turn'|'key_turns' */
    public function kind(): string
    {
        return $this->kind;
    }
}
