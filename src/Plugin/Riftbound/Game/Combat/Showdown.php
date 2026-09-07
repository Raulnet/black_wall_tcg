<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Combat;

/**
 * **Ce qui se passe à un Battlefield** : un Showdown (341-348), et éventuellement le Combat dont
 * il est le premier Step (463-466).
 *
 * <a id="un-seul-objet"></a>
 * ## Un seul objet pour les deux, parce que la 308.1 les traite pareil
 *
 * ```
 * 308.1. If a Showdown or Combat is in progress, the turn is in a Showdown State.
 * 464.2. When Combat opens, it either opens with a Combat Showdown, or the current Showdown
 *        becomes a Combat Showdown.
 * ```
 *
 * Tout Combat **s'ouvre** en Showdown, et l'axe de la 308.1 ne distingue jamais les deux : c'est ce
 * qui justifie un objet unique plutôt qu'un `$showdown` et un `$combat` qui pourraient se
 * contredire sur le même Battlefield. Ce qui fait d'un Showdown un **Combat** est `$step`
 * (`CombatStep` `#null-est-une-valeur`), exactement le « *un champ, pas deux classes* » que la spec
 * demandait.
 *
 * **Une seule instance à la fois**, et la règle l'exige deux fois : la 460 ne fait commencer un
 * Combat que s'il n'y a « *no Showdown or Combat ongoing at any other Battlefield* », et les
 * 323.12/323.13 font choisir **un** Battlefield au Turn Player. `Boardgame` la porte donc en champ
 * nullable et non en liste — comme la Chain, unique par construction (330.1).
 *
 * <a id="attacker"></a>
 * ## Attacker et Defender sont DÉRIVÉS de Contested, et stockés quand même
 *
 * La 464.2.c.1 les définit par un fait du plateau — « *the player whose unit(s) applied the
 * Contested status* » — donc on pourrait les relire de `Battlefield::contestedBy()`. Ils sont
 * stockés ici parce que la 466.5.a **efface Contested** au Step 3 alors que la 466.7.a ne retire
 * les désignations qu'à la toute fin : entre les deux, la dérivation ne répondrait plus, et c'est
 * précisément l'intervalle où la 466.3 s'en sert pour dire qui a gagné.
 *
 * `null` pour les deux tant que le Step 1 ne les a pas établis (464.2.c) : un Non-Combat Showdown
 * n'en a jamais.
 *
 * <a id="passes"></a>
 * ## Le compteur de passes est celui de la 347.2.a, pas celui de la Chain
 *
 * ```
 * 347.2.a. If all Players have passed once in sequence, the Showdown ends.
 * 348.   If all players pass Focus without playing a spell or activating an ability, then the
 *        Showdown Closes.
 * ```
 *
 * « *in sequence* » est le mot qui compte : jouer quoi que ce soit **remet le compteur à zéro**,
 * puisque le Focus repasse (347.1.b) et que la séquence recommence. C'est le même mécanisme que la
 * 339.1 sur la Chain et un compteur distinct : celui-ci compte des passes de **Focus**, l'autre des
 * passes de **Priority**, et une fenêtre de Reactions ouverte pendant un Showdown fait tourner les
 * deux en même temps.
 */
final class Showdown implements \JsonSerializable
{
    /**
     * 464.2.c.3 — les deux désignations, portées par un **marqueur de statut** sur l'instance.
     *
     * Un marqueur et pas un champ, pour la raison que la 466.7.a rend évidente : elles durent le
     * temps d'un Combat et se retirent « *from all Units* », donc un champ dédié aurait demandé une
     * montée de schéma pour un état qui vit trois pas. `CardInstance::$statusMarkers` existe
     * précisément pour ça.
     */
    public const ATTACKER = 'attacker';

    public const DEFENDER = 'defender';

    public function __construct(
        /** 344 / 461.1 — le Battlefield où ça se passe, par sa position dans la Battlefield Zone. */
        public readonly int $battlefieldIndex,
        /** `null` = Non-Combat Showdown (344.2). Sinon, le Step du Combat en cours (463). */
        private ?CombatStep $step = null,
        private ?int $attackerIndex = null,
        private ?int $defenderIndex = null,
        private int $consecutivePasses = 0,
        /**
         * <a id="lexcedent"></a>
         * **465.2.c.4 — ce que chaque siège a assigné AU-DELÀ du létal**, clefé par siège
         * (task-98, schéma 1.42).
         *
         * Il est stocké parce que **deux pas de moteur le séparent de son lecteur** : le Damage
         * Step (465) assigne, le Resolution Step (466) crie le `combat_won` et le `conquered` que
         * « *if you assigned 3 or more excess damage* » interroge — deux tâches distinctes, donc
         * deux snapshots. Le recalculer au second serait faux : le Combat Cleanup (466.1) a retiré
         * les dégâts des unités mortes (323.5), et le nombre serait celui d'un plateau qui n'existe
         * plus (⚖️ n°3 de la task-98, option B écartée).
         *
         * **Une clef ABSENTE dit « aucune assignation n'a eu lieu »** — la 465.1 saute le Damage
         * Step quand un seul camp reste — et `0` dit « on a assigné, sans excédent ». Les deux ne
         * disent pas la même chose, et c'est le contrat entier de la charge utile
         * ({@see \App\Plugin\Riftbound\Game\Trigger\EventFacts} `#absente`).
         *
         * @var array<int, int>
         */
        private array $excessAssigned = [],
    ) {
    }

    /** 465.2.c.4 — voir `#lexcedent`. Écrit une fois par siège, au Damage Step. */
    public function recordExcessAssigned(int $seatIndex, int $excess): void
    {
        $this->excessAssigned[$seatIndex] = $excess;
    }

