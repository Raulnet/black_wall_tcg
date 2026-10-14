<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Turn\ProcedureReplacements;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Rule 431 — "taking one or more Runes from the top of a player's Rune Deck and putting them on
 * the board", the action rule 315.3.b makes outstanding twice per turn.
 *
 * Written as the game action the rulebook defines rather than as a step of the Channel Phase,
 * for the same reason `Draw` and `Recycle` are: 431.4.b says "Players may also Channel runes when
 * Game Effects direct them to do so", so the phase is its first caller and not its owner. That is
 * also why the count is a parameter — 315.3.b asks for 2, a card will ask for 1.
 *
 * **A channeled rune is a card on the board, not Energy in a pool.** The two are separate rules
 * and conflating them is the mistake this docblock exists to prevent: 431.1 moves a *card* to the
 * board, while the Rune Pool (rule 165) is filled by exhausting runes for Energy and Power, which
 * is a Discretionary Action nothing in this engine can take yet. Channeling therefore touches
 * `Player::$base` and never `Player::$powerPool` — which is also why 316.3's "each player's Rune
 * Pool empties" is a no-op today.
 *
 * **431.2.a: runes are channeled readied by default.** 431.2's "channel 1 rune exhausted" variant
 * is a card-effect stipulation, so `$exhausted` is a parameter rather than an assumption — the
 * default is the rule, the argument is the exception the corpus writes.
 *
 * **It HAS a caller since task-107**, and that is the whole point of the parameter: the turn task
 * (316.2) channels two runes readied, `EffectExecutor` channels what a card stipulates, and the two
 * share this single Game Action. One geste, one place where a rune reaches the Base — so the two
 * paths cannot drift, and the phase does not gain a step (ADR 0008).
 */
final class Channel
{
    public function __construct(
        // 370.1.b (task-232) — les Replacements d'un Channel (`#le-point-dinterception`). `null` : aucun, la lecture
        // d'un plateau monté à la main.
        private readonly ?ProcedureReplacements $replacements = null,
    ) {
    }

    /**
     * <a id="le-point-dinterception"></a>
     * **431 — le Channel d'un SIÈGE, relu par ses Replacements avant le geste** (370.1.c, task-232) : le point unique
     * que la Channel Phase (431.4.a, `RiftboundTurnEngine`) et un effet (431.4.b, `EffectExecutor`) traversent, la
     * stance de `ZoneTransfer::into()` `#vers-le-trash` — un Replacement se lit en UN endroit, pas à chaque site.
     *
     * « *Channel that many runes plus 1 exhausted rune instead* » (`Seraphic Wyvern`, `ProcedureReplacements`
     * `#channeler-plus`) : le lot remplacé est `$count` runes dans l'état que l'instruction stipule (431.2), PUIS les
     * runes de plus, épuisées. 431.3 tronque le LOT ENTIER à ce que le Rune Deck porte, et les runes épuisées sont les
     * DERNIÈRES du lot effectivement channelé (⚖️ n°3 en A) : une seule rune au Rune Deck entre donc épuisée. Un
     * Channel de zéro rune n'est pas un Channel (431.1, « *one or more* ») et n'est pas remplacé. Une fois par Channel
     * (370.2).
     *
     * @return list<CardInstance> dans l'ordre channelé
     */
    public function forSeat(Boardgame $game, int $seatIndex, int $count, bool $exhausted = false): array
    {
        $extra = $count > 0 ? ($this->replacements?->channelExtraExhausted($game, $seatIndex) ?? 0) : 0;
        $channeled = $this->fromRuneDeck($game->player($seatIndex), $count + $extra, $exhausted);

        // 431.2 — les `$extra` dernières runes du lot channelé entrent épuisées (431.3 a pu le raccourcir).
        foreach (array_slice($channeled, max(0, count($channeled) - $extra)) as $rune) {
            $rune->setExhausted(true);
        }

        return $channeled;
    }

    /**
     * Rule 431.3 — "If there aren't sufficient runes in the Rune Deck, channel as many as
     * possible." Running short is a legal outcome and not an error, so the caller learns it from
     * the length of what comes back.
     *
     * The top of an ordered Zone is the end of its list, the convention `Zone::add()` documents
     * and `Draw::fromMainDeck()` already reads the same way.
     *
     * @return list<CardInstance> in the order channeled, so the first element was the top rune
     */
    public function fromRuneDeck(Player $player, int $count, bool $exhausted = false): array
    {
        $channeled = [];

        for ($i = 0; $i < $count; $i++) {
            $runes = $player->runeDeck->cards();
            if ($runes === []) {
                break;
            }

            $top = $runes[count($runes) - 1];
            $player->runeDeck->remove($top->instanceId);
            $top->moveTo(ZoneId::Base);
            $top->setExhausted($exhausted);
            $player->base->add($top);
            $channeled[] = $top;
        }

        return $channeled;
    }
}
