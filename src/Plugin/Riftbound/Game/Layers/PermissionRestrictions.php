<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **« Cet objet-ci est-il interdit de X ? »** (363, 054.1, 757-758) — le lecteur UNIQUE des
 * passives qui retirent un droit, et le pendant de `LayersResolver::friendlyGrants()` pour une
 * famille qui ne pèse sur aucune couche.
 *
 * ```
 * 054.1.   Cards that forbid actions or effects, as a broad method of determination, supersede
 *          cards that allow or permit that same action or effect.
 * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * 758.     Untargetable Game Objects are not legal targets for the indicated spells and abilities.
 * ```
 *
 * <a id="un-seul-predicat"></a>
 * ## Un seul prédicat pour tous les droits, et c'est `#jamais-deux-listes`
 *
 * Chaque droit a son propre **site de lecture** — la 758 se lit sur une candidate de ciblage, la
 * 144.4 sur la liste du Standard Move — mais tous posent la **même** question au plateau : « une
 * passive vivante interdit-elle ceci à cet objet ? ». Une seconde façon de balayer aurait dérivé
 * au premier champ ajouté à `PassiveRestriction`, exactement comme deux définitions de population
 * l'auraient fait pour une existence (`#compter-comparer-exister`).
 *
 * <a id="les-deux-boards"></a>
 * ## Le balayage porte sur les DEUX Boards, et une carte de LIEU est une source
 *
 * `LayersResolver::boardObjectsOf()` ne visite que les objets d'UN siège, parce qu'un accord de la
 * 363 ne descend que sur les siens (740.1.a). Une interdiction est écrite par l'adversaire aussi
 * souvent que par soi — `Vilemaw` vise les unités ENNEMIES —, donc les deux camps sont balayés et
 * le camp visé est lu sur la restriction.
 *
 * **Et la carte d'un Battlefield en est une source**, ce qu'aucun balayage d'accord ne faisait :
 * `Vilemaw's Lair` (ogn-295-298) porte « *Units can't move from here to base* », le règlement la
 * cite mot pour mot en 359.3.e.6, et elle n'est ni à une Base ni à une Legend Zone ni dans la
 * garnison d'un lieu — elle EST le lieu. Son « *here* » se résout donc à son propre index, que
 * `Boardgame::locationOf()` ne saurait pas rendre (il ne cherche que les occupants).
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est mémorisé d'un appel à l'autre
 *
 * Une passive s'applique « *as long as its source is on the board* » : la question se repose à
 * chaque fois, et une source qui meurt cesse d'interdire sans qu'aucun chemin n'ait à retirer quoi
 * que ce soit. C'est le régime de `FriendlyGrant` et de `CostModifier` `#derive-jamais-stocke`, et
 * c'est ce qui fait qu'**aucun schéma ne monte** pour cette task.
 *
 * @see PassiveRestriction ce qu'une passive interdit, et à qui
 * @see PassivePermission  le vocabulaire fermé des droits qu'un lecteur honore
 */
