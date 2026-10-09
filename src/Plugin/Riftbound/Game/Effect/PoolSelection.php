<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Play\MightBound;

/**
 * **425 / 437 / 355.3 — CHOISIR une carte dans un LOT que l'on vient de regarder**, puis faire du
 * reste ce que la carte dit (task-136).
 *
 * ```
 * 425.1.     Revealing is the act of presenting a card to all players from a zone that one or
 *            more players do not have access to the information of.
 * 425.1.a.2. Cards remain in the zone they are being Revealed from.
 * 437.1.     … looks at that many cards from the top of their Main Deck …
 * 437.1.a.   … they may Recycle any number of them …
 * 108.2.a.   A player's Main Deck is Private Information.
 * ```
 *
 * <a id="le-lot-est-un-prefixe"></a>
 * ## Le lot est un PRÉFIXE du Main Deck, jamais une zone et jamais un champ stocké
 *
 * ⚖️ n°1 de la task-136, option A : les N cartes regardées **sont** les N premières du dessus, et
 * elles se relisent à chaque question ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPredictChoice}
 * `#rien-nest-stocke`). La 425.1.a.2 les laisse dans leur zone et la 340.1 interdit qu'autre chose
 * se produise pendant la résolution, donc rien ne peut les déplacer entre le regard et la réponse.
 *
 * **La conséquence qui rend « *the rest* » gratuit** : ce qui sort du lot en sort par le dessus,
 * donc ce qui reste est encore **contigu au dessus** — « le reste » vaut les `N - 1` premières
 * cartes une fois la carte prise, et les `N` quand on n'en prend aucune. Un `lookedAt[]` sur le
 * plateau aurait été une seconde vérité à tenir d'accord avec l'ordre du deck, et **aucun schéma ne
 * monte**.
 *
 * <a id="un-seul-rang"></a>
 * ## UN pas, et c'est ce qui rend le « *you may* » de tête honnête
 *
 * « *You may reveal the top 2 … You may play one. Then recycle the rest.* » (`Rek'Sai, Swarm
 * Queen`) et « *you may exhaust me to reveal …* » (`Void Burrower`) mettent une porte devant TOUT
 * le geste. Une suspension porte UN rang (schéma 1.15), donc décliner ne saurait pas combien de
 * pas sauter : le regard, la prise et le reste vivent au **même rang**, et la porte est le drapeau
 * `optional` (383.3.a.3) ou la {@see CostGatedInstruction} de ce pas-là.
 *
 * Deux arrêts se succèdent alors au même rang, ce que la task-88 a écrit pour un `play`
 * ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#deux-questions-un-rang`) et la task-99 pour
 * un regard : le oui/non, puis **laquelle** (437.1), puis — quand la carte jouée est une unité que
 * plusieurs cases accueillent — **où** (355.2.a).
 *
 * <a id="le-masquage-suit-le-regard"></a>
 * ## Le masquage suit la FORME du regard, jamais l'arrêt
 *
 * `reveal` (425.1) présente « *to all players* », donc les candidates voyagent aux **deux** sièges —
 * la stance de la main révélée (425.3.a, task-99). `predict`/« *Look at* » (108.2.a) ne présente
 * rien, donc elles sont servies au **seul** siège attendu. C'est la discipline de la task-114 :
 * l'arrêt est le même, ce qui décide est ce que la carte a fait avant lui.
 */
