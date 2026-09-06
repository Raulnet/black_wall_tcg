<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **390 — le pas qui POSE une capacité retardée**, et qui ne fait rien d'autre.
 *
 * ```
 * 390.    Delayed Abilities are a type of Ability that specifies a window of applicability during
 *         which they are active.
 * 390.4.  Delayed Passive Abilities are Passive Abilities that are applicable only during a
 *         specified window of time. The time that the Delayed Passive Ability applies will be
 *         recognized in the effect that initiates it.
 * ```
 *
 * <a id="pas-un-effet"></a>
 * ## Une TROISIÈME nature d'instruction, et le motif est celui du `modifier`
 *
 * {@see CompiledInstruction} `#pourquoi-deux` disait « une Game Action, ou un effet de couche, et
 * pas davantage ». Une capacité retardée n'est ni l'un ni l'autre : elle ne touche à rien au moment
 * où elle s'exécute — elle **inscrit** une capacité que le plateau portera, et c'est un autre
 * moment qui la lira. C'est mot pour mot la raison qui a donné sa porte à
 * {@see ModifierInstruction} (« *il ne fait rien au plateau, il pose un effet qui s'y appliquera* »),
 * poussée d'un cran : celle-ci ne pose même pas d'effet, elle pose une **attente**.
 *
 * <a id="deux-charges"></a>
 * ## Deux charges utiles, exclusives, et le compilateur refuse tout le reste par son NOM
 *
 * | ce que la carte écrit | ce que ce pas porte | qui le lit |
 * |---|---|---|
 * | « *Units you play this turn enter ready* » | `$entersReady` + `$applies` | {@see \App\Plugin\Riftbound\Game\Play\EntryStateResolver} (359.2.c/d remplacée) |
 * | « *the next spell you play this turn costs 5 less* » | `$costModifier` | {@see \App\Plugin\Riftbound\Game\Play\CostResolver} (356.4) |
 *
 * Les deux sont des **passives retardées** (390.4) — la seule des trois sortes de la 390 que cette
 * tranche écrit. Un **déclencheur** retardé (390.2) et un **Replacement** retardé (390.3) sont
 * refusés par leur nom, et le dossier de la task-86 dit ce que chacun coûterait.
 *
 * <a id="pourquoi-pas-des-pas"></a>
 * ## Pourquoi une charge TYPÉE et pas une `list<EffectStep>`
 *
 * Parce qu'aucun de ses deux lecteurs n'exécute quoi que ce soit. `EntryStateResolver` répond à
 * « *comment cet objet entre-t-il ?* » et `CostResolver` à « *combien coûte cette carte ?* » : ce
 * sont des **lectures**, faites hors de toute résolution, et leur passer des pas exécutables aurait
 * demandé un exécuteur là où il n'y a personne à exécuter. Le compilateur traduit donc
 * `appliedEffect` dans le vocabulaire du lecteur — un booléen d'état d'entrée, un
 * {@see CostModifier} — et refuse tout ce qu'aucun des deux ne sait lire.
 *
 * **`$applies` décrit la carte JOUÉE, pas une cible** (355.9.b) : rien n'est désigné, donc la 355.8
 * n'a aucun occupant ici et `needsTarget()` répond `false`.
 */
final readonly class DelayedInstruction implements CompiledInstruction
{
    /**
     * @param TargetRequirement $applies      355.9.b — ce que la carte jouée doit être pour que
     *                                        l'entrée l'atteigne
     * @param bool|null         $entersReady  359.2.c/d remplacée — l'état d'entrée que l'entrée
     *                                        écrit, `null` quand ce n'est pas sa charge utile
     * @param CostModifier|null $costModifier 356.4 — la remise que l'entrée crée
     */
    public function __construct(
        public DelayedWindow $window,
        public DelayedQuantifier $quantifier,
        public TargetRequirement $applies,
        public ?bool $entersReady = null,
        public ?CostModifier $costModifier = null,
    ) {
        if (($entersReady === null) === ($costModifier === null)) {
            // Du code moteur qui s'est trompé, jamais un joueur : le compilateur ne construit ce
            // pas qu'après avoir reconnu l'une des deux formes, et refusé toutes les autres.
            throw new \LogicException('Rule 390: a delayed ability carries exactly one payload.');
        }
    }

    public function rule(): string
    {
        return '390';
    }

    /**
     * Le nom que le journal, la couverture et un refus lisent — **le mot de la règle**, jamais ce
     * que la charge utile fera : ce qui s'exécute ici est une inscription, et deux cartes qui
     * inscrivent deux choses ouvrent le même chantier.
     */
    public function label(): string
    {
        return 'delayed';
    }

    /** `false` — rien n'est désigné : `$applies` DÉCRIT une population (355.9.b, 355.10.d). */
    public function needsTarget(): bool
    {
        return false;
    }

    /** `false` — l'inscription ne regarde aucune main. */
    public function choosesFromHand(): bool
    {
        return false;
    }

    /** `false` — ni le dessus d'aucun deck. */
    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    /** `false` — une capacité retardée n'agit sur aucun objet, sa source comprise. */
    public function mayNameItsSource(): bool
    {
        return false;
    }

    /** `false` — une inscription ne porte aucun nombre ; le montant vit dans sa charge utile. */
    public function takesAmount(): bool
    {
        return false;
    }

    /** `false` — même raison. */
    public function needsAmount(): bool
    {
        return false;
    }
}
