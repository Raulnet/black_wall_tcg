<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;

/**
 * **D'où un {@see CompiledEffect} vient** — de quoi le RECOMPILER à l'identique, et rien d'autre.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi une adresse, et pourquoi maintenant
 *
 * Une compilation est une **fonction pure** de (`cardId`, section, rang de capacité, choix figés
 * de la 355.15) — c'est la phrase que ce moteur répète depuis la task-58, et c'est elle qui permet
 * de ne sérialiser aucun `CompiledEffect` dans un snapshot. Tant que rien de la résolution ne
 * survivait à la résolution, personne n'avait besoin de nommer ces quatre coordonnées : l'appelant
 * les avait sous la main.
 *
 * La 391 change cela. Une **capacité retardée** est posée par une résolution et lue **plus tard**,
 * par un autre chemin, sur un plateau relu d'un snapshot : ce qu'il faut alors est de retrouver le
 * même nœud. L'adresse est cette clef, et le ⚖️ n°1 de la task-86 en fait la forme stockée — « *la
 * recette, jamais l'effet* ».
 *
 * **`$abilityIndex` vaut `null` quand l'effet est celui de la CARTE** (`compile()`), qui fusionne
 * les pas de toutes ses capacités : le rang du pas est alors celui de la liste fusionnée, et
 * `$section` ne dit rien de plus que son défaut. Non `null`, c'est l'adresse d'**une** capacité
 * (`compileAbility()`), et le rang est celui de ses pas à elle.
 *
 * **Elle ne voyage PAS dans un snapshot par elle-même** : ce que le plateau porte est une
 * {@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility}, qui la recopie champ par champ.
 *
 * @see CompiledEffect::$address le champ qui la porte
 */
final readonly class EffectAddress
{
    /**
     * @param array<string, mixed> $choices 355.15 — les choix déjà figés, sans lesquels une carte
     *                                      modale recompilerait une autre branche que celle jouée
     */
    public function __construct(
        public string $cardId,
        public AbilitySection $section = AbilitySection::RulesText,
        public ?int $abilityIndex = null,
        public array $choices = [],
        /**
         * <a id="la-branche-reflexe"></a>
         * **388.1.b / 389.1 — la branche d'un Reflexive Trigger** que cet item exécute (task-162,
         * schéma 1.68) : l'adresse est celle de la capacité qui l'a créé, et ce rang dit laquelle de
         * ses branches ({@see ReflexiveTriggerInstruction}). `null` partout ailleurs. **Sans rang de capacité**, la
         * branche est celle d'un SORT (task-207, schéma 1.93) : c'est l'effet de la carte qui l'a posée.
         */
        public ?int $reflexiveBranch = null,
        /**
         * **391.2 — le rang de l'inscription dont CET effet est l'effet retardé** (task-218), `null` partout ailleurs.
         * Posé par le compilateur sur l'effet qu'une capacité retardée résout, il est ce qui ADRESSE une capacité
         * qu'un de ses pas accorde ({@see GrantedAbilityIndex} `#deux-adresses`). Jamais stocké : l'item porte déjà
         * le rang de son inscription.
         */
        public ?int $delayedStep = null,
    ) {
        if ($reflexiveBranch !== null && $reflexiveBranch < 0) {
            throw new \LogicException('Rule 389.1: a reflexive branch is designated by its rank.');
        }
    }
}
