<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *if your other units have total Might 5 or more* »** (`Kinkou Initiate`, unl-097-219) — la
 * SOMME des Might courantes d'une population, confrontée à un nombre.
 *
 * ```
 * 142.4.b. [la Might COURANTE d'une unité — celle que les couches 473-480 calculent]
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * ```
 *
 * <a id="la-might-courante-et-jamais-limprimee"></a>
 * ## Elle demande la Might COURANTE, et c'est ce qui la distingue de tous ses voisins
 *
 * {@see CountMatches} et {@see UnitExists} comptent des objets : le corpus et le plateau suffisent.
 * Celle-ci demande un **nombre calculé** — la Might qu'un `+X this turn` (477.3), un compteur
 * (703), un gear attaché (137), une Empowered Ability ou un niveau d'XP (824.1.c) ont déplacée —,
 * donc elle traverse {@see UnitMight}, c'est-à-dire `LayersResolver`. C'est la première condition de
 * plateau de ce moteur à le faire.
 *
 * <a id="pourquoi-elle-nentre-pas-dans-une-passive"></a>
 * ## ⚠️ ELLE NE PEUT PAS ÊTRE LA CONDITION D'UNE PASSIVE, et c'est une borne de RÈGLE
 *
 * `LayersResolver::friendlyGrants()` `#chaque-ami` ne demande **aucune** Might résolue, exprès :
 * une passive amie qui se demanderait sa propre valeur relancerait le point fixe de la 476 sur
 * lui-même. Une condition qui lit une Might est évaluée *pendant* ce calcul, donc elle ferait
 * exactement ça. `PassiveAbility` `#la-condition-est-lue` refuse donc `condition:comparison:*` par
 * son nom, et ce n'est pas un lecteur manquant — c'est la règle qui l'interdit.
 *
 * **Ce prédicat n'a qu'un appelant** : le `conditional` d'un effet, résolu bien après que les
 * couches ont fini (340.1).
 *
 * <a id="une-unite-sans-might"></a>
 * ## Un objet dont la Might est `null` ne compte pas, et il ne vaut PAS zéro
 *
 * `UnitMight::of()` rend `null` pour « ce n'est pas une Unit » (`src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md#pas-la-might`),
 * et un `0` ajouté à une somme serait indistinguable d'une unité de 0 Might. La population est déjà
 * bornée par son `cardTypeIds` — le seul nœud du corpus dit `unit` —, donc ce cas n'a pas
 * d'occupant ; l'écrire quand même garde la somme juste le jour où un gear entrera dans un filtre.
 */
final readonly class TotalMightIs implements BoardPredicate
{
    public function __construct(
        /** Ce que les objets sommés doivent être (355.9). */
        private TargetRequirement $requirement,
        /** « *other* » — la source de la capacité sort de la somme ({@see CountMatches} `#other`). */
        private bool $excludesSubject,
        private StatComparison $comparison,
        private int $quantity,
        /** Le balayage partagé, pour que « sommer » et « compter » lisent la même population. */
        private BoardPopulation $population,
        /** 142.4.b — la Might COURANTE, servie par `LayersResolver` (`#la-might-courante-et-jamais-limprimee`). */
        private UnitMight $might,
    ) {
    }

    /** 142.4.b — la statistique lue, jamais l'arithmétique qui la confronte. */
    public function rule(): string
    {
        return '142.4.b';
    }

    public function label(): string
    {
        return 'total_might:' . $this->comparison->value . ':' . $this->quantity;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $found = $this->population->matching(
            $game,
            $seatIndex,
            $subject,
            $this->requirement,
            $this->excludesSubject,
        );

        if ($found === null) {
            // 359.3.e.14.a — « *here* » sans référent : la question n'a pas de réponse vraie, et
            // surtout pas celle qu'une somme à zéro donnerait ({@see CountMatches} `#sans-sujet`).
            return false;
        }

        $total = 0;

        foreach ($found as $card) {
            // `null` = « ce n'est pas une Unit » : on l'écarte, on ne l'ajoute pas à zéro
            // (`#une-unite-sans-might`).
            $total += $this->might->of($game, $card) ?? 0;
        }

        return $this->comparison->satisfiedBy($total, $this->quantity);
    }
}
