<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **359.3.d / 419.3.c — un SORT qui s'ordonne de se jouer lui-même pendant qu'il résout** (task-203, lecture
 * A — [ADR 0129](../../../../../docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md)).
 *
 * ```
 * 359.3.d.   … execute the game effect of the spell, from top to bottom … and then place the card in the Trash
 * 359.3.f.2. Information referenced in an instruction in this way will be checked on execution of the instruction.
 * 419.1.a.   By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 419.3.c.   If there are no eligible cards to Play when instructed to Play in this manner, then nothing happens
 * ```
 *
 * <a id="la-zone-exigee"></a>
 * ## Une instruction dont la zone exigée n'est jamais celle où est la carte
 *
 * Sur un `spell_effect`, « *this* » est le sort, et pendant que son texte s'exécute il est l'item qui résout,
 * sur la Chain (359.3.d, 351.2, 108.2.b). Une instruction `play` sur `self` exige une zone d'où l'on joue — le
 * Trash quand la carte la nomme (« *play this from your trash* », `Death from Below`), la main ou la Champion
 * Zone par défaut (419.1.a, « *play this spell again* », `Dancing Grenade`) —, et la carte n'est dans aucune.
 * Vérifiée à son exécution (359.3.f.2), l'instruction ne trouve rien : elle est **inerte**, écrite en un nœud
 * `inert_instruction` que le compilateur rend en {@see \App\Plugin\Riftbound\Game\Effect\InertInstruction}.
 *
 * Ce qu'elle emporte avec elle, et rien d'autre :
 *
 * - le « *you may* » qui l'enveloppe (`optional`) — rien n'est éligible, donc il n'y a rien à offrir ;
 * - la porte de coût dont elle est la PREMIÈRE instruction (`cost_gated`, « *may play this spell again FOR
 *   [A]. IF THEY DO, …* ») — le prix est celui du jeu, et ce qui suit le « *if they do* » dépend de lui :
 *   le compte « *each time this spell has dealt damage this turn* » (417.4, 713) ne vaudrait jamais que un,
 *   et il n'est pas écrit.
 *
 * **Réservée à la racine d'un sort**, la stance de `OtherThanTheDesignatedShape::rewriteOnASpell()` : sur une
 * capacité, la source est un objet du Board ou d'une zone, et « *play this* » y a une zone où chercher.
 * **Aucun schéma** : la réécriture est recompilée, jamais stockée.
 */
final class ReplayOnTheChainShape
{
    public const KIND = 'inert_instruction';

    /**
     * L'effet d'un `spell_effect`, ses `play` sur `self` réécrits en nœuds inertes.
     */
    public static function rewriteOnASpell(mixed $node): mixed
    {
        if (!is_array($node)) {
            return $node;
        }

        $inert = self::inertOf($node);

        if ($inert !== null) {
            return ['kind' => self::KIND, 'instruction' => $inert];
        }

        foreach ($node as $key => $child) {
            if (is_array($child)) {
                $node[$key] = self::rewriteOnASpell($child);
            }
        }

        return $node;
    }

    /**
     * Le nom de l'instruction inerte que ce nœud EST, ou `null`.
     *
     * @param array<mixed> $node
     */
    private static function inertOf(array $node): ?string
    {
        $kind = $node['kind'] ?? null;

        if ($kind === 'optional' && is_array($node['effect'] ?? null)) {
            return self::selfPlay($node['effect']);
        }

        // 383.3.a.3 / 419.3.c — « *may play this spell again FOR [A]. IF THEY DO, …* » : le prix est celui du
        // jeu, et ce qui suit le « *if they do* » dépend de lui — la porte entière est inerte (`#la-zone-exigee`).
        if ($kind === 'cost_gated' && is_array($node['then'] ?? null)) {
            $then = $node['then'];
            $first = ($then['kind'] ?? null) === 'sequence' && is_array($then['steps'][0] ?? null)
                ? $then['steps'][0]
                : $then;

            return self::selfPlay($first);
        }

        return self::selfPlay($node);
    }

    /**
     * `play:self:from:{zone}` ou `play:self:by:{rôle}` — un `play` dont la carte est la source, ou `null`.
     *
     * @param array<mixed> $node
     */
    private static function selfPlay(array $node): ?string
    {
        if (($node['kind'] ?? null) !== 'action' || ($node['effectId'] ?? null) !== 'play'
            || ($node['target']['reference']['role'] ?? null) !== 'self'
        ) {
            return null;
        }

        // 411.1 — « *ITS CONTROLLER may play this spell again* » (`Dancing Grenade`) : un autre siège peut
        // être nommé, la carte reste sur la Chain et aucune zone d'où l'on joue ne la porte (419.1.a).
        $by = $node['source']['role'] ?? null;

        if (is_string($by)) {
            return 'play:self:by:' . $by;
        }

        $zone = $node['fromZone']['zoneId'] ?? null;

        return 'play:self:from:' . (is_string($zone) ? $zone : 'hand');
    }
}