final readonly class PermissionRestrictions
{
    public function __construct(
        private PrintedCharacteristics $printed,
        /**
         * 355.9.b / 710 — la Might COURANTE d'un objet et celle de la source, quand une restriction
         * en compare deux ({@see PassiveRestriction} `#la-borne-de-might`). Aucun cycle : le
         * résolveur de couches ne consulte jamais cette classe, donc lire une Might ici est une
         * lecture de sortie et non une couche de plus.
         *
         * **`null` est le régime d'avant la task-101** — deux restrictions du corpus comparent une
         * Might, et un plateau monté à la main qui n'en porte aucune n'a rien à lire. Une
         * restriction à borne rencontrée SANS résolveur **lève** plutôt que d'être ignorée, la
         * stance de {@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation}
         * `#la-might-est-optionnelle-et-son-absence-leve` : appliquer une interdiction en oubliant
         * sa borne l'appliquerait à PLUS d'objets que la carte.
         */
        private ?UnitMight $might = null,
    ) {
    }

    /**
     * **054.1 — une passive vivante interdit-elle ce droit à cet objet ?**
     *
     * `true` dès la PREMIÈRE qui l'interdit : « *Can't beats Can* » ne compte pas les sources, et
     * une seconde interdiction ne dirait rien de plus.
     */
    public function forbid(
        Boardgame $game,
        CardInstance $object,
        PassivePermission $permission,
        bool $onlyWhatItSaysOfItself = false,
    ): bool {
        // 054.1 — la SECONDE source du même droit : un effet à durée (schéma 1.36 puis 1.43,
        // `RestrictedPermission` `#une-question-deux-sources`). Elle est lue en premier parce
        // qu'elle ne balaie rien — un filtre sur les effets de cet objet — là où la passive
        // traverse les deux Boards.
        $asEffect = $permission->asEffect();

        if ($asEffect !== null && $this->forbiddenByEffect($game, $object->instanceId, $asEffect)) {
            return true;
        }

        foreach ($this->sources($game) as [$source, $sourceLocation]) {
            foreach ($this->printed->permissionRestrictions($source->cardId) as $restriction) {
                if ($restriction->permission !== $permission) {
                    continue;
                }

                // 416 — `#un-readying-sans-effet` : une restriction de POPULATION n'est lue que
                // quand l'appelant la demande ; ce qu'une carte dit d'ELLE-MÊME l'est toujours.
                if ($onlyWhatItSaysOfItself && !$restriction->sourceOnly) {
                    continue;
                }

                if ($this->reaches($game, $restriction, $source, $sourceLocation, $object)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * <a id="le-lecteur-unique-des-effets"></a>
     * **L'unique lecteur d'`ActiveEffect::$permission`** (schéma 1.36) — « *They can't move it this
     * turn* », « *It can't be chosen by enemy spells and abilities this turn* », « *This can't be
     * countered* ».
     *
     * Il vit ici plutôt qu'à chacun des trois sites pour la raison qui met déjà la passive ici :
     * `#jamais-deux-listes` posé sur un **prédicat**. Trois `foreach` identiques auraient divergé
     * au premier champ ajouté à `ActiveEffect`, et le site du Move (144) était le premier écrit —
     * il délègue désormais ici comme les deux autres.
     *
     * **Aucune durée n'est lue** : un effet expiré n'est plus dans la liste (317.2.c,
     * `Boardgame::expireActiveEffects()`), donc le demander serait une seconde façon de lire une
     * règle déjà tenue par la structure.
     */
    public function forbiddenByEffect(Boardgame $game, string $instanceId, RestrictedPermission $permission): bool
    {
        foreach ($game->activeEffectsOn($instanceId) as $effect) {
            if ($effect->permission === $permission) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="un-droit-de-joueur"></a>
     * **054.1 / 740.1.a — une passive vivante retire-t-elle ce droit à ce SIÈGE ?** (task-166,
     * {@see PassivePermission} `#ne-pas-marquer`)
     *
     * Le droit n'est porté par aucun objet : la question se pose au JOUEUR, et le camp se lit
     * relativement à la source (« *opponents* » : un siège qui n'est pas son contrôleur). La
     * condition est relue à chaque question, sur la source, comme partout dans cette classe.
     */
    public function forbidsSeat(
        Boardgame $game,
        int $seatIndex,
        PassivePermission $permission,
        ?int $battlefieldIndex = null,
    ): bool {
        return $this->forbiddingSource($game, $seatIndex, $permission, $battlefieldIndex) !== null;
    }

    /**
     * <a id="qui-retire-le-droit"></a>
     * **La SOURCE qui retire ce droit à ce siège**, `null` quand aucune — la même lecture que
     * `forbidsSeat()`, qui n'en garde que la réponse. L'écran a besoin du NOM de la carte
     * (`RiftboundSeatStateView` `#les-conditions`, task-177) : dire « ne marque pas » sans dire
     * qui l'interdit ferait chercher la cause sur deux Boards.
     *
     * <a id="un-score-a-un-lieu"></a>
     * **Un Score a un LIEU** (471, task-171) : quand l'appelant le nomme, la question du Score lit
     * aussi les restrictions bornées à ce Battlefield ({@see PassivePermission} `#ne-pas-marquer-ici`)
     * — la source doit être à cette Location, et un joueur qui a commencé son tour N n'est plus visé
     * par un « *until their Nth turn* » (`PassiveRestriction` `#jusqua-son-tour`). Sans lieu, seules
     * les restrictions sans lieu répondent : une question posée hors d'un Score ne sait pas où.
     */
    public function forbiddingSource(
        Boardgame $game,
        int $seatIndex,
        PassivePermission $permission,
        ?int $battlefieldIndex = null,
    ): ?CardInstance {
        $here = $battlefieldIndex === null ? null : ZoneId::Battlefield->value.':'.$battlefieldIndex;

        foreach ($this->sources($game) as [$source, $sourceLocation]) {
            foreach ($this->printed->permissionRestrictions($source->cardId) as $restriction) {
                if (!$this->forbidsThisSeat($game, $restriction, $source, $seatIndex, $permission)) {
                    continue;
                }

                if ($restriction->permission === $permission
                    || ($permission === PassivePermission::ScorePoints && $here !== null && $sourceLocation === $here)
                ) {
                    return $source;
                }
            }
        }

        return null;
    }

    /**
     * <a id="le-sort-nomme"></a>
     * **054.1 / 762 — une passive vivante interdit-elle à ce SIÈGE de jouer CE sort, par son nom ?**
     * (task-204, {@see PassivePermission} `#jouer-le-sort-nomme`) — la source qui l'interdit, ou `null`.
     *
     * Le camp et la condition (« *While I'm at a battlefield* ») se lisent comme pour un Score
     * (`#un-droit-de-joueur`) ; ce qui s'ajoute est le NOM : celui de la carte jouée (132, imprimé ou copié)
     * comparé à celui que la source a nommé (`CardInstance` `#ce-qui-a-ete-nomme`). Une source qui n'a rien
     * nommé n'interdit rien. Le SEUL lecteur : l'offre (`RiftboundPlayableCards` `#le-sort-nomme`) et le
     * Process of Play (`PlayCard` `#un-droit-retire-a-un-joueur`) l'appellent tous les deux.
     */
    public function forbidsTheNamedSpell(Boardgame $game, int $seatIndex, CardInstance $card): ?CardInstance
    {
        if (!in_array('spell', $this->printed->cardTypesOf($card), true)) {
            return null;
        }

        $name = $this->printed->nameOf($card);

        foreach ($this->sources($game) as [$source]) {
            foreach ($this->printed->permissionRestrictions($source->cardId) as $restriction) {
                if ($restriction->permission === PassivePermission::PlayNamedSpells
                    && $this->forbidsThisSeat($game, $restriction, $source, $seatIndex, PassivePermission::PlayNamedSpells)
                    && $name !== null
                    && $source->namedValue(\App\Plugin\Riftbound\Game\Effect\NamingVocabulary::SpellName) === $name
                ) {
                    return $source;
                }
            }
        }

        return null;
    }

    /**
     * <a id="un-item-qui-ne-se-contre-pas"></a>
     * **426.1 / 054.1 — une passive vivante interdit-elle de contrer CET item ?** (task-207, {@see PassivePermission}
     * `#ne-pas-etre-contre`) — la source qui l'interdit, ou `null`.
     *
     * Le camp et la condition (« *[Empowered] >* », relue sur la source à chaque question) se lisent comme pour un
     * droit de siège (`#un-droit-de-joueur`) : le siège est celui qui CONTRÔLE l'item (« *your spells* »). Un item
     * de capacité n'est visé que si la carte nomme les capacités (`PassiveRestriction` `#et-les-capacites`). Le
     * SEUL lecteur : `Counter::perform()` (`#un-droit-retire`).
     */
    public function forbidsCountering(Boardgame $game, ChainItem $item): ?CardInstance
    {
        foreach ($this->sources($game) as [$source]) {
            foreach ($this->printed->permissionRestrictions($source->cardId) as $restriction) {
                $reachesKind = $item->kind === ChainItemKind::Ability
                    ? $restriction->includesAbilities
                    : $item->kind === ChainItemKind::Spell && in_array('spell', $restriction->cardTypes, true);

                if ($reachesKind && $this->forbidsThisSeat(
                    $game,
                    $restriction,
                    $source,
                    $item->controllerIndex,
                    PassivePermission::BeCountered,
                )) {
                    return $source;
                }
            }
        }

        return null;
    }

    /**
     * `#un-score-a-un-lieu` — le droit, le camp, la borne de tour et la condition de CETTE
     * restriction visent-ils ce siège ? Le lieu est confronté par l'appelant.
     */
    private function forbidsThisSeat(
        Boardgame $game,
        PassiveRestriction $restriction,
        CardInstance $source,
        int $seatIndex,
        PassivePermission $permission,
    ): bool {
        $asked = $restriction->permission === $permission
            || ($permission === PassivePermission::ScorePoints && $restriction->permission === PassivePermission::ScoreHere);

        if (!$asked || $restriction->sourceOnly) {
            return false;
        }

        if ($restriction->friendlyOnly !== null && ($source->controllerIndex() === $seatIndex) !== $restriction->friendlyOnly) {
            return false;
        }

        if ($restriction->untilOwnTurn !== null && $game->turnsStartedBy($seatIndex) >= $restriction->untilOwnTurn) {
            return false;
        }

        return $restriction->condition === null
            || $restriction->condition->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId, EventFacts::none());
    }

    /**
     * <a id="une-carte-en-main"></a>
     * **355.2.a / 054.1 — une passive du Board interdit-elle de jouer CETTE carte à CETTE
     * Location ?** — le pendant de {@see PermissionGrants::grantsToPlayedUnit()}, sur la question
     * inverse.
     *
     * Trois clauses de `PassiveRestriction` se lisent autrement qu'en `forbid()`, et chacune parce
     * que la carte visée est **en main** (108.7) :
     *
     * - `$sourceOnly` — « *I can't be…* » parle de la source, jamais d'une carte qu'on joue ; la
     *   forme que la carte jouée écrit sur elle-même est lue ailleurs, par la 002
     *   ({@see \App\Plugin\Riftbound\Game\Play\PlayPermissions} `#la-054-2`) ;
     * - `$atSourceLocation` — le « *here* » ne se compare pas à la Location de l'objet (il n'en a
     *   aucune) mais à **celle qu'on vise**, ce qui est exactement ce que « *Units can't be played
     *   here* » veut dire ;
     * - `$unitsOnly` — la couche 0 ne peut pas répondre pour une carte qui n'est pas sur le Board,
     *   donc l'appelant dit s'il joue une Unit (141.1).
     *
     * `$excludesSource` ne se pose pas : une carte en main n'est l'instance d'aucune source.
     */
    public function forbidsPlayedCard(
        Boardgame $game,
        int $seatIndex,
        bool $isUnit,
        PassivePermission $permission,
        string $location,
    ): bool {
        foreach ($this->sources($game) as [$source, $sourceLocation]) {
            foreach ($this->printed->permissionRestrictions($source->cardId) as $restriction) {
                if ($restriction->permission !== $permission || $restriction->sourceOnly) {
                    continue;
                }

                if ($restriction->condition !== null
                    && !$restriction->condition->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId, EventFacts::none())
                ) {
                    continue;
                }

                // 740.1.a — le camp, lu relativement à la source et non à un objet du Board :
                // c'est le SIÈGE qui joue la carte qui est ami ou ennemi de la source.
                if ($restriction->friendlyOnly !== null
                    && ($source->controllerIndex() === $seatIndex) !== $restriction->friendlyOnly
                ) {
                    continue;
                }

                if ($restriction->unitsOnly && !$isUnit) {
                    continue;
                }

                // 710 / 711 — une carte encore en MAIN n'a aucune Might courante, et la 711 lui
                // laisserait sa Might imprimée : comparer l'une à l'autre mélangerait deux règles.
                // La restriction ne s'applique donc pas, ce qui applique MOINS que la carte — la
                // stance de `$sourceOnly` juste au-dessus. Zéro occupant : les deux restrictions à
                // borne du corpus visent des objets du Board.
                if ($restriction->mightBound !== null) {
                    continue;
                }

                if ($restriction->atSourceLocation && $sourceLocation !== $location) {
                    continue;
                }

                return true;
            }
        }

        return false;
    }

    /**
     * **Cette restriction-là atteint-elle cet objet-ci ?** — les clauses de `PassiveRestriction`,
     * évaluées sur le plateau.
     *
     * L'ordre suit celui de `LayersResolver::reaches()` : les deux portées d'abord (elles se
     * répondent l'une l'autre), la condition ensuite (elle est relue à chaque question), le type
     * et la Location en dernier, parce qu'ils coûtent une lecture de plus.
     */
    private function reaches(
        Boardgame $game,
        PassiveRestriction $restriction,
        CardInstance $source,
        ?string $sourceLocation,
        CardInstance $object,
    ): bool {
        if ($restriction->sourceOnly && $source->instanceId !== $object->instanceId) {
            return false;
        }

        if ($restriction->excludesSource && $source->instanceId === $object->instanceId) {
            return false;
        }

        // 363 — le « *While …* », ou le « *unless* » NIÉ (ADR 0052), relu à chaque question et
        // évalué relativement à la SOURCE : son contrôleur pour la 740.1.a, son instance pour le
        // « *here* » de la 359.3.f.1.
        if ($restriction->condition !== null
            && !$restriction->condition->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId, EventFacts::none())
        ) {
            return false;
        }

        // 740.1.a — le camp, lu dans les deux sens. `null` dit « la carte n'en nomme aucun » et
        // n'écarte donc personne (`Minotaur Reckoner`, qui interdit aux deux).
        if ($restriction->friendlyOnly !== null
            && ($source->controllerIndex() === $object->controllerIndex()) !== $restriction->friendlyOnly
        ) {
            return false;
        }

        // 141.1 — « *Units* », lu à la couche 0 : `null` veut dire « ce n'est pas une Unit ».
        if ($restriction->unitsOnly && $this->printed->mightOf($object) === null) {
            return false;
        }

        // 141.1 / 416.1 — « *units and gear* » (`PassiveRestriction` `#des-types`), à la couche 0.
        if ($restriction->cardTypes !== []
            && array_intersect($restriction->cardTypes, $this->printed->cardTypesOf($object)) === []
        ) {
            return false;
        }

        // 355.9.b / 710 — « *…with less Might than me* » : la Might COURANTE des deux objets, relue
        // à chaque question. Après le type et avant la Location, dans l'ordre que cette méthode
        // suit — du critère le moins cher au plus cher.
        if ($restriction->mightBound !== null) {
            if ($this->might === null) {
                throw new \LogicException(
                    'Rule 710: this restriction bounds a Might and no resolver was given to read one.',
                );
            }

            if (!$restriction->mightBound->admits(
                $this->might->of($game, $object),
                $this->might->of($game, $source),
            )) {
                return false;
            }
        }

        if (!$restriction->atSourceLocation) {
            return true;
        }

        return $sourceLocation !== null && $sourceLocation === $game->locationOf($object->instanceId);
    }

    /**
     * **107 — les objets du Board qui peuvent porter une passive**, avec la Location de chacun
     * (`#les-deux-boards`).
     *
     * @return list<array{0: CardInstance, 1: string|null}>
     */
    private function sources(Boardgame $game): array
    {
        $sources = [];

        foreach ($game->players() as $seatIndex => $player) {
            foreach ($player->base->cards() as $object) {
                $sources[] = [$object, ZoneId::Base->value.':'.$seatIndex];
            }

            // 107.4 — une Legend est sur le Board et n'est à aucune des deux Locations de la
            // 141.1.a.1, donc son « *here* » ne trouve rien : `null` est un aveu et pas un défaut,
            // et il applique MOINS que la carte (la stance de `LayersResolver::reaches()`).
            foreach ($player->legendZone->cards() as $object) {
                $sources[] = [$object, null];
            }
        }

        foreach ($game->battlefields() as $index => $battlefield) {
            $location = ZoneId::Battlefield->value.':'.$index;

            $sources[] = [$battlefield->card, $location];

            foreach ($battlefield->units->cards() as $unit) {
                $sources[] = [$unit, $location];
            }
        }

        return $sources;
    }
}
