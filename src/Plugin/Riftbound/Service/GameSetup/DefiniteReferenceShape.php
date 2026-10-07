<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * <a id="le-designe-par-son-role"></a>
 * **359.3.e.14 / 355.15 — « *the friendly unit* » renvoie à l'objet qu'un `choose` antérieur a désigné**
 * (`Rampage`, task-197).
 *
 * ```
 * 359.3.e.14. Some instructions may reference Game Objects affected by, or Game Actions performed in, other
 *             instructions in a card. The referenced and referencing instructions are called "linked
 *             instructions."
 * ```
 *
 * « *Choose a friendly unit and an enemy unit. If you paid the additional cost, give THE FRIENDLY UNIT +2 [M]
 * this turn.* » : la grammaire écrit la seconde mention avec `determiner: the` et le filtre de la première, sans
 * référence — le pronom défini qu'elle ne résout pas. Le texte le résout pourtant sans ambiguïté : l'article
 * défini nomme l'objet DÉJÀ choisi par la clause dont le filtre est le même (355.15 : le choix est figé). Ce
 * lecteur réécrit donc le nœud en une référence à la liaison de ce `choose` (`determiner: self`,
 * `reference: target_binding`), la forme que la grammaire écrit déjà pour « *it* ».
 *
 * **Une seule forme est lue** : un `the` sans référence ni zone, dont le filtre est égal — champ pour champ — à
 * celui d'EXACTEMENT UN `choose` lié qui le précède dans la même séquence. Zéro ou deux candidats laissent le
 * nœud tel quel, et son refus nommé (`{effet}:determiner:the`) reste : deviner entre deux choix serait jouer
 * l'autre objet.
 */
final class DefiniteReferenceShape
{
    private const THE = 'the';

    /**
     * La séquence avec ses `the` résolus, ou le nœud inchangé.
     */
    public static function resolve(mixed $node): mixed
    {
        if (!is_array($node)) {
            return $node;
        }

        $chosen = [];

        return self::walk($node, $chosen);
    }

    /**
     * @param array<string, mixed>              $node
     * @param list<array{string, array<mixed>}> $chosen les `choose` liés déjà lus, dans l'ordre du texte
     *
     * @return array<string, mixed>
     */
    private static function walk(array $node, array &$chosen): array
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : null;

        if ($target !== null && ($node['kind'] ?? null) !== 'choose') {
            $node['target'] = self::resolved($target, $chosen);
        }

        foreach ($node as $key => $child) {
            if ($key === 'target' || !is_array($child)) {
                continue;
            }

            if (!array_is_list($child)) {
                $node[$key] = self::walk($child, $chosen);

                continue;
            }

            foreach ($child as $i => $each) {
                $child[$i] = is_array($each) ? self::walk($each, $chosen) : $each;
            }

            $node[$key] = $child;
        }

        if (($node['kind'] ?? null) === 'choose' && $target !== null && is_string($target['bindingId'] ?? null)) {
            $chosen[] = [$target['bindingId'], is_array($target['filter'] ?? null) ? $target['filter'] : []];
        }

        return $node;
    }

    /**
     * @param array<string, mixed>              $target
     * @param list<array{string, array<mixed>}> $chosen
     *
     * @return array<string, mixed>
     */
    private static function resolved(array $target, array $chosen): array
    {
        if (($target['determiner'] ?? null) !== self::THE || ($target['reference'] ?? null) !== null
            || ($target['zone'] ?? null) !== null || ($target['quantity'] ?? null) !== null
        ) {
            return $target;
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $matches = array_values(array_filter($chosen, static fn (array $each): bool => $each[1] == $filter));

        if (count($matches) !== 1) {
            return $target;
        }

        return [
            'bindingId' => null,
            'determiner' => 'self',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => $matches[0][0]],
        ];
    }
}
