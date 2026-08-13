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
 */
final readonly class EffectCompilation
{
    private function __construct(
        public bool $isExecutable,
        public ?CompiledEffect $effect,
        public ?EffectCompilationRefusal $refusal,
        public ?string $detail,
    ) {
    }

    /**
     * @param CompiledEffect|null $effect `null` quand la carte n'a rien à exécuter en résolvant —
     *                                    ce qui est le cas d'une unité sans capacité, dont la
     *                                    « résolution » est d'entrer sur le plateau (359.2.c)
     */
    public static function executable(?CompiledEffect $effect): self
    {
        return new self(true, $effect, null, null);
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
