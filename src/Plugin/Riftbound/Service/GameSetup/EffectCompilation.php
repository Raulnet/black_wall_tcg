<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\CompiledEffect;

/**
 * Ce que `RiftboundEffectCompiler` répond d'une carte — **trois issues, pas deux**.
 *
 * | Issue | Ce que ça veut dire | Exemple du corpus |
 * |---|---|---|
 * | exécutable, avec un effet | tout le texte est compilé | `Progress Day` (« Draw 4 ») |
 * | exécutable, **sans** effet | la carte n'a rien à exécuter en résolvant | les cinq unités vanilla de la task-03 |
 * | refusée | ce moteur ne sait pas tout faire | les 230 autres sorts |
 *
 * La deuxième ligne est celle qu'un `?CompiledEffect` seul ne saurait pas dire : `null` y voudrait
 * dire à la fois « rien à faire » et « je ne sais pas faire », et confondre les deux rendrait
 * jouable tout ce que le compilateur refuse.
 *
 * <a id="inerte"></a>
 * ## Une carte exécutable peut l'être en ayant PAYÉ quelque chose
 *
 * Depuis la décision du 2026-08-16 (`EventProducer` `#grain`), une carte dont une capacité
 * déclenchée ne peut pas partir reste exécutable — mais ce n'est pas gratuit, et `inertTriggers`
 * est ce qui empêche de le taire. Il porte les capacités neutralisées, avec l'événement qui
 * n'arrive pas et la raison.
 *
 * **Il n'a plus qu'UN lecteur depuis le 2026-08-25 (task-37)** : `riftbound:effects:coverage`, qui
 * les **compte** — une inertie est datée du moteur, donc elle sera refusée à nouveau
 * (`EventProducer` `#vacuite`). Le second disait ceci :
 *
 * > et `RiftboundEffectCompiler::withholdsStandardMove()` y lit la **retenue** qu'une des deux
 * > formes d'inertie exige.
 *
 * **Deux choses y étaient fausses**, et il vaut de le noter : le nom (la méthode s'appelait
 * `standardMoveWithheldFor()` — `withholdsStandardMove()` vit sur `InertTrigger`), et désormais le
 * fond. Il n'y a plus qu'**une** forme d'inertie : `move_completed` a son émetteur, donc le cas 2 de
 * `EventProducer` `#grain` n'a plus d'exemple et la retenue du Standard Move n'existe plus.
 *
 * Il est vide sur une carte refusée, et sur l'immense majorité des cartes jouables.
 *
 * <a id="cout-de-base"></a>
 * ## `baseCost` — ce qu'il faut payer AVANT que la capacité existe sur la Chain (383.3.b)
 *
 * ```
 * 383.3.b.   If a Triggered Ability contains a cost within instructions at the beginning of the
 *            effect …, that cost is treated as the base cost of the Triggered Ability.
 * 383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
 * ```
 *
 * Il est **séparé** de `$effect` et non son premier pas, parce que les deux ne se produisent ni au
 * même moment ni sous la même règle : le coût se paie à la **finalisation** (337.1), l'effet
 * s'exécute à la **résolution** (340.1), et la fenêtre de la 359.3.c s'ouvre **entre les deux**. Les
 * réunir en une liste de pas ferait payer le coût après que l'adversaire a eu son opportunité de
 * répondre, et surtout ferait exécuter l'effet d'une capacité dont le coût est **impayable** — que
 * la 383.3.b.1 retire de la Chain.
 *
 * Il est `null` pour tout le reste, `$effect` portant alors le texte entier : une capacité
 * **activée** paie ses coûts par un autre chemin (404, {@see ActivationCost}), et une carte n'a
 * pas de coût de base au sens de la 383.3.
 */
final readonly class EffectCompilation
{
    /**
     * @param list<InertTrigger> $inertTriggers les capacités déclenchées que ce moteur a
     *                                          neutralisées plutôt que de refuser la carte (`#inerte`)
     */
    private function __construct(
        public bool $isExecutable,
        public ?CompiledEffect $effect,
        public ?EffectCompilationRefusal $refusal,
        public ?string $detail,
        public array $inertTriggers = [],
        public ?CompiledEffect $baseCost = null,
    ) {
    }

    /**
     * @param CompiledEffect|null $effect        `null` quand la carte n'a rien à exécuter en résolvant —
     *                                           ce qui est le cas d'une unité sans capacité, dont la
     *                                           « résolution » est d'entrer sur le plateau (359.2.c)
     * @param list<InertTrigger>  $inertTriggers voir `#inerte`
     * @param CompiledEffect|null $baseCost      383.3.b — le **coût de base** d'une capacité
     *                                           déclenchée, `null` partout ailleurs (`#cout-de-base`)
     */
    public static function executable(
        ?CompiledEffect $effect,
        array $inertTriggers = [],
        ?CompiledEffect $baseCost = null,
    ): self {
        return new self(true, $effect, null, null, $inertTriggers, $baseCost);
    }

    /**
     * @param string $detail ce qui a bloqué, exactement : un `kind` de nœud, un `effectId`, un
     *                       `keywordId`, un nom de champ. C'est ce que le rapport de couverture
     *                       groupe pour dire quoi écrire ensuite
     */
    public static function refused(EffectCompilationRefusal $refusal, string $detail): self
    {
        return new self(false, null, $refusal, $detail);
    }
}