    /** 465.2.c.4 — voir `#lexcedent`. `null` dit « ce siège n'a rien assigné du tout ». */
    public function excessAssignedBy(int $seatIndex): ?int
    {
        return $this->excessAssigned[$seatIndex] ?? null;
    }

    /** 463 — le Step courant, `null` pour un Non-Combat Showdown. */
    public function step(): ?CombatStep
    {
        return $this->step;
    }

    /** 459 — est-ce un Combat, par opposition à un Non-Combat Showdown (348.2) ? */
    public function isCombat(): bool
    {
        return $this->step !== null;
    }

    /**
     * 460.1 / 323.14 — « *that Showdown will become a Combat Showdown and a Combat will be
     * initiated there* ».
     *
     * **Idempotente, et c'est la 322 qui l'exige** : le Cleanup répète ses sous-étapes jusqu'au
     * point fixe, donc la 323.14 repassera sur un Showdown déjà promu. Promouvoir deux fois
     * remettrait le Combat à son Step 1 au milieu de ses dégâts.
     */
    public function becomesCombat(): void
    {
        if ($this->step === null) {
            $this->step = CombatStep::Showdown;
        }
    }

    /** 464.2.c.3 — les désignations, établies une fois au Step 1. Voir `#attacker`. */
    public function designate(int $attackerIndex, int $defenderIndex): void
    {
        $this->attackerIndex = $attackerIndex;
        $this->defenderIndex = $defenderIndex;
    }

    public function attackerIndex(): ?int
    {
        return $this->attackerIndex;
    }

    public function defenderIndex(): ?int
    {
        return $this->defenderIndex;
    }

    /** 464.2.c.3 — la désignation de ce siège, ou `null` s'il n'en a aucune. */
    public function designationOf(int $seatIndex): ?string
    {
        return match ($seatIndex) {
            $this->attackerIndex => self::ATTACKER,
            $this->defenderIndex => self::DEFENDER,
            default => null,
        };
    }

    /**
     * 348.1 / 465.3 — le Combat entre dans un Step nommé.
     *
     * **Nommé et non « suivant »**, et ce n'est pas un détail de style : la 348.1 fait passer du
     * Step 1 au Step 2 quand *tout le monde a passé* et la 465.3 du Step 2 au Step 3 « *skipping the
     * FEPR process* » — deux transitions dont aucune n'est « avance d'un cran », puisque chacune a
     * sa condition. Un `advanceStep()` incrémental aurait rendu impossible de dire, en lisant un
     * appel, quelle règle le justifie.
     */
    public function enterStep(CombatStep $step): void
    {
        $this->step = $step;
    }

    /** 347.2.b — un siège passe le Focus sans rien jouer. Voir `#passes`. */
    public function passed(): void
    {
        ++$this->consecutivePasses;
    }

    /**
     * 347.1.b — quelqu'un a joué, donc la séquence de la 347.2.a recommence.
     *
     * Appelée par le Process of Play et non par cette classe : c'est *jouer* qui casse la séquence,
     * et cette classe ne sait pas ce qu'est jouer.
     */
    public function somethingWasPlayed(): void
    {
        $this->consecutivePasses = 0;
    }

    public function consecutivePasses(): int
    {
        return $this->consecutivePasses;
    }

    /**
     * 347.2.a / 348 — tous les joueurs ont-ils passé une fois de suite ?
     *
     * Le nombre de sièges est un **argument** et non une constante : la 347.2.a dit « *all
     * Players* », donc c'est une propriété du Mode of Play, et un Duel n'est pas le seul mode que
     * `GameMode` prévoit. L'écrire `>= 2` ici aurait enfermé la règle dans le mode d'aujourd'hui.
     */
    public function everyoneHasPassed(int $seatCount): bool
    {
        return $this->consecutivePasses >= $seatCount;
    }

    /**
     * @return array{battlefieldIndex: int, step: string|null, attacker: int|null, defender: int|null, passes: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'battlefieldIndex' => $this->battlefieldIndex,
            'step' => $this->step?->value,
            'attacker' => $this->attackerIndex,
            'defender' => $this->defenderIndex,
            'passes' => $this->consecutivePasses,
            // 465.2.c.4 — voir `#lexcedent`. Un objet clefé par siège, vide tant qu'aucun Damage
            // Step n'a eu lieu : « personne n'a assigné » n'est pas « personne n'a excédé ».
            'excessAssigned' => $this->excessAssigned,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            battlefieldIndex: (int) $data['battlefieldIndex'],
            step: isset($data['step']) ? CombatStep::from((string) $data['step']) : null,
            attackerIndex: isset($data['attacker']) ? (int) $data['attacker'] : null,
            defenderIndex: isset($data['defender']) ? (int) $data['defender'] : null,
            consecutivePasses: (int) ($data['passes'] ?? 0),
            // Absent d'un état 1.41, et une table vide en est la lecture EXACTE : rien ne notait
            // l'excédent, donc aucune condition ne pouvait l'interroger.
            excessAssigned: self::excessIn($data['excessAssigned'] ?? null),
        );
    }

    /**
     * 465.2.c.4 — la table d'excédents telle qu'un payload la porte, clefs et valeurs réduites à
     * des entiers (`#lexcedent`).
     *
     * @return array<int, int>
     */
    private static function excessIn(mixed $data): array
    {
        if (!is_array($data)) {
            return [];
        }

        $excess = [];
        foreach ($data as $seat => $amount) {
            $excess[(int) $seat] = (int) $amount;
        }

        return $excess;
    }
}
