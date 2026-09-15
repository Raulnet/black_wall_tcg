<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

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
 * <a id="le-meme-balayage"></a>
 * ## Il ne balaie PLUS le Board lui-même — {@see BoardPopulation} le fait pour deux
 *
 * Depuis la task-84, « existe-t-il ? » et « combien y en a-t-il ? » ({@see CountMatches}) sont la
 * même question posée au même lecteur, avec deux réponses différentes à la fin. Le balayage et les
 * trois critères vivent donc dans `BoardPopulation` : les recopier ici aurait fait deux définitions
 * de la population qu'une contrainte atteint, dont l'une deviendrait fausse au premier champ ajouté
 * à {@see TargetRequirement}. Ce paragraphe remplace un balayage privé ; ce que le prédicat REFUSE
 * de lire, lui, n'a pas bougé d'un champ (`#ce-quil-ne-lit-pas`).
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
 * ## Deux champs de la contrainte sont IGNORÉS ICI, et le compilateur les refuse en amont
 *
 * `tag` (821.1.c, le tag NOMMÉ par le règlement) et `onChain` (355.9.a.2, qui balaierait la Chain
 * et non le Board). Aucun des deux n'arrive : {@see
 * \App\Plugin\Riftbound\Service\GameSetup\ExistenceConditionShape} refuse par son nom toute
 * forme qui en porterait un. Les ignorer **et** les laisser passer aurait été le « silencieusement
 * faux » que ce moteur refuse partout.
 *
 * **`tags` (150.2), lui, EST lu depuis la task-122** — « *I enter ready if you control another
 * **Dragon*** » —, et par {@see BoardPopulation} plutôt qu'ici : c'est une lecture de la couche 0
 * ({@see \App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics} `tagsOf()`), donc du même
 * ordre que le mot-clef imprimé que ce balayage lisait déjà, et elle n'entre dans aucune couche de
 * la 476.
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
        /**
         * « *another unit here* » — la source de la capacité sort de la population
         * ({@see CountMatches} `#other`). `Trusty Ramhound` (sfd-159-221) est sa seule porteuse
         * du corpus sous une présence : partout ailleurs, « *other* » accompagne un compte.
         */
        private bool $excludesSubject = false,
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
    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        // `#le-meme-balayage` — une existence EST un compte `≥ 1`, donc elle ne balaie pas le Board
        // à sa façon : elle pose la même question au même lecteur et s'arrête au premier trouvé.
        $found = (new BoardPopulation($this->printed))->matching(
            $game,
            $seatIndex,
            $subject,
            $this->requirement,
            $this->excludesSubject,
        );

        // 141.1.a.1 / 359.3.e.14.a — « *here* » sans référent n'a aucune réponse vraie (`#ici`).
        return $found !== null && $found !== [];
    }
}
