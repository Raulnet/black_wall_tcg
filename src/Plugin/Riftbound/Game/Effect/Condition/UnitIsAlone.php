<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **740.2.a — « *A unit is **alone** when there are no other friendly units at the same
 * location.* »**
 *
 * C'est un **terme de carte** et non une tournure : le règlement lui consacre une ligne de la 740,
 * au même titre que « *friendly* » (740.1.a) et « *in combat* » (740.2.c). Le corpus l'écrit sous
 * deux plumes — le mot `alone` lui-même (11 cartes) et la périphrase d'`En Garde` (« *the only unit
 * you control there* ») —, et la grammaire les fait converger sur **une** forme d'artefact : une
 * `existence` NIÉE d'unité amie, `excludes` retirant le sujet, à sa Location.
 *
 * <a id="la-location-et-pas-le-battlefield"></a>
 * ## La règle dit « *location* », et c'est cette lecture-là qui est retenue
 *
 * L'artefact d'`En Garde` écrit `zone: {zoneId: battlefield, location: {reference:
 * location_of_binding}}` — l'idiome que la grammaire emploie pour « *there* ». Pris à la lettre,
 * « un battlefield à la Location de X » ne veut rien dire quand X est à sa **Base**, qui est une
 * Location au même titre (141.1.a.1).
 *
 * Ce prédicat lit donc la **740.2.a** telle qu'elle est écrite : *la même Location*, Base comprise.
 * Ce n'est pas une extension mais la seule lecture qui corresponde au TEXTE de la carte — « *the
 * only unit you control **there*** », où « there » est là où l'unité se trouve. La lecture
 * littérale de l'artefact aurait rendu `false` sur une unité seule à sa Base, c'est-à-dire appliqué
 * **moins** que la carte dans le cas le plus fréquent.
 *
 * <a id="un-aveu-qui-fait-agir"></a>
 * ## Il demande « est-ce une Unit ? » à `UnitMight`, et c'est un aveu qui fait AGIR
 *
 * Ce moteur n'a qu'une façon de savoir qu'un objet du plateau est une Unit : `UnitMight::of()`
 * répond `null` quand ce n'en est pas une (`UnitMight` `#null`). Il le fallait — le compte de la
 * 740.2.a porte sur des **unités**, et une Base tient aussi des runes (164) et des Gear (149.2),
 * qu'aucun autre champ ne distingue.
 *
 * **La task-38 a payé la leçon que ce choix rouvre** : cet aveu est exact *du corpus* et pas d'un
 * plateau monté à la main, où `DeclaredCharacteristics` ne décrit que ce qu'on lui a déclaré. Là-bas
 * la 323.4 en tirait une INACTION (« ne la tue pas »), donc un défaut d'information était
 * inoffensif ; ici on en tire une **action** — une unité que le montage n'a pas décrite ne compte
 * pas, donc le sujet paraît seul et gagne un bonus qu'il ne devrait pas avoir.
 *
 * La conséquence est une discipline de **fixture** et non une garde de code : tout plateau qui
 * éprouve ce prédicat déclare la Might de ses unités. `UnitIsAloneTest` le fait, et son jumeau
 * exerce l'autre branche à une unité près.
 *
 * <a id="deux-lecteurs-dune-meme-question"></a>
 * ## « Est-ce une Unit ? » se pose à DEUX couches, et l'appelant décide laquelle
 *
 * Un `conditional` d'effet le demande au {@see UnitMight} du moteur ; une **passive** ne le peut
 * pas — elle est évaluée *pendant* le calcul d'une Might (478), donc y redemander une Might
 * relancerait le point fixe sur lui-même, une fois par unité et par Cleanup. Elle passe donc la
 * couche **0** ({@see PrintedCharacteristics::mightOf()}), qui répond à la même question sans rien
 * résoudre — c'est la lecture que `LayersResolver` `#chaque-ami` fait déjà pour `unitsOnly`.
 *
 * Les deux rendent `null` sur « ce n'est pas une Unit », donc le corps est le même à la source
 * près, et l'aveu du `#un-aveu-qui-fait-agir` vaut pour les deux.
 *
 * <a id="sans-sujet"></a>
 * ## Sans sujet, la réponse est `false`
 *
 * 359.3.e.14.a : « *If the earlier linked instruction is ignored for any reason, the later linked
 * instruction will also be ignored.* » Une cible qui a quitté le plateau (359.3.e.2) ne rend donc
 * pas ce prédicat vrai par défaut — elle le rend **faux**, ce que `BoardPredicate` `#le-sujet` pose
 * pour toutes les implémentations.
 */
