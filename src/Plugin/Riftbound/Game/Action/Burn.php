<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **440 — Burn**, la Game Action qui emmène les N cartes du **dessus du Main Deck** au Trash.
 *
 * ```
 * 440.1.   Burning is the act of moving cards from the top of a player's Main Deck to their trash.
 * 440.1.a. "When you burn" abilities or other Triggered Abilities that trigger on burning are
 *          executed after burning has occurred.
 * 440.2.   This action is formatted as "Burn X."
 * 440.2.a. X is the number of cards to be Burned.
 * 440.3.   Burning is a Limited Action.
 * 440.3.a. Players may only Burn cards when directed to by game effects or costs.
 * 440.4.   When Burning is part of an effect, then a player must Burn as many cards as possible.
 *          If instructed to burn more cards than they have in their main deck, they burn that many
 *          cards, burn out and then burn the rest. See rule 431. Burn Out.
 * ```
 *
 * <a id="la-forme-de-la-pioche"></a>
 * ## La 440.4 est la 431.1.b, et c'est `TurnDraw` mot pour mot
 *
 * ```
 * 431.1.b. If a player must put one or more cards from their Main Deck in any other zone, such as
 *          the Trash, in excess of the number of cards in their deck they will do so as much as
 *          possible, perform this action, and then complete the remaining number required.
 * ```
 *
 * Trois temps, et ce sont exactement ceux de la 413.4 que `TurnDraw` séquence pour la pioche :
 * prendre ce qu'on peut (431.2.a), faire le Burn Out (431.2.b et 431.2.c, que
 * {@see BurnOut::forPlayer()} porte), puis **achever** depuis le deck reconstitué (431.2.d).
 *
 * <a id="on-rebrule-ce-quon-vient-de-bruler"></a>
 * **Le deck reconstitué contient les cartes qu'on vient de brûler**, et ce n'est pas un effet de
 * bord : la 431.2.b recycle **tout** le Trash dans le Main Deck, et un « *Burn 3* » sur un deck de
 * deux a mis ces deux cartes-là au Trash une ligne plus tôt. Le règlement le veut ainsi — il n'y a
 * pas de « sauf ce que l'action en cours vient d'y mettre » —, et l'exemple de la 431.2.d le
 * confirme pour la pioche. La conséquence à ne pas trouver surprenante : après un « *Burn 3* » sur
 * un deck de deux, le Trash porte **une** carte et non trois.
 *
 * <a id="qui-brule"></a>
 * ## QUI brûle est un argument, et la règle le tranche
 *
 * « *When **you** play me, [Burn 2]* » brûle le **contrôleur** de la capacité (411, le siège de la
 * résolution), ce que l'exécuteur passe déjà à chaque handler. « *Choose a player. **They** [Burn
 * 1]* » (`Blade Twirler`, ven-002-166) brûle un joueur **désigné**, ce qu'aucun énumérateur de ce
 * moteur ne sait faire : la carte reste refusée au-dessus, et cette classe n'a pas à connaître la
 * différence — elle reçoit un siège.
 *
 * <a id="le-plafond"></a>
 * ## La boucle est bornée par `amount`, et cette borne est NATURELLE
 *
 * Un deck vide **et** un trash vide (431.3) refont un Burn Out par carte restante, chacun donnant
 * un point : la 431.3.a en fait la boucle voulue (« *until an opponent passes the Victory Score* »)
 * plutôt qu'une erreur. Le nombre de tours est donc borné par `amount` — un Burn Out ne s'obtient
 * qu'en devant une carte, et on n'en doit jamais plus qu'on n'en a demandé.
 *
 * **C'est ce qui distingue ce site de `TurnDraw`**, dont la boucle n'a aucune borne naturelle (elle
 * réessaie jusqu'à avoir pioché) et qui se donne donc le Victory Score plus un, en **levant**
 * au-delà. Ici la borne est le paramètre lui-même : rien à lever, et un Burn qui rend moins de
 * cartes que demandé est exactement le « *as many as possible* » de la 440.4 sur un joueur qui n'a
 * plus rien.
 */
final readonly class Burn
{
    public function __construct(
        // 186.1 / 124.1 — le point de passage unique d'un changement de zone ({@see ZoneTransfer}) :
        // une carte brûlée franchit la frontière du Board comme une carte défaussée.
        private ZoneTransfer $zones,
        // 431.2.b / 431.2.c — le collaborateur, pas une seconde écriture de la règle.
        private BurnOut $burnOut,
    ) {
    }

    /**
     * **440.1 + 440.4** — brûler `$amount` cartes, Burn Out compris.
     *
     * Le **dessus** du Main Deck est la **fin** de la liste (`Zone::add()`), la même lecture que
     * `Draw::fromMainDeck()` et que `RiftboundPredictChoice::topOf()`. Les cartes partent au Trash
     * de leur **propriétaire** (127.1), la distinction que `Discard` et `Kill` tiennent déjà.
     *
     * **Aucun événement n'est crié ici** : la 440.1.a demande « *after burning has occurred* »,
     * c'est-à-dire après le dernier déplacement, et c'est l'appelant qui tient ce moment
     * ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#un-cri-par-acte`). Le crier par
     * carte ferait partir deux fois une écoutante pour une seule instruction.
     *
     * @return array{burned: list<CardInstance>, burnOuts: list<array{recycled: int, pointTo: int}>}
     *                                          les cartes réellement parties au Trash, dans l'ordre
     *                                          où elles ont quitté le dessus, et chaque Burn Out
     *                                          qu'il a fallu — la forme de `TurnDraw::forSeat()`,
     *                                          parce que c'est la même règle vue de l'autre bout
     */
    public function perform(Boardgame $game, int $seatIndex, int $amount): array
    {
        $burned = [];
        $burnOuts = [];

        // Le plafond de boucle est `amount` et rien d'autre (`#le-plafond`) : on ne peut devoir
        // qu'une carte de plus par carte encore due, donc un Burn Out de plus par carte encore due.
        // C'est ce qui distingue ce site de `TurnDraw`, qui boucle jusqu'à avoir pioché et se borne
        // au Victory Score : ici la boucle a une borne NATURELLE, et un deck comme un trash vides
        // (431.3) la font simplement atteindre — « *as many as possible* » vaut alors zéro.
        while (count($burned) < $amount && count($burnOuts) < $amount) {
            // 431.2.a / 440.4 — « *as many cards as possible* » d'abord.
            $burned = [...$burned, ...$this->fromTopOfDeck($game, $seatIndex, $amount - count($burned))];

            if (count($burned) >= $amount) {
                break;
            }

            // 431.2.b / 431.2.c — le Trash repart sous le deck et un adversaire gagne un point.
            $burnOuts[] = $this->burnOut->forPlayer($game, $seatIndex);

            if ($game->isGameOver()) {
                // 431.3.c.1 — « *The player wins immediately, without needing to wait for a cleanup
                // to occur.* » Achever le Burn ensuite serait du jeu après une victoire, ce que
                // `TurnDraw` refuse déjà au même endroit.
                break;
            }
        }

        return ['burned' => $burned, 'burnOuts' => $burnOuts];
    }

    /**
     * Ce que le deck peut donner tout de suite, jamais plus — 440.4 « *as many as possible* ».
     *
     * @return list<CardInstance>
     */
    private function fromTopOfDeck(Boardgame $game, int $seatIndex, int $count): array
    {
        $player = $game->player($seatIndex);
        $burned = [];

        for ($i = 0; $i < $count; $i++) {
            $cards = $player->mainDeck->cards();
            if ($cards === []) {
                break;
            }

            $top = $cards[count($cards) - 1];
            $player->mainDeck->remove($top->instanceId);
            $this->zones->into($top, ZoneId::Trash, $game->player($top->ownerIndex())->trash);
            $burned[] = $top;
        }

        return $burned;
    }
}
