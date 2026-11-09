<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La descente partagée des lecteurs de la classification** — l'artefact CardAst entier, depuis sa RACINE, par nœud
 * et jamais par section (`InteractionIndexBuilder#effect-text`), d'où `abilities` et `effectTextAbilities` vus sans
 * être nommés. Extraite de `ResourceSourceReader` (E2 2.1) quand `ReplaceablePowerReader` (E2 2.2) en a eu besoin :
 * les deux lecteurs cherchent un nœud cible et lisent le chemin qui y mène, chacun sa cible.
 *
 * <a id="cadre"></a>
 * ## Un objet est un nœud, une liste n'est qu'un contenant
 *
 * Chaque nœud traversé laisse un cadre `{pointer, node, key}` — le nœud, son pointeur JSON et la clef par laquelle
 * la descente en est sortie. Un nœud cible est rendu avec ses cadres, et la descente **ne continue pas sous lui** :
 * ce qu'il porte est à lui. Pur et sans état.
 *
 * @phpstan-type Frame array{pointer: string, node: array<string, mixed>, key: string}
 * @phpstan-type Hit array{pointer: string, node: array<string, mixed>, frames: list<Frame>}
 */
final class ArtifactNodeWalk
{
    /**
     * Les nœuds que `$isTarget` désigne, dans l'ordre du document, chacun avec le chemin qui y mène.
     *
     * @param array<mixed>                 $artifact
     * @param callable(array<mixed>): bool $isTarget
     *
     * @return list<Hit>
     */
    public static function targets(array $artifact, callable $isTarget): array
    {
        $hits = [];
        self::visit($artifact, '', [], $isTarget, $hits);

        return $hits;
    }

    /**
     * @param array<mixed>                 $value
     * @param list<Frame>                  $frames
     * @param callable(array<mixed>): bool $isTarget
     * @param list<Hit>                    $hits
     */
    private static function visit(array $value, string $pointer, array $frames, callable $isTarget, array &$hits): void
    {
        $isNode = [] !== $value && !array_is_list($value);
        if ($isNode && $isTarget($value)) {
            /** @var array<string, mixed> $value */
            $hits[] = ['pointer' => $pointer, 'node' => $value, 'frames' => $frames];

            return;
        }

        foreach ($value as $key => $child) {
            if (!\is_array($child)) {
                continue;
            }
            $key = (string) $key;
            /** @var array<string, mixed> $value */
            $childFrames = $isNode ? [...$frames, ['pointer' => $pointer, 'node' => $value, 'key' => $key]] : $frames;
            $escaped = str_replace(['~', '/'], ['~0', '~1'], $key);
            self::visit($child, $pointer . '/' . $escaped, $childFrames, $isTarget, $hits);
        }
    }
}
