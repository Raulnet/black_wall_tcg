<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **« *For each friendly unit, you may spend its buff to ready it* »** (`Overt Operation`, task-151,
 * ⚖️ n°7 option A) — N questions de la 383.3.a.3 à UN rang, une par membre d'une population.
 *
 * ```
 * 355.10.d.  … Game Objects … programmatically selected … rather than chosen.
 * 383.3.a.3. … the controller of the ability makes the decision … on resolution.
 * 702.2.b.   A player can only spend buffs on units they control.
 * ```
 *
 * <a id="n-questions-a-un-rang"></a>
 * ## Une population lue à la résolution, et une question par membre
 *
 * `#executer-n-fois` (task-82) déroule N copies à la COMPILATION quand N est écrit ; ici N est la
 * population AU MOMENT DE RÉSOUDRE, et chaque membre porte SA question (« *you may spend ITS buff* »).
 * C'est la forme de la 132 (« *up to N* », N désignations successives à un rang) appliquée à l'arrêt
 * `ResolutionCost` de la 83 : la boucle d'`EffectExecutor::execute()` s'arrête sur ce rang, `PlayCard`
 * pose la question du PREMIER membre qui n'a pas répondu, et la réponse (`rescost:accept:{instance}`
 * / `rescost:decline:{instance}`) est figée dans les choix de l'item sous
 * `foreach:{rang}:{instance}` (`choiceKey()`, opaque, 355.15) — **aucun schéma ne monte**. La
 * population est RELUE à chaque question : une unité arrivée entre deux réponses est un membre de
 * plus, une unité partie n'est plus demandée.
 *
 * **Le coût du membre est un buff dépensé SUR LUI** (« *its buff* », 702.2.b), jamais une
 * désignation : le membre est l'objet, et le `then` le lit par son rang (`boundToStep`, la liaison
 * `each_item` de la grammaire). Accepter sans buff ne paie rien (702.2.b.1), donc `accept` n'est
 * offert que sur un membre buffé — une offre doit être vraie.
 */
final readonly class ForEachInstruction implements CompiledInstruction
{
    /**
     * @param TargetRequirement $population 355.10.d — les membres, relus à chaque question
     * @param list<EffectStep>  $then       ce qu'accepter débloque, le membre au rang de ce pas
     */
    public function __construct(
        public TargetRequirement $population,
        public array $then,
    ) {
        if ($then === []) {
            throw new \LogicException('Rule 383.3.a.3: a "for each … you may" unlocks something.');
        }
    }

    /** La clef du choix figé d'un membre (`#n-questions-a-un-rang`). */
    public static function choiceKey(int $stepIndex, string $instanceId): string
    {
        return sprintf('foreach:%d:%s', $stepIndex, $instanceId);
    }

    /**
     * Le premier membre qui n'a pas encore répondu, dans l'ordre de la population, ou `null`.
     *
     * @param list<CardInstance> $members
     */
    public static function nextMember(array $members, ChainItem $item, int $stepIndex): ?CardInstance
    {
        foreach ($members as $member) {
            if ($item->choice(self::choiceKey($stepIndex, $member->instanceId)) === null) {
                return $member;
            }
        }

        return null;
    }

    public function rule(): string
    {
        return '383.3.a.3';
    }

    public function label(): string
    {
        return 'for_each';
    }

    /** `false` — la population est programmatique (355.10.d), personne ne la désigne. */
    public function needsTarget(): bool
    {
        return false;
    }

    public function choosesFromHand(): bool
    {
        return false;
    }

    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
