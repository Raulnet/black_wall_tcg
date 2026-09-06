<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **« *If an opponent controls a stunned unit…* »** — une EXISTENCE sur le Board, décrite par la
 * même contrainte qu'une cible (355.9).
 *
 * <a id="le-meme-requirement"></a>
 * ## Pourquoi il réemploie `TargetRequirement` plutôt que trois champs à lui
 *
 * La question qu'une condition d'existence pose est **exactement** celle qu'un ciblage pose, moins
 * la désignation : « existe-t-il, sur le Board, un objet qui satisfait cette contrainte ? ».
 * `Monch` écrit « *an opponent controls a stunned unit* » et `Kennen` « *a stunned enemy unit
 * here* » — un type, un contrôleur, un état, une Location : les quatre champs que
 * {@see TargetRequirement} porte déjà.
 *
 * Écrire une seconde description de « ce qu'un objet doit être » aurait fait **deux** grammaires à
 * tenir d'accord, dont l'une deviendrait fausse à la première évolution de l'autre — c'est
 * `#jamais-deux-listes` appliqué à une contrainte plutôt qu'à une liste.
 *
 * <a id="pourquoi-pas-la-vue"></a>
 * ## Il balaie le Board LUI-MÊME, et ne passe pas par `RiftboundTargetView`
 *
 * La vue de ciblage vit dans `Service/GameSetup/` et sait des choses qu'une condition n'a pas le
 * droit de demander : le coût d'un `[Deflect]` (809.1.c, `affordable()`), les tags lus au corpus,
 * les Chain Items. Une **existence** n'achète rien et ne désigne personne — la 355.8 ne s'y applique
 * pas —, donc en dépendre ferait répondre `false` à « *un adversaire contrôle-t-il une unité
 * stunned ?* » parce que le siège n'aurait pas les runes pour la cibler. Le balayage est donc celui
 * du Board nu, et les seuls champs lus sont ceux dont la réponse ne demande **que** le plateau.
 *
 * <a id="ce-quil-ne-lit-pas"></a>
 * ## Trois champs de la contrainte sont IGNORÉS ICI, et le compilateur les refuse en amont
 *
 * `tag` (150.2) demande le corpus et `onChain` (355.9.a.2) balaierait la Chain et non le Board.
 * Aucun des deux n'est lu ici — et aucun n'arrive : {@see
 * \App\Plugin\Riftbound\Service\GameSetup\ExistenceConditionShape} refuse par son nom toute
 * forme qui en porterait un. Les ignorer **et** les laisser passer aurait été le « silencieusement
 * faux » que ce moteur refuse partout.
 *
 * <a id="ici"></a>
 * ## Le TROISIÈME, lui, est lu — et il a besoin d'un sujet
 *
 * `atSourceLocation` (359.3.f.1) borne la population à la Location de la **source** — le « *here* »
 * de `Kennen, Keeper of Balance` (« *While there's a stunned enemy unit **here**…* »). C'est le seul
 * champ de la contrainte dont la réponse dépende du `$subject`, et c'est ce qui fait qu'un `null`
 * n'y est pas neutre : sans référent, « au même endroit que quoi ? » n'a pas de réponse vraie, donc
 * le prédicat rend `false` — la stance d'{@see UnitIsAlone} `#sans-sujet`.
 */
final readonly class UnitExists implements BoardPredicate
{
    public function __construct(
        /** Ce que l'objet cherché doit être (355.9) — type, contrôleur, état, Battlefield. */
        private TargetRequirement $requirement,
        /** La classification du corpus, la SEULE lecture hors-plateau que ce prédicat fasse. */
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * La règle est celle de l'ÉTAT cherché, jamais une règle d'existence.
     *
     * Il n'existe pas de « règle de l'existence » à citer : ce que la carte affirme est qu'une unité
     * **Stunned** (423.1.a) ou **Exhausted** (414.1) se trouve quelque part, et c'est ce terme-là
     * qu'un lecteur de journal doit pouvoir remonter. Sans état nommé, la 355.9 reste ce que la
     * contrainte décrit.
     */
    public function rule(): string
    {
        return $this->requirement->state?->rule() ?? '355.9';
    }

    public function label(): string
    {
        $state = $this->requirement->state;

        return 'exists:' . ($state === null ? 'any' : $state->value);
    }

    /**
     * **Le `seatIndex` reçu EST le contrôleur de l'item** (740.1.a), donc « *enemy* » et
     * « *friendly* » se lisent relativement à lui sans qu'aucune signature change — la lecture que
     * `PlayerXpAtLeast` a déjà posée pour la 824.1.b.
     *
     * **Le sujet n'est lu QUE sous « *here* »** (`#ici`), et c'est ce qui distingue ce prédicat
     * d'{@see UnitIsAlone} : une existence porte sur une **population** et non sur un objet lié,
     * donc un `null` n'y est pas l'aveu de la 359.3.e.14.a — il n'y a aucune instruction antérieure
     * dont la cible aurait pu disparaître. Sans restriction de Location, il ne sert donc à rien.
     */
    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject): bool
    {
        $here = null;

        if ($this->requirement->atSourceLocation) {
            $here = $subject === null ? null : $game->locationOf($subject);

            if ($here === null) {
                // 141.1.a.1 — un objet hors du Board n'a aucune Location, donc « au même endroit
                // que lui » n'a pas de réponse vraie (`#ici`).
                return false;
            }
        }

        foreach ($this->candidates($game) as $candidate) {
            if ($here !== null && $game->locationOf($candidate->instanceId) !== $here) {
                continue;
            }

            if ($this->admits($candidate, $seatIndex)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Les objets du Board que la contrainte peut atteindre — les deux Bases et tous les
     * Battlefields, ou les seuls Battlefields quand la clause dit « *at a battlefield* » (355.10.b).
     *
     * @return list<CardInstance>
     */
    private function candidates(Boardgame $game): array
    {
        $candidates = [];

        if (!$this->requirement->atBattlefield) {
            foreach ($game->players() as $player) {
                foreach ($player->base->cards() as $card) {
                    $candidates[] = $card;
                }
            }
        }

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $card) {
                $candidates[] = $card;
            }
        }

        return $candidates;
    }

    /** Les trois critères que le Board seul sait vérifier (`#ce-quil-ne-lit-pas`). */
    private function admits(CardInstance $candidate, int $seatIndex): bool
    {
        $types = $this->printed->cardTypesOf($candidate);
        $matches = false;
        foreach ($types as $type) {
            $matches = $matches || $this->requirement->admitsType($type);
        }

        if (!$matches) {
            return false;
        }

        // 355.9.b — relative au contrôleur de l'item, jamais au joueur du tour.
        if ($this->requirement->controller?->admits($seatIndex, $candidate->controllerIndex()) === false) {
            return false;
        }

        return $this->requirement->admitsState($candidate);
    }
}
