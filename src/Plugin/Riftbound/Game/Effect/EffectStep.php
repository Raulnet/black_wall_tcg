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
     */
    public function __construct(
        public CompiledInstruction $effect,
        public ?int $amount = null,
        public ?string $targetInstanceId = null,
        public ?TargetRequirement $requirement = null,
    ) {
        $this->assertCoherent();
    }

    /**
     * Voir `#coherence`.
     */
    private function assertCoherent(): void
    {
        $named = ($this->targetInstanceId !== null ? 1 : 0) + ($this->requirement !== null ? 1 : 0);

        if ($this->effect->needsTarget() && $named !== 1) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" acts on a target, so it needs exactly one of an instance or a '
                . 'requirement, and %d were given.',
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
