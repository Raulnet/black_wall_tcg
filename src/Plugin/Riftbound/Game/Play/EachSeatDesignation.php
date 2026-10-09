<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Effect\EachSeatKeepsInstruction;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **412.1 / 355.10.e — « *Each player kills one of THEIR units* »** (`Cull the Weak`, `Acceptable
 * Losses`, task-154) : ce que CHAQUE siège a le droit de désigner, et le lecteur UNIQUE de cette
 * population.
 *
 * ```
 * 412.1.    Game Actions may be the responsibility of up to one player. The player that performs
 *           the Game Action is responsible for it. Example: Cull the Weak is a spell that reads
 *           "Each player kills one of their units." When the spell resolves, each player chooses
 *           a unit they control and kills it. …
 * 355.10.e. It is part of a set of objects chosen in whole or in part by other players. e.g., "Each
 *           player kills a unit they control" does not target. Each player, including the one who
 *           played the spell, chooses a unit to kill as the spell or ability resolves.
 * ```
 *
 * <a id="pas-une-cible"></a>
 * ## Ce n'est PAS une cible, et c'est ce qui décide du moment
 *
 * La 355.10.e range l'ensemble hors du ciblage : rien n'est désigné à l'étape 2, chaque siège
 * choisit **en résolution** ({@see SuspensionStage::EachSeatChoice}), dans l'ordre du tour à partir
 * du Turn Player (303.2.a), la forme de `Promising Future` (`PlayCard` `#chaque-siege-regarde`).
 * Un siège sans objet éligible ne répond rien (359.3.e.11), et les objets désignés meurent ENSEMBLE
 * une fois le dernier siège passé — une instruction, un instant.
 *
 * **Trois lecteurs, une population** : la boucle qui décide s'il faut demander (`PlayCard`),
 * l'énumérateur qui sert l'offre (`RiftboundEachSeatChoice`) et la garde de la réponse passent tous
 * par {@see self::candidates()} — `#jamais-deux-listes`.
 */
