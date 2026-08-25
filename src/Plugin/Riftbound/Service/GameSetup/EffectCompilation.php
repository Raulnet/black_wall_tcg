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
    ) {
    }

    /**
     * @param CompiledEffect|null $effect        `null` quand la carte n'a rien à exécuter en résolvant —
     *                                           ce qui est le cas d'une unité sans capacité, dont la
     *                                           « résolution » est d'entrer sur le plateau (359.2.c)
     * @param list<InertTrigger>  $inertTriggers voir `#inerte`
     */
    public static function executable(?CompiledEffect $effect, array $inertTriggers = []): self
    {
        return new self(true, $effect, null, null, $inertTriggers);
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
