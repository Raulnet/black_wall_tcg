<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\ModeQuestion;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;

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
 *
 * <a id="cout-optionnel"></a>
 * ## `optionalBaseCost` — le même moment, et une DÉCISION en plus (383.3.a)
 *
 * ```
 * 383.3.a.   If a Triggered Ability says "you may" … as the first part of its Effect, the
 *            controller of the Ability chooses whether or not to perform the Triggered Ability
 *            during finalization.
 * 383.3.a.2. [décliné] the Triggered Ability is removed from the chain and is considered to have
 *            not triggered.
 * ```
 *
 * **Un second champ et non une variante du premier**, et les deux ne peuvent jamais être posés
 * ensemble : un nœud `cost_gated` est optionnel **ou** obligatoire, jamais les deux, donc le
 * compilateur en rend au plus un ({@see RiftboundEffectCompiler::triggeredBaseCost()}).
 *
 * Ce qui les sépare n'est pas le montant mais **ce qu'un refus produit** : un coût obligatoire
 * impayable retire la capacité sans que personne ait choisi (383.3.b.1), un coût optionnel est
 * **décliné** par son contrôleur (383.3.a.2). Les réunir sous un seul champ ferait payer d'office
 * ce que la carte laisse refuser — et un booléen posé à côté aurait donné deux vérités à tenir
 * d'accord là où le `null` de l'autre champ suffit.
 *
 * **C'est un `ActivationCosts` et pas une liste de pas**, à la différence du coût obligatoire : ce
 * qu'il faut payer est ce que la 356.7 énumère — l'Energy et le Power que le Rune Pool retire
 * (357.1), plus les coûts NON STANDARD que la source paie avec elle-même et l'XP du contrôleur
 * (357.2). Le porter en pas aurait demandé un `effectId` qu'aucun dictionnaire ne déclare pour
 * « dépenser des ressources ».
 *
 * <a id="pourquoi-activationcosts"></a>
 * ## Pourquoi le TYPE d'une capacité activée, sur une capacité DÉCLENCHÉE (task-81, T1)
 *
 * Le champ portait un `CardCost` jusqu'à la task-81 : la 383.3.a n'acceptait qu'un coût en
 * ressources, tout le reste étant refusé par son nom ({@see RiftboundEffectCompiler} `#you-may`).
 * Ce qui a changé n'est pas la règle mais ce que le moteur sait **payer** — la task-29 a écrit
 * `exhaust`, `kill` et `spend_buff` (357.2), la task-64 l'XP (730.2) —, et la 356.7 ne connaît
 * qu'une addition à trois colonnes, la même pour une carte, une activée et une déclenchée.
 *
 * En écrire une seconde pour ce moment-là aurait donné deux façons de dire « ce que ça coûte »,
 * là où `paidWith` (`.agent/routing.md`) sert **déjà** ces quatre identifiants au navigateur. Le
 * nom de la classe parle d'activation parce que c'est là qu'elle est née, pas parce que la
 * 383.3.a serait une activation : {@see ActivationCosts} `#in-any-order` ne cite que la 356.7 et
 * la 357.2, qui ne nomment ni l'une ni l'autre.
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
        public ?ActivationCosts $optionalBaseCost = null,
        /**
         * 355.3 — les modes que le contrôleur doit trancher à l'étape 2, `null` partout ailleurs.
         *
         * Quand il est non-`null`, `$effect` vaut **`null`** : la carte est exécutable et *ce
         * qu'elle exécute* n'est pas encore décidé ({@see ModeQuestion} `#pourquoi-pas-un-pas`).
         * Aucune cible n'est donc demandée et aucune résolution n'est offerte tant que le rang
         * n'est pas figé dans `ChainItem::$choices`.
         */
        public ?ModeQuestion $mode = null,
    ) {
    }

    /**
     * @param CompiledEffect|null $effect        `null` quand la carte n'a rien à exécuter en résolvant —
     *                                           ce qui est le cas d'une unité sans capacité, dont la
     *                                           « résolution » est d'entrer sur le plateau (359.2.c)
     * @param list<InertTrigger>  $inertTriggers voir `#inerte`
     * @param CompiledEffect|null $baseCost      383.3.b — le **coût de base** d'une capacité
     *                                           déclenchée, `null` partout ailleurs (`#cout-de-base`)
     * @param ActivationCosts|null $optionalBaseCost 383.3.a — le coût qu'un « *you may* » de tête
     *                                               laisse DÉCLINER, `null` partout ailleurs
     *                                               (`#cout-optionnel`)
     * @param ModeQuestion|null $mode 355.3 — les modes à trancher à l'étape 2, `null` partout ailleurs
     */
    public static function executable(
        ?CompiledEffect $effect,
        array $inertTriggers = [],
        ?CompiledEffect $baseCost = null,
        ?ActivationCosts $optionalBaseCost = null,
        ?ModeQuestion $mode = null,
    ): self {
        return new self(true, $effect, null, null, $inertTriggers, $baseCost, $optionalBaseCost, $mode);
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
