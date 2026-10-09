<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Combat;

/**
 * **Les trois Steps of Combat** (règle 465) — vocabulaire fermé, un `case` par Step du règlement.
 *
 * ```
 * 466. Step 1: The Combat Showdown Step
 * 467. Step 2: The Combat Damage Step
 * 468. Step 3: The Resolution Step
 * ```
 *
 * <a id="null-est-une-valeur"></a>
 * ## `null` n'est pas un quatrième `case`, c'est l'absence de Combat
 *
 * `Showdown::$step` est **nullable**, et ce `null` porte une distinction que le règlement fait et
 * qu'un quatrième `case` aurait effacée : un **Non-Combat Showdown** (344.2, 348.2). Les deux se
 * ressemblent — même fenêtre, même Focus qui circule, même 347 — et ne se terminent pas pareil :
 * la 348.1 enchaîne sur les Steps restants d'un Combat, la 348.2 établit directement le contrôle.
 *
 * C'est le « *un champ, pas deux classes* » que la spec de la task-06 demandait, et le champ est
 * celui-ci : **avoir un Step, c'est être un Combat**.
 *
 * <a id="ordre"></a>
 * ## Chaque transition a sa règle, donc il n'y a pas de « Step suivant »
 *
 * Un `next()` incrémental aurait été plus court et faux d'intention : la 348.1 fait passer du Step 1
 * au Step 2 **quand tous les joueurs ont passé le Focus**, et la 467.3 du Step 2 au Step 3 en
 * « *skipping the FEPR process and cancelling any outstanding tasks* ». Deux conditions différentes,
 * donc `Showdown::enterStep()` prend le Step qu'on veut et l'appelant cite sa règle. Seul le Step 1
 * attend quelqu'un.
 */
enum CombatStep: string
{
    /** 466 — la fenêtre de la 341, dont le Focus circule (347) jusqu'à ce que tous passent (348). */
    case Showdown = 'combat_showdown';

    /** 467 — les Might s'additionnent et les dégâts sont assignés puis infligés, simultanément. */
    case Damage = 'combat_damage';

    /** 468 — Combat Cleanup, résultat, contrôle, Conquer, fin du Combat. */
    case Resolution = 'resolution';

    public function rule(): string
    {
        return match ($this) {
            self::Showdown => '464',
            self::Damage => '465',
            self::Resolution => '466',
        };
    }

    /**
     * Ce Step attend-il un joueur ?
     *
     * Un seul le fait — la 347 donne le Focus au joueur qui peut jouer ou passer. Les deux autres
     * sont des **tâches** que personne ne décide (467.1, 468.2 : « *The following Tasks become
     * Outstanding* »), au même titre que celles d'un tour.
     */
    public function awaitsAPlayer(): bool
    {
        return $this === self::Showdown;
    }
}