final readonly class PoolSelection
{
    /**
     * @param int      $size     combien de cartes du dessus le lot contient (425.3, 437.1)
     * @param bool     $public   425.1 — le lot a été RÉVÉLÉ (donc les candidates sont publiques) ;
     *                           `false` quand il a seulement été REGARDÉ (108.2.a)
     * @param bool     $optional 355.13 — « *You may play one* » : `predict:{rang}:keep` est offert,
     *                           et zéro est une réponse (437.1.a lue pour ce geste). `false` quand
     *                           la carte écrit « *Put 1 into your hand* » — il n'y a rien à décliner
     * @param PoolRest $rest     ce que la carte fait des cartes NON prises
     * @param list<string> $cardTypeIds 355.9 — les classifications que la prise admet, `[]` quand la
     *                                  carte n'en nomme aucune (`#une-prise-typee`)
     * @param list<string> $untilCardTypeIds 432.1.c — les classifications qui ARRÊTENT la révélation
     *                                       (`#jusqua-un-type`), `[]` pour un lot de taille imprimée
     */
    public function __construct(
        public int $size,
        public bool $public,
        public bool $optional,
        public PoolRest $rest,
        /**
         * <a id="une-prise-typee"></a>
         * **355.9 — « *You may banish a UNIT from among them* »** (`Reinforce`, task-145) : la prise
         * est bornée par une classification, lue par le lecteur unique de la population
         * ({@see PoolCandidates::forStep()}). `[]` veut dire « la carte n'en nomme aucune » — la
         * forme des quatre cartes de la task-136.
         */
        public array $cardTypeIds = [],
        /**
         * <a id="garder-pour-plus-tard"></a>
         * **437.1 / 420.3 — « *chooses one, then recycles the rest* », joué PLUS TARD** (`Promising
         * Future`, task-150, ⚖️ n°1 option A) : la carte désignée n'est ni jouée ni déplacée à ce
         * rang, elle RESTE au dessus du Main Deck — le reste parti au fond, c'est elle qui l'est — et
         * sa désignation est figée par siège dans les choix de l'item (`predict:{rang}:{siège}`,
         * 355.15). Le `play` d'un rang suivant la relit.
         */
        public bool $holdsForLater = false,
        /**
         * <a id="jusqua-un-type"></a>
         * **432.1.c — « *reveal cards from the top … UNTIL you reveal a unit* »** (`Dazzling
         * Aurora`, task-154) : la taille du lot n'est pas imprimée, elle se LIT au deck à
         * l'exécution — jusqu'à la première carte de l'une de ces classifications comprise, tout le
         * deck quand aucune ne l'est (432.1.c : « *as many as possible* », sans Burn Out). `$size`
         * n'est alors qu'un plancher, et le lecteur unique de la taille est
         * {@see PoolCandidates::sizeOf()}. `[]` partout ailleurs : un lot de taille imprimée.
         */
        public array $untilCardTypeIds = [],
        /**
         * <a id="une-borne-de-might"></a>
         * **« *a unit … that has Might up to 1 more than the killed unit* »** (`Baited Hook`,
         * task-158) : la prise est bornée par la Might d'un objet qu'un rang ANTÉRIEUR a désigné,
         * plus une marge ({@see MightBound} `#une-marge`). Le lot est dans le Main Deck et le tué
         * au Trash : deux zones hors du Board, donc deux Might IMPRIMÉES (711), lues par
         * {@see PoolCandidates::forStep()}. `null` partout ailleurs.
         */
        public ?MightBound $mightBound = null,
        /**
         * <a id="le-lot-dun-autre"></a>
         * **425.1 / 425.1.a.2 — « *Each OPPONENT reveals the top card of THEIR Main Deck* »** (`Blind
         * Fury`, task-161) : le lot est au dessus du deck de l'ADVERSAIRE, le choix au contrôleur. Le
         * moteur est un Duel (1v1), donc « *each opponent* » en nomme un. La carte prise quitte ce deck
         * pour le Bannissement de SON propriétaire (428.1, 108.6.a), le reste retourne sous ce même
         * deck (417.1.c). Lu par {@see self::deckOf()}, le lecteur unique du siège dont on regarde le
         * deck. `false` partout ailleurs.
         */
        public bool $fromOpponent = false,
    ) {
        if ($size < 1) {
            throw new \InvalidArgumentException('Rule 437.1: a looked-at pool holds at least one card.');
        }
    }

    /**
     * **`#le-lot-dun-autre` — le siège dont le Main Deck porte ce lot**, pour le siège qui choisit.
     * Les deux ne diffèrent que sous `$fromOpponent`.
     */
    public function deckOf(\App\Plugin\Riftbound\Game\Boardgame $game, int $chooserIndex): int
    {
        return $this->fromOpponent ? $game->opponentOf($chooserIndex)->index : $chooserIndex;
    }

    /** 432.1.c — la taille de ce lot se lit-elle au deck (`#jusqua-un-type`) ? */
    public function revealsUntil(): bool
    {
        return $this->untilCardTypeIds !== [];
    }

    /**
     * **355.15 — la clef sous laquelle un siège a désigné sa carte GARDÉE** (`#garder-pour-plus-tard`).
     * Une chaîne vide dit « rien n'a pu être désigné » (420.3.c) : le siège a répondu, et il n'y a
     * rien à jouer pour lui.
     */
    public static function heldKey(int $rank, int $seatIndex): string
    {
        return sprintf('predict:%d:%d', $rank, $seatIndex);
    }

    /** **La clef qui dit que ce siège a DÉJÀ joué sa carte gardée**, au rang du `play` (303.2.a). */
    public static function playedKey(int $rank, int $seatIndex): string
    {
        return sprintf('played:%d:%d', $rank, $seatIndex);
    }
}
