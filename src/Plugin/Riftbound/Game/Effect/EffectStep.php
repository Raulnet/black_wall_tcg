<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **Une instruction exécutable** : la Game Action à effectuer, et les deux seules choses que ce
 * moteur sait lui passer — un nombre et une cible.
 *
 * <a id="pauvre"></a>
 * ## Volontairement pauvre, parce que c'est le compilateur qui refuse
 *
 * Un nœud `action` du CardAst porte douze champs (`fromZone`, `toZone`, `resource`, `domain`,
 * `attribute`, `enterExhausted`, `ignoresCost`, `costReduction`…). Cette classe en porte deux. La
 * différence n'est pas une perte : `RiftboundEffectCompiler` **refuse de compiler** tout nœud dont
 * un champ non représentable est non nul, et la carte devient injouable
 * (`RefusalCode::EffectNotExecutable`) au lieu de résoudre à moitié.
 *
 * C'est la discipline `SILENT_DISCARD` du pipeline CardAst transposée au runtime, et c'est le seul
 * arrangement qui tienne : un pas qui accepterait un `enterExhausted` sans savoir quoi en faire
 * channelerait des runes prêtes en prétendant avoir suivi la carte.
 *
 * <a id="coherence"></a>
 * ## La cohérence est vérifiée à la construction, et bruyamment
 *
 * `amount` et `targetInstanceId` ne veulent pas dire la même chose selon l'effet — `Exhaust` n'a
 * aucun paramètre (dictionnaire), `Draw` exige un nombre, `DealDamage` exige les deux. Un pas
 * incohérent est du **code moteur qui s'est trompé**, jamais un joueur qui a mal cliqué : d'où une
 * `LogicException` et non un `TurnRuleViolationException`, la distinction que ce dépôt tient
 * partout (voir `ChainProcess::assertExecuting()`).
 *
 * <a id="deux-cibles"></a>
 * ## Deux façons de porter une cible, et elles décrivent deux moments
 *
 * | Champ | Qui le remplit | Quand |
 * |---|---|---|
 * | `targetInstanceId` | un appelant **interne** (le Combat, le Cleanup) | la cible est déjà connue |
 * | `requirement` | `RiftboundEffectCompiler`, depuis l'artefact | la cible sera **choisie** (355.5) |
 * | `boundToStep` | idem, depuis une `reference` de l'artefact | la cible est celle d'un pas ANTÉRIEUR (359.3.e.14) |
 *
 * <a id="la-troisieme"></a>
 * ## La troisième est arrivée avec le `conditional`, et elle est une LIAISON
 *
 * 359.3.e.14 : « *Some instructions may reference Game Objects affected by … other instructions in
 * a card. The referenced and referencing instructions are called “linked instructions.”* » Le
 * « *it* » d'`En Garde` (« *then an additional +1 [M] this turn if **it** is …* ») ne pose donc
 * aucune question de la 355.8 : il désigne la cible déjà choisie au rang 0, et `$boundToStep` porte
 * ce rang.
 *
 * **Un rang et pas un `bindingId`**, pour la raison qui clefe déjà la table des cibles par le rang
 * (`CompiledEffect` `#par-rang`) : c'est ce que `EffectExecutor` parcourt, et un identifiant de
 * liaison aurait demandé une seconde table pour dire la même chose.
 *
 * **Une liaison morte n'est pas une erreur** : si le pas lié a été ignoré (une cible partie du
 * plateau, 359.3.e.2), la table ne porte rien à ce rang, et la 359.3.e.14.a l'écrit — « *If the
 * earlier linked instruction is ignored for any reason, the later linked instruction will also be
 * ignored.* » L'exécuteur y répond par le `null` que `#ignorees` traite partout ailleurs.
 *
 * <a id="deux-instructions"></a>
 * ## Deux natures d'instruction, une seule forme de pas
 *
 * `$effect` n'est plus une `ExecutableEffect` depuis la tranche 2 de la task-23 mais une
 * {@see CompiledInstruction} : une **Game Action** (408-444) ou un effet de **couche** (473-480).
 * La forme du pas ne change pas d'un iota — un nombre, une cible, et les mêmes contrôles de
 * cohérence —, parce que ce qui varie entre les deux est ce qu'elles font, pas ce qu'on leur
 * passe. Voir `CompiledInstruction` `#pourquoi-deux` pour pourquoi une seule énumération ne
 * pouvait pas les porter.
 *
 * Un pas qui cible en porte donc **exactement un des deux**, jamais les deux ni aucun. La raison
 * tient en une phrase : une compilation est une fonction pure d'un `cardId`, un choix est un fait
 * de partie — voir `TargetRequirement` `#pourquoi-pas-l-instance`. Le rapprochement se fait à la
 * résolution, dans `EffectExecutor::execute()`, qui reçoit les choix que le `ChainItem` a figés.
 */
final readonly class EffectStep
{
    /**
     * @param int|null $amount le nombre que l'instruction porte, ou `null` quand l'effet n'en prend
     *                         pas. Pour `Heal`, `null` veut dire « effacer tous les dégâts » (418.1)
     * @param string|null $targetInstanceId l'objet visé (355.8) quand un appelant interne le
     *                                      connaît déjà — voir `#deux-cibles`
     * @param TargetRequirement|null $requirement ce que la cible devra être (355.9), quand elle
     *                                            reste à choisir — voir `#deux-cibles`
     * @param int|null $boundToStep le rang du pas dont la cible est aussi la sienne (359.3.e.14) —
     *                              voir `#la-troisieme`
     */
    public function __construct(
        public CompiledInstruction $effect,
        public ?int $amount = null,
        public ?string $targetInstanceId = null,
        public ?TargetRequirement $requirement = null,
        public ?int $boundToStep = null,
    ) {
        $this->assertCoherent();
    }

    /**
     * Voir `#coherence`.
     */
    private function assertCoherent(): void
    {
        $named = ($this->targetInstanceId !== null ? 1 : 0)
            + ($this->requirement !== null ? 1 : 0)
            + ($this->boundToStep !== null ? 1 : 0);

        if ($this->boundToStep !== null && $this->boundToStep < 0) {
            throw new \LogicException(sprintf(
                'Rule 359.3.e.14: effect "%s" is linked to step %d, which is not a rank.',
                $this->effect->label(),
                $this->boundToStep,
            ));
        }

        if ($this->effect->needsTarget() && $named !== 1) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" acts on a target, so it needs exactly one of an instance, a '
                . 'requirement or a link, and %d were given.',
                $this->effect->rule(),
                $this->effect->label(),
                $named,
            ));
        }

        if (!$this->effect->needsTarget() && $named !== 0) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" takes no target, yet one was given.',
                $this->effect->rule(),
                $this->effect->label(),
            ));
        }

        if ($this->effect->needsAmount() && $this->amount === null) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" needs an amount and none was given.',
                $this->effect->rule(),
                $this->effect->label(),
            ));
        }

        if ($this->amount !== null && !$this->effect->takesAmount()) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" takes no amount, yet %d was given.',
                $this->effect->rule(),
                $this->effect->label(),
                $this->amount,
            ));
        }

        if ($this->amount !== null && $this->amount < 0) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" was given a negative amount (%d).',
                $this->effect->rule(),
                $this->effect->label(),
                $this->amount,
            ));
        }
    }
}
