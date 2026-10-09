<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *if you control two or more gear* »** — un COMPTE sur le Board, confronté à un nombre.
 *
 * <a id="une-existence-est-un-compte"></a>
 * ## Ce qui le sépare d'{@see UnitExists}, et ce qui ne les sépare pas
 *
 * Rien, sauf la question posée à la fin. Les deux décrivent leur population par le **même**
 * {@see TargetRequirement} (355.9) et la balaient par le **même** {@see BoardPopulation} : une
 * existence est un compte `≥ 1`, et les deux classes coexistent parce qu'une carte qui dit
 * « *a stunned unit* » et une carte qui dit « *two or more gear* » ne se lisent pas pareil dans un
 * journal — `exists:is_stunned` contre `count:at_least:2`. Le partage du balayage rend leur accord
 * structurel (`BoardPopulation` `#jamais-deux-balayages`) ; deux libellés le rendent lisible.
 *
 * <a id="other"></a>
 * ## « *other* » est une EXCLUSION du sujet, pas un filtre
 *
 * `Patched Porobot` lit « *if you control 3 or more **other** gear* » et `Shen, Leader of the Kinkou
 * Order` « *exactly one **other** unit you control here* » : la grammaire l'écrit `excludes.role:
 * self`, et ce que ça retire du compte est la **source de la capacité** — la même lecture que
 * `FriendlyGrant::$excludesSource` fait pour une passive, et que la 740.2.a fait pour « *alone* ».
 * Sans elle, `Patched Porobot` se compterait lui-même et « 3 autres » deviendrait « 3 en tout ».
 *
 * <a id="sans-sujet"></a>
 * ## Sans sujet, un « *other* » ou un « *here* » ne se compte PAS — et le refus est un `false`
 *
 * `BoardPopulation::matching()` rend `null` quand « *here* » n'a pas de référent, et ce prédicat en
 * tire `false` sans regarder le nombre : la 359.3.e.14.a fait tomber une instruction liée dont
 * l'antérieure a été ignorée. C'est le seul endroit où `at_most` aurait pu répondre **vrai** par
 * accident — zéro candidate y satisfait la clause, alors que la question n'a pas été posée.
 *
 * ⚠️ **Le sujet manquant ne fait PAS tomber une exclusion**, et l'asymétrie est voulue : une source
 * qui n'est plus là n'est de toute façon plus dans la population, donc `excludes` sans sujet compte
 * juste. Seul « *here* » a besoin d'un référent pour que la question ait un sens.
 */
final readonly class CountMatches implements EventLocatedPredicate
{
    public function __construct(
        /** Ce que les objets comptés doivent être (355.9) — type, contrôleur, état, Battlefield. */
        private TargetRequirement $requirement,
        /** Comment le compte se confronte au nombre (`CountComparison` `#trois-et-pas-cinq`). */
        private CountComparison $comparison,
        /** Le nombre que la carte imprime — jamais dérivé, la grammaire le donne en `constant`. */
        private int $quantity,
        /** « *other* » — la source de la capacité sort de la population (`#other`). */
        private bool $excludesSubject,
        /** Le balayage partagé, pour que « compter » et « exister » lisent la même population. */
        private BoardPopulation $population,
        /**
         * <a id="le-lieu-du-fait"></a>
         * **383.2.a — la population est bornée au Battlefield que le FAIT a nommé** (« *4+ units at
         * **that** battlefield* », `Might of Demacia - Starter`).
         *
         * C'est une propriété de la CLAUSE, posée à la compilation ; la Location elle-même arrive à
         * la détection par {@see EventLocatedPredicate::atEventLocation()}, et rien n'en est stocké.
         */
        private bool $atEventLocation = false,
        /** La Location que le détecteur a lue sur le fait, `null` tant qu'il ne l'a pas donnée. */
        private ?string $eventLocation = null,
    ) {
    }

    /**
     * **383.2.a — le même compte, borné au Battlefield du fait** (`#le-lieu-du-fait`).
     *
     * Une clause qui ne parle pas du fait se rend **elle-même** : se borner sans l'avoir demandé
     * ferait d'un « *you control 2 gear* » une question de lieu.
     */
    public function atEventLocation(?string $location): BoardPredicate
    {
        if (!$this->atEventLocation) {
            return $this;
        }

        return new self(
            $this->requirement,
            $this->comparison,
            $this->quantity,
            $this->excludesSubject,
            $this->population,
            true,
            $location,
        );
    }

    /**
     * **355.9** — la contrainte est ce qu'un lecteur doit pouvoir remonter, jamais l'arithmétique.
     *
     * Un état nommé gagne, comme chez {@see UnitExists} : « *a ready enemy unit* » se remonte à la
     * 416.2 et pas à une règle de comptage, qui n'existe pas (`CountComparison` `#pas-une-regle`).
     */
    public function rule(): string
    {
        return $this->requirement->state?->rule() ?? '355.9';
    }

    public function label(): string
    {
        return 'count:' . $this->comparison->value . ':' . $this->quantity;
    }

    /**
     * **Le `seatIndex` reçu EST le contrôleur de l'item** (740.1.a) — « *you control* » se lit
     * relativement à lui, et le balayage n'a aucune signature de plus à recevoir pour ça.
     */
    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        if ($this->atEventLocation && $this->eventLocation === null) {
            // 359.3.e.14.a — « *that battlefield* » sans référent : le fait ne nommait aucun
            // Battlefield, ou personne n'a borné ce prédicat. La question n'a pas de réponse vraie,
            // et surtout pas celle qu'un compte à zéro donnerait (`#sans-sujet`).
            return false;
        }

        $found = $this->population->matching(
            $game,
            $seatIndex,
            $subject,
            $this->requirement,
            $this->excludesSubject,
            $this->eventLocation,
        );

        if ($found === null) {
            // 359.3.e.14.a — « *here* » sans référent : la question n'a pas de réponse vraie
            // (`#sans-sujet`), et surtout pas celle qu'un compte à zéro donnerait.
            return false;
        }

        return $this->comparison->satisfiedBy(count($found), $this->quantity);
    }
}