final readonly class EachSeatDesignation
{
    public function __construct(
        // §7.3 — la seule porte que `Game/` ait vers le corpus, celle de `PoolCandidates`.
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * **Les objets du Board que ce siège peut désigner** (107.1.c, 189) — ceux qu'il CONTRÔLE quand la
     * clause le dit —, les Bases d'abord puis les Battlefields dans leur ordre.
     *
     * **`King's Edict`** (task-161, `EffectStep` `#les-autres-choisissent`) : la population se lit
     * depuis un AUTRE siège que celui qui désigne (« *a unit YOU don't control* », le contrôleur du
     * sort — `$describedFor`), et un objet déjà désigné à ce rang n'est plus offert (`$alreadyChosen`).
     *
     * @param int|null     $describedFor  740.1.a — le siège du point de vue duquel le contrôleur se
     *                                    lit, `null` pour le siège qui désigne
     * @param list<string> $alreadyChosen « *that hasn't been chosen for this spell* »
     * @param string|null  $nearSource    <a id="ici"></a> 359.3.f.1 (task-185) — « *one of their units
     *                                    HERE* » (`Atakhan`) : la source dont la Location borne la
     *                                    population ; une source qui n'est plus à aucune Location n'a
     *                                    pas d'« ici », donc rien n'est admis
     *
     * @return list<CardInstance>
     */
    public function candidates(
        Boardgame $game,
        int $seatIndex,
        TargetRequirement $requirement,
        ?int $describedFor = null,
        array $alreadyChosen = [],
        ?string $nearSource = null,
        // 355.4.a / 448.1 (task-192) — `PlayCard::eachSeatViewpoint()` : la destination d'un Move, où
        // une unité déjà présente n'a aucun Move légal.
        ?string $awayFrom = null,
    ): array {
        $viewpoint = $describedFor ?? $seatIndex;
        $here = $nearSource === null ? null : $game->locationOf($nearSource);

        // 412.1 — « *2 cards in THEIR hands* » (`Divine Judgment`, task-162, `#une-main-gardee`) : la
        // main du siège qui désigne, zone privée (108.7) — la seule population hors du Board.
        if ($requirement->zone === TargetZone::Hand) {
            return array_values(array_filter(
                $game->player($seatIndex)->hand->cards(),
                fn (CardInstance $card): bool => array_filter(
                    $this->printed->cardTypesOf($card),
                    static fn (string $type): bool => $requirement->admitsType($type),
                ) !== [] || $requirement->cardTypeIds === [],
            ));
        }

        $board = [];

        foreach ($game->players() as $player) {
            $board = [...$board, ...$player->base->cards()];
        }

        foreach ($game->battlefields() as $battlefield) {
            $board = [...$board, ...$battlefield->units->cards()];
        }

        // 740.1.a — « *one of THEIR units* » borne aux siens, « *a unit* » (`Whirlwind`, task-155) ne
        // borne rien : le contrôleur se lit relativement au siège qui désigne.
        return array_values(array_filter(
            $board,
            fn (CardInstance $card): bool => ($requirement->controller?->admits(
                $viewpoint,
                $card->controllerIndex(),
            ) ?? true)
                && !in_array($card->instanceId, $alreadyChosen, true)
                && ($nearSource === null || ($here !== null && $game->locationOf($card->instanceId) === $here))
                && ($awayFrom === null || $game->locationOf($card->instanceId) !== $awayFrom)
                && array_filter(
                    $this->printed->cardTypesOf($card),
                    static fn (string $type): bool => $requirement->admitsType($type),
                ) !== [],
        ));
    }

    /**
     * <a id="la-question-de-garder"></a>
     * **412.1 / 359.3.e.11 — la prochaine question de « *each player chooses N … Recycle the rest* »**
     * (`EachSeatKeepsInstruction` `#garder-le-reste`) : le premier siège, dans l'ordre reçu, dont une
     * population n'est pas encore gardée en entier, avec ce qu'il peut encore garder.
     *
     * Une population dont le siège a autant d'objets que le nombre, ou moins, est gardée ENTIÈRE sans
     * question — une question à réponse unique ne se pose pas —, donc rien n'y est écrit : c'est une
     * fonction pure de l'item et du plateau, que la boucle, l'offre et la garde lisent identiquement
     * (`#jamais-deux-listes`).
     *
     * @return array{seatIndex: int, population: int, remaining: int, candidates: list<CardInstance>}|null
     */
    public function keepingQuestion(
        Boardgame $game,
        ChainItem $item,
        EachSeatKeepsInstruction $keeps,
        int $rank,
    ): ?array {
        foreach (self::turnOrder($game) as $seatIndex) {
            foreach ($keeps->populations as $index => $population) {
                $all = $this->candidates($game, $seatIndex, $population['requirement']);

                if (count($all) <= $population['count']) {
                    continue;
                }

                $kept = EachSeatKeepsInstruction::keptAt($item->choices(), $rank, $seatIndex, $index);

                if (count($kept) >= $population['count']) {
                    continue;
                }

                return [
                    'seatIndex' => $seatIndex,
                    'population' => $index,
                    'remaining' => $population['count'] - count($kept),
                    'candidates' => array_values(array_filter(
                        $all,
                        static fn (CardInstance $card): bool => !in_array($card->instanceId, $kept, true),
                    )),
                ];
            }
        }

        return null;
    }

    /**
     * **« *the rest* »** — ce que personne n'a gardé : pour chaque siège et chaque population, ses
     * objets moins ceux qu'il a gardés (une population sous son nombre est gardée entière).
     *
     * @return list<CardInstance>
     */
    public function theRest(
        Boardgame $game,
        ChainItem $item,
        EachSeatKeepsInstruction $keeps,
        int $rank,
    ): array {
        $rest = [];

        foreach (self::turnOrder($game) as $seatIndex) {
            foreach ($keeps->populations as $index => $population) {
                $all = $this->candidates($game, $seatIndex, $population['requirement']);

                if (count($all) <= $population['count']) {
                    continue;
                }

                $kept = EachSeatKeepsInstruction::keptAt($item->choices(), $rank, $seatIndex, $index);

                foreach ($all as $card) {
                    if (!in_array($card->instanceId, $kept, true)) {
                        $rest[] = $card;
                    }
                }
            }
        }

        return $rest;
    }

    /**
     * 303.2.a — les sièges dans l'ordre du tour, à partir du Turn Player.
     *
     * @return list<int>
     */
    private static function turnOrder(Boardgame $game): array
    {
        $count = count($game->players());
        $seats = [];

        for ($offset = 0; $offset < $count; ++$offset) {
            $seats[] = ($game->turnPlayerIndex() + $offset) % $count;
        }

        return $seats;
    }

    /** 417.1.b / 161.2.b — une rune se recycle sous le RUNE Deck, pas sous le Main Deck. */
    public function isRune(CardInstance $card): bool
    {
        return in_array('rune', $this->printed->cardTypesOf($card), true);
    }

    /**
     * **417.5.a / ⚖️ n°2 de la task-175 (option A) — ces cartes portent-elles toutes les MÊMES
     * domaines imprimés ?** Deux runes identiques recyclées ensemble ne font aucune différence
     * observable, donc leur ordre ne se demande pas.
     *
     * @param list<CardInstance> $cards
     */
    public function sameDomains(array $cards): bool
    {
        $signatures = [];

        foreach ($cards as $card) {
            $domains = $this->printed->domainsOf($card);
            sort($domains);
            $signatures[implode(',', $domains)] = true;
        }

        return count($signatures) <= 1;
    }

    /**
     * **355.15 — la clef sous laquelle un siège a désigné son objet.** Une chaîne vide dit « rien à
     * désigner » (359.3.e.11) : le siège a répondu, et rien ne mourra pour lui.
     */
    public static function key(int $rank, int $seatIndex): string
    {
        return sprintf('designated:%d:%d', $rank, $seatIndex);
    }

    /**
     * **« *that hasn't been chosen for this spell* »** (`King's Edict`, task-161) — les objets que les
     * sièges ont déjà désignés à ce rang, lus sur les choix de l'item (355.15).
     *
     * @param array<string, mixed> $choices
     *
     * @return list<string>
     */
    public static function chosenAt(array $choices, int $rank): array
    {
        $prefix = sprintf('designated:%d:', $rank);
        $chosen = [];

        foreach ($choices as $key => $value) {
            if (str_starts_with((string) $key, $prefix) && is_string($value) && $value !== '') {
                $chosen[] = $value;
            }
        }

        return $chosen;
    }
}
