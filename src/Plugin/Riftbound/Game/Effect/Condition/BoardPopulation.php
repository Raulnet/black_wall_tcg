<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetZone;

/**
 * **Les objets du Board qu'une contrainte atteint** (355.9, 107.1) — le balayage, une seule fois.
 *
 * <a id="jamais-deux-balayages"></a>
 * ## Pourquoi il est extrait plutôt que recopié
 *
 * {@see UnitExists} demande « *y en a-t-il un ?* » et {@see CountMatches} « *combien ?* » : les deux
 * questions portent sur **la même population**, décrite par le **même** {@see TargetRequirement}.
 * Les laisser balayer chacun de leur côté aurait fait deux définitions de « ce que la contrainte
 * atteint », dont l'une deviendrait fausse à la première évolution de l'autre — `#jamais-deux-listes`
 * posé sur un balayage plutôt que sur une liste. Une existence **EST** un compte `≥ 1`, et c'est ce
 * que le partage rend vrai par construction plutôt que par une promesse.
 *
 * <a id="ou-il-cherche"></a>
 * ## Où il cherche, et pourquoi les RUNES y sont
 *
 * ```
 * 107.1.c.  [la Base fait partie du Board]
 * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their Base.
 * 431.1.    Channeling is the action of taking one or more Runes from the top of a player's Rune
 *           Deck and putting them ON THE BOARD.
 * ```
 *
 * Les deux Bases et les garnisons de tous les Battlefields — et **une rune channelée vit à la
 * Base** (431.1, `Channel::fromRuneDeck()`), donc « *if you control 7 or more runes* »
 * (`Tomb-Raider Barbara`) se compte par ce balayage-ci et **non** par un prédicat de zone à part.
 * C'est mesuré et non supposé : `rune` est une classification du corpus comme `unit` ou `gear`
 * (18 cartes), donc `cardTypeIds: ['rune']` filtre les runes du Board sans une ligne de plus.
 *
 * **Ce qu'il ne balaie PAS** : la Legend Zone, la Champion Zone, le Trash, la main. Aucune n'est
 * une Location de la 141.1.a.1, et une condition qui les viserait est refusée par sa **zone**
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\ExistenceConditionShape}) plutôt que comptée à
 * moitié ici.
 *
 * <a id="deux-relations"></a>
 * ## Deux critères ne se lisent PAS sur la candidate, et c'est pour ça qu'ils sont ici
 *
 * `atSourceLocation` (359.3.f.1, « *here* ») et l'exclusion du sujet (« *other* ») comparent la
 * candidate à un **second objet** — la source de la capacité. Ils ne peuvent donc pas vivre dans
 * `TargetRequirement::admits*()`, qui ne voit qu'une carte à la fois, et c'est le même partage que
 * `RiftboundTargetView` fait déjà pour la 355.9.
 */