final readonly class UnitIsAlone implements BoardPredicate
{
    /**
     * @param bool $friendlyToTheSubject <a id="ami-du-sujet"></a> **740.2.a — « *no other friendly units* »
     *                                   relatif à l'unité SUJET** (task-187, `Forbidding Waste` : « *While a
     *                                   unit here is defending alone* », toute unité, des deux côtés) : le
     *                                   compte se fait sur le siège qui CONTRÔLE le sujet et non sur celui de
     *                                   la source. La parenthèse imprimée le dit (« *It's alone if there are
     *                                   no other friendly units here* ») ; `false` garde la lecture d'une
     *                                   passive amie, dont le sujet est de toute façon au siège de la source.
     */
    public function __construct(
        private UnitMight|PrintedCharacteristics $might,
        private bool $friendlyToTheSubject = false,
    ) {
    }

    public function rule(): string
    {
        return '740.2.a';
    }

    public function label(): string
    {
        return 'alone';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $card = $subject === null ? null : $game->findCard($subject);

        if ($card === null || !$card->zone()->isOnBoard()) {
            // `#sans-sujet` — et une unité hors du Board n'a aucune Location (141.1.a.1), donc la
            // question « y a-t-il une autre unité amie AU MÊME endroit » n'a pas de réponse vraie.
            return false;
        }

        $seat = $this->friendlyToTheSubject ? $card->controllerIndex() : $seatIndex;

        foreach ($this->friendlyUnitsSharingLocationWith($game, $seat, $card) as $other) {
            if ($other->instanceId !== $card->instanceId) {
                return false;
            }
        }

        return true;
    }

    /**
     * **`#deux-lecteurs-dune-meme-question`** — la couche que l'appelant a choisie répond, et les
     * deux disent `null` pour « ce n'est pas une Unit ».
     */
    private function isNotAUnit(Boardgame $game, CardInstance $candidate): bool
    {
        return $this->might instanceof UnitMight
            ? $this->might->of($game, $candidate) === null
            : $this->might->mightOf($candidate) === null;
    }

    /**
     * Les Units contrôlées par ce siège (740.1.a) qui occupent la Location du sujet.
     *
     * Le sujet lui-même en fait partie ; c'est l'appelant qui l'écarte, parce que « *other* » est un
     * mot de la 740.2.a et pas une propriété de la Location.
     *
     * @return list<CardInstance>
     */
    private function friendlyUnitsSharingLocationWith(
        Boardgame $game,
        int $seatIndex,
        CardInstance $subject,
    ): array {
        $candidates = [];

        if ($subject->zone() === ZoneId::Base) {
            // 141.1.a.1 — une unité à une Base est à la Location « Base de son contrôleur ». Deux
            // unités amies à deux Bases différentes ne partagent donc PAS de Location, et c'est
            // pourquoi la zone consultée est celle du contrôleur du sujet et non celle du siège.
            $candidates = $game->player($subject->controllerIndex())->base->cards();
        } else {
            foreach ($game->battlefields() as $battlefield) {
                if ($battlefield->units->contains($subject->instanceId)) {
                    $candidates = $battlefield->units->cards();

                    break;
                }
            }
        }

        $units = [];

        foreach ($candidates as $candidate) {
            // 718.5.c — une carte attachée n'est pas une unité DE la Location : elle y est parce
            // que son porteur y est (719.3), et la 740.2.a compte des unités.
            if ($candidate->attachedToInstanceId() !== null) {
                continue;
            }

            if ($candidate->controllerIndex() !== $seatIndex) {
                continue;
            }

            if ($this->isNotAUnit($game, $candidate)) {
                // `#un-aveu-qui-fait-agir` — ce n'est pas une Unit.
                continue;
            }

            $units[] = $candidate;
        }

        return $units;
    }
}
