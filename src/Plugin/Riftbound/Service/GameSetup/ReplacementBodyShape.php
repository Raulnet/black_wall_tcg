<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Replacement\ReplacementInstruction;
use App\Plugin\Riftbound\Game\Replacement\ReplacementObject;
use App\Plugin\Riftbound\Game\Replacement\ReplacementVerb;

/**
 * **370.1.b — ce qui arrive À LA PLACE de l'événement**, lu une seule fois pour les DEUX
 * Replacements que ce moteur connaît.
 *
 * ```
 * 370.1.b. When a Replacement Effect applies, it replaces the qualifying event with one or more
 *          Game Actions or events.
 * 359.3.d. … execute the game effect … from top to bottom of the rules text.
 * ```
 *
 * <a id="deux-appelants"></a>
 * ## Deux appelants, une grammaire
 *
 * | Qui | Règle | Ce qui le porte |
 * |---|---|---|
 * | {@see DeathReplacementShape} | 370 | une **passive** du Board, relue à chaque mort (363) |
 * | {@see DelayedAbilityShape} | 390.3 | une **RECETTE** que le plateau porte (schéma 1.38) |
 *
 * Les deux lisent la même phrase — « *recall it exhausted instead* », « *heal it, exhaust it, and
 * recall it instead* » — et ne diffèrent que par ce qui DÉCIDE de leur application. Deux lectures
 * auraient divergé au premier verbe ajouté à {@see ReplacementVerb} : `#jamais-deux-listes` posé
 * sur une grammaire.
 *
 * Le refus sort **nu** et l'appelant le préfixe ({@see UnreadableReplacementBody}), parce que les
 * deux familles ne portent pas le même nom dans la couverture.
 */
final class ReplacementBodyShape
{
    /**
     * **Les pas de ce qui arrive à la place**, dans l'ordre du texte (359.3.d).
     *
     * @param mixed       $replacement le nœud `replacement` d'un `would_instead`, ou l'`appliedEffect`
     *                                 d'un `delayed` qui remplace
     * @param list<mixed> $trailing    les pas d'une `sequence` qui SUIVENT le nœud, et qui font
     *                                 partie du corps ({@see DeathReplacementShape}
     *                                 `#le-corps-continue-la-phrase`)
     * @param string      $binding     359.3.e.14 — la liaison qui nomme l'objet dont l'événement
     *                                 est remplacé
     *
     * @return list<ReplacementInstruction>
     *
     * @throws UnreadableReplacementBody
     */
    public static function read(mixed $replacement, array $trailing, string $binding): array
    {
        if (!is_array($replacement)) {
            throw new UnreadableReplacementBody('replacement:none');
        }

        $nodes = ($replacement['kind'] ?? null) === 'sequence'
            ? (is_array($replacement['steps'] ?? null) ? $replacement['steps'] : [])
            : [$replacement];

        $body = [];

        foreach ([...$nodes, ...$trailing] as $node) {
            $body = [...$body, ...self::instruction($node, $binding)];
        }

        if ($body === []) {
            throw new UnreadableReplacementBody('replacement:empty');
        }

        return $body;
    }

    /**
     * **Un pas du corps** — son verbe, puis l'objet qu'il vise.
     *
     * Rend une LISTE parce qu'une `sequence` peut en nicher une autre : `Tactical Retreat` écrit
     * « *heal it, exhaust it, and recall it* » en une séquence de deux pas plus un, et aplatir ici
     * évite à l'appelant de connaître la forme de son propre nœud.
     *
     * @return list<ReplacementInstruction>
     *
     * @throws UnreadableReplacementBody
     */
    private static function instruction(mixed $node, string $binding): array
    {
        if (!is_array($node)) {
            throw new UnreadableReplacementBody('replacement:shape');
        }

        $kind = $node['kind'] ?? null;

        if ($kind === 'sequence') {
            $steps = is_array($node['steps'] ?? null) ? array_values($node['steps']) : [];
            $flattened = [];

            foreach ($steps as $step) {
                $flattened = [...$flattened, ...self::instruction($step, $binding)];
            }

            return $flattened;
        }

        // 371.2 — « *you may pay …* » : la question se poserait hors de toute résolution, au milieu
        // de la 323.5 ({@see DeathReplacementShape} `#loptionnel-est-refuse`). Nommée AVANT le
        // verbe, parce que le corps se lit très bien et que ce n'est pas lui qui manque.
        if ($kind === 'cost_gated' || ($node['optional'] ?? null) === true) {
            throw new UnreadableReplacementBody('optional');
        }

        if ($kind !== 'action') {
            throw new UnreadableReplacementBody('replacement:'.(is_string($kind) ? $kind : 'shape'));
        }

        $effectId = $node['effectId'] ?? null;
        $verb = is_string($effectId) ? ReplacementVerb::tryFrom($effectId) : null;

        if ($verb === null) {
            throw new UnreadableReplacementBody('effect:'.(is_string($effectId) ? $effectId : 'none'));
        }

        // Un montant sur un de ces cinq verbes n'a aucun occupant, et le lire à moitié soignerait
        // un nombre de dégâts au lieu de tous (418).
        if (($node['amount'] ?? null) !== null) {
            throw new UnreadableReplacementBody($verb->value.':amount');
        }

        return [new ReplacementInstruction(
            $verb,
            self::object($node, $binding, $verb),
            ($node['enterExhausted'] ?? null) === true,
        )];
    }

    /**
     * **Sur quoi ce pas agit** — la source, ou l'objet dont l'événement est remplacé
     * ({@see ReplacementObject}).
     *
     * @param array<string, mixed> $node
     *
     * @throws UnreadableReplacementBody
     */
    private static function object(array $node, string $binding, ReplacementVerb $verb): ReplacementObject
    {
        $target = $node['target'] ?? null;
        $reference = is_array($target) ? ($target['reference'] ?? null) : null;
        $role = is_array($reference) ? ($reference['role'] ?? null) : null;

        if ($role === 'self') {
            return ReplacementObject::Source;
        }

        if ($role === 'target_binding' && ($reference['targetBindingId'] ?? null) === $binding) {
            return ReplacementObject::DyingObject;
        }

        throw new UnreadableReplacementBody(
            $verb->value.':target:'.(is_string($role) ? $role : 'none'),
        );
    }
}