final readonly class BoardPopulation
{
    public function __construct(
        /** La classification du corpus, la SEULE lecture hors-plateau que ce balayage fasse. */
        private PrintedCharacteristics $printed,
        /**
         * <a id="la-might-est-optionnelle-et-son-absence-leve"></a>
         * **708 / 710 — de quoi lire une Might COURANTE, quand la population en demande une.**
         *
         * `null` est le cas de tous les appelants d'avant la task-101 : une condition d'existence
         * ou un compte refusent `is_mighty` par son nom ({@see
         * \App\Plugin\Riftbound\Service\GameSetup\ExistenceConditionShape} `#borne`), donc
         * leur contrainte ne porte jamais de borne de Might et rien n'a à être lu.
         *
         * **Une contrainte qui en porte une SANS résolveur LÈVE**, et c'est la stance du `default`
         * de `performEngineStep()` : compter en ignorant la borne rendrait un nombre plus grand que
         * la carte, sans une erreur. La borne de la 478 est ce qui rend ce `null` légitime — un
         * montant de passive qui lirait une Might relancerait le point fixe sur lui-même, donc
         * `PassiveAbility` `#la-condition-est-lue` le refuse et ce balayage-là n'en verra jamais.
         */
        private ?UnitMight $might = null,
    ) {
    }

    /**
     * Les objets du Board que la contrainte atteint, ou `null` quand la question n'a **aucune
     * réponse vraie**.
     *
     * `null` et `[]` ne disent pas la même chose, et c'est la distinction que les deux appelants
     * lisent différemment : `[]` veut dire « on a compté, il n'y en a aucun » — dont `at_most 4`
     * tire un **vrai** —, quand `null` veut dire « *here* » sans référent, c'est-à-dire une question
     * dont la 359.3.e.14.a fait tomber toute la suite. Les confondre rendrait `at_most` vrai sur un
     * sujet disparu.
     *
     * @param int         $seatIndex le contrôleur de l'item (740.1.a)
     * @param string|null $subject   la source de la capacité, quand la clause en parle (`#deux-relations`)
     *
     * @return list<CardInstance>|null
     */
    public function matching(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        TargetRequirement $requirement,
        bool $excludesSubject = false,
        /**
         * 383.2.a — la Location que le FAIT a nommée, quand la clause en parle (« *at **that**
         * battlefield* »). Elle remplace le « *here* » de la 359.3.f.1 plutôt que de s'y ajouter :
         * une clause décrit un lieu, jamais deux ({@see EventLocatedPredicate} `#rien-nest-stocke`).
         */
        ?string $atLocation = null,
    ): ?array {
        $here = $atLocation;

        if ($here === null && $requirement->atSourceLocation) {
            // 199.1 (task-159) — un Battlefield est sa propre Location (`Boardgame::locationOfDesignated()`).
            $here = $subject === null ? null : $game->locationOfDesignated($subject);

            if ($here === null) {
                // 141.1.a.1 — un objet hors du Board n'a aucune Location, donc « au même endroit
                // que lui » n'a pas de réponse vraie.
                return null;
            }
        }

        $found = [];
        // 740.1.a (task-197) — « *each OTHER unit* » posé par la contrainte elle-même
        // (`DerivedAmountShape` `#lautre-du-meme-nom`) : la source, seule forme qu'un balayage sans table
        // de désignations sache lire. Une exclusion d'une cible désignée LÈVE plutôt que d'être ignorée.
        if ($requirement->excludes !== null) {
            if ($requirement->excludes->ofStep !== null || $requirement->excludes->eventObject) {
                throw new \LogicException('Rule 359.3.e.14: a board sweep excludes the source only.');
            }

            $excludesSubject = true;
        }

        foreach ($this->candidates($game, $requirement, $seatIndex) as $candidate) {
            if ($excludesSubject && $candidate->instanceId === $subject) {
                continue;
            }

            if ($here !== null && $game->locationOf($candidate->instanceId) !== $here) {
                continue;
            }

            // 132.1 (task-194) — « *a card with my name* » : une RELATION à la source, la même stance
            // ({@see TargetRequirement} `#du-nom-de-la-source`).
            if ($requirement->sharesNameWithSource && !$this->sharesNameWith($game, $candidate, $subject)) {
                continue;
            }

            // 718 — « *attached to me* » : une RELATION à la source, lue ici parce que c'est le
            // seul endroit du balayage qui la connaisse ({@see TargetRequirement} `#attache-a-la-source`).
            if (!$requirement->admitsAttachment($candidate, $subject)) {
                continue;
            }

            if ($this->admits($game, $candidate, $requirement, $seatIndex)) {
                $found[] = $candidate;
            }
        }

        return $found;
    }

    /**
     * Les objets que le balayage regarde — les deux Bases et tous les Battlefields, ou les seuls
     * Battlefields quand la clause dit « *at a battlefield* » (355.10.b).
     *
     * @return list<CardInstance>
     */
    private function candidates(Boardgame $game, TargetRequirement $requirement, int $seatIndex): array
    {
        // <a id="le-trash-compte"></a>
        // 108.2.d / 417.6 (task-149) — une population de ZONE hors Board : le Trash du siège qui
        // pose la question (740.1.a, « *your trash* »). La seule zone qu'un compte de passive lise
        // (`DerivedAmountShape` `#le-trash-du-controleur`) ; toute autre LÈVE plutôt que de rendre
        // un balayage du Board sous un nom de zone.
        if ($requirement->zone !== null) {
            if ($requirement->zone !== TargetZone::Trash || $requirement->zoneOwner !== null) {
                throw new \LogicException('Rule 355.9.a: a counted population reads the chooser\'s trash only.');
            }

            return $game->player($seatIndex)->trash->cards();
        }

        $candidates = [];

        if (!$requirement->atBattlefield) {
            foreach ($game->players() as $owner => $player) {
                // 141.1.a.1 / 740.1.a (task-169) — « *in your base* » : la Base du siège qui pose
                // la question ({@see TargetRequirement} `#dans-une-base`).
                if ($requirement->baseOwner?->admits($seatIndex, $owner) === false) {
                    continue;
                }

                foreach ($player->base->cards() as $card) {
                    $candidates[] = $card;
                }
            }
        }

        // <a id="quelque-chose"></a>
        // 442.2 (task-196) — « *something that's [Empowered]* » : une population SANS type ni tag
        // (un état seul la décrit, `ExistenceConditionShape` `#quelque-chose-dans-un-etat`) admet tout
        // Game Object du Board, donc la Legend aussi — elle peut être Empowered (442.1). Une
        // population typée ou étiquetée garde son balayage, que la Legend Zone ne change pas.
        if ($requirement->cardTypeIds === [] && !$requirement->readsTags() && !$requirement->atBattlefield) {
            foreach ($game->players() as $owner => $player) {
                if ($requirement->baseOwner?->admits($seatIndex, $owner) === false) {
                    continue;
                }

                foreach ($player->legendZone->cards() as $card) {
                    $candidates[] = $card;
                }
            }
        }

        // 141.1.a.1 — une population bornée aux Bases ne balaie aucun Battlefield.
        if ($requirement->atBase) {
            return $candidates;
        }

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $card) {
                $candidates[] = $card;
            }
        }

        return $candidates;
    }

    /** 132.1 (task-194) — la candidate porte-t-elle le nom imprimé de `$subject` ? Une source sans nom n'en partage aucun. */
    private function sharesNameWith(Boardgame $game, CardInstance $candidate, ?string $subject): bool
    {
        $source = $subject === null ? null : $game->findCard($subject);
        $name = $source === null ? null : $this->printed->nameOf($source);

        return $name !== null && $this->printed->nameOf($candidate) === $name;
    }

    /**
     * <a id="un-objet-satisfait-il-cette-contrainte"></a>
     * **355.9 — CET objet satisfait-il cette contrainte ?** — la même admission, sur un seul objet.
     *
     * Le balayage ci-dessus répond « lesquels », celle-ci « celui-là ». C'est le **même** corps —
     * `#jamais-deux-balayages` posé sur un prédicat plutôt que sur une liste — et c'est ce qui rend
     * vrai que « *l'objet lié satisfait ce filtre* » et « *combien d'objets le satisfont* » lisent
     * exactement les mêmes critères ({@see BoundObjectMatches}).
     *
     * **Elle ne balaie AUCUNE zone, et c'est pour ça qu'elle sert un objet HORS du Board** : une
     * carte au Trash qu'un `kill` vient d'y mettre (189 — le contrôleur survit au changement de
     * zone), une carte du dessus d'un Main Deck qu'un `reveal` vient de présenter (425.1.a.2). Les
     * critères qu'elle lit sont ceux de la couche 0 (le corpus) et ceux que la PARTIE a écrits sur
     * l'instance, aucun ne demandant que l'objet soit posé quelque part.
     *
     * **Les deux critères de RELATION restent dehors** (`#deux-relations`) : `atSourceLocation` et
     * l'exclusion du sujet comparent la candidate à un **second** objet, donc ils vivent dans le
     * balayage et non ici. Une contrainte qui en porterait un est refusée à la compilation.
     */
    public function admitsOne(
        Boardgame $game,
        CardInstance $candidate,
        TargetRequirement $requirement,
        int $seatIndex,
    ): bool {
        return $this->admits($game, $candidate, $requirement, $seatIndex);
    }

    /** Les trois critères que le Board seul sait vérifier ({@see UnitExists} `#ce-quil-ne-lit-pas`). */
    private function admits(
        Boardgame $game,
        CardInstance $candidate,
        TargetRequirement $requirement,
        int $seatIndex,
    ): bool {
        $matches = false;

        foreach ($this->printed->cardTypesOf($candidate) as $type) {
            $matches = $matches || $requirement->admitsType($type);
        }

        // Une population sans classification (« *cards in your trash* ») admet toute carte, y
        // compris une carte que le corpus ne classe pas — `admitsType()` le dit déjà par type.
        if (!$matches && $requirement->cardTypeIds !== []) {
            return false;
        }

        // 355.9.b / 740.1.a — relative au contrôleur de l'item, jamais au joueur du tour.
        if ($requirement->controller?->admits($seatIndex, $candidate->controllerIndex()) === false) {
            return false;
        }

        if (!$requirement->admitsState($candidate)) {
            return false;
        }

        // 466.2.c.3 — « *in combat* » se DÉRIVE du plateau ({@see TargetRequirement} `#en-combat`).
        if (!$requirement->admitsCombat($game, $candidate)) {
            return false;
        }

        // 150.2 — les TAGS du corpus ({@see TargetRequirement} `#le-onzieme`), lus sur la couche 0
        // comme le mot-clef ci-dessous : « *another Dragon* » décrit une population par étiquette,
        // et rien de ce que la 478 calcule n'y entre.
        if ($requirement->readsTags()
            && !$requirement->admitsTags($this->printed->tagsOf($candidate))
        ) {
            return false;
        }

        // 164.1 (task-194) — `TargetRequirement` `#lun-de-ces-domaines`.
        if ($requirement->readsDomains() && !$requirement->admitsDomains($this->printed->domainsOf($candidate))) {
            return false;
        }

        // Le mot-clef IMPRIMÉ, lu sur la couche 0 ({@see TargetRequirement} `#le-dixieme`) : c'est
        // la seule lecture de ce balayage qui vienne du CORPUS, et elle n'entre dans aucune couche
        // de la 478.
        // 830.3 (task-222) — un mot-clef de la famille déclenchée est une caractéristique du Board, relue à travers les
        // couches (479.3) ; un `PrintedOnlyKeyword` reste lu à l'imprimé.
        if ($requirement->keyword !== null
            && !$requirement->admitsKeyword($requirement->keyword instanceof TriggeredKeyword
                ? (new KeywordsResolver($this->printed))->has($game, $candidate, $requirement->keyword)
                : $this->printed->hasKeyword($candidate, $requirement->keyword))
        ) {
            return false;
        }

        // 708 / 710 — « *Mighty* », ou toute autre borne de Might. Lue en DERNIER, la stance
        // d'`admits()` chez `RiftboundTargetView` : c'est le seul critère de ce balayage qui
        // traverse les couches de la 478.
        if ($requirement->mightBound === null) {
            return true;
        }

        if ($this->might === null) {
            throw new \LogicException(
                'Rule 710: this population bounds a Might and no resolver was given to read one.',
            );
        }

        // Une borne de population est TOUJOURS une constante (708) : le référent d'un « *than me* »
        // est un objet que ce balayage ne reçoit pas, et le compilateur refuse cette forme par son
        // nom plutôt que de la faire arriver ici.
        return $requirement->admitsMight($this->might->of($game, $candidate), null);
    }
}
