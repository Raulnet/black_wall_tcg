<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Replacement\ReplacementCost;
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
 * | {@see DelayedAbilityShape} | 391.3 | une **RECETTE** que le plateau porte (schéma 1.38) |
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
     * <a id="loptionnel"></a>
     * **371.2 — le corps d'un Replacement OPTIONNEL, et son coût** (task-160) : « *you may pay [A] and
     * exhaust me to spend its buff and recall it exhausted instead* » (`The Boss`), « *you may pay
     * [Fury] to recall it exhausted instead* » (`Unlicensed Armory`). La grammaire écrit un
     * `cost_gated` à `optional: true` ; son `then` est le corps, lu par {@see self::read()}, et son
     * `cost` ce qu'appliquer fera payer. Tout autre nœud passe par `read()` et rend un coût `null`.
     *
     * @param list<mixed> $trailing
     *
     * @return array{0: list<ReplacementInstruction>, 1: ReplacementCost|null}
     *
     * @throws UnreadableReplacementBody
     */
    public static function readOptional(mixed $replacement, array $trailing, string $binding): array
    {
        if (!is_array($replacement) || ($replacement['kind'] ?? null) !== 'cost_gated'
            || ($replacement['optional'] ?? null) !== true
        ) {
            return [self::read($replacement, $trailing, $binding), null];
        }

        // 190.6.c / 374 (task-187) — « *ITS CONTROLLER may pay* » (`Altar of Blood`) : le payeur est le
        // contrôleur de l'objet qui allait mourir, et c'est lui qui décide (`#le-payeur-est-son-controleur`).
        // Tout autre payeur garde son refus nommé.
        $payer = $replacement['payer'] ?? null;

        if ($payer !== null && !self::paidByTheObjectsController($replacement, $binding)) {
            $role = is_array($payer) && is_string($payer['role'] ?? null) ? $payer['role'] : 'shape';

            throw new UnreadableReplacementBody('optional:payer:'.$role);
        }

        return [
            self::read($replacement['then'] ?? null, $trailing, $binding),
            self::costOf($replacement['cost'] ?? null),
        ];
    }

    /**
     * <a id="le-payeur-est-son-controleur"></a>
     * **190.6.c / 374 — « *If a unit here would die …, ITS CONTROLLER may pay … instead* »** (`Altar of
     * Blood`, task-187) : la capacité nomme le joueur qui choisit — le contrôleur de l'objet LIÉ — et
     * c'est lui qui la contrôle (190.6.c) ; la question de la 371.2.a lui est posée et il paie de son pool
     * ({@see \App\Plugin\Riftbound\Game\Replacement\DeathReplacement} `#son-controleur-choisit`).
     *
     * @param array<string, mixed> $replacement un `cost_gated` optionnel
     */
    public static function paidByTheObjectsController(array $replacement, string $binding): bool
    {
        $payer = $replacement['payer'] ?? null;

        return is_array($payer) && ($payer['role'] ?? null) === 'controller_of_binding'
            && ($payer['targetBindingId'] ?? null) === $binding;
    }

    /**
     * **445.1 / 415 / 204.3 — le coût d'un Replacement optionnel** : des ressources, au plus l'épuisement de la
     * source, et au plus le Kill d'une unité amie (task-229). Une autre composante n'a aucun occupant et refuse par
     * son nom.
     *
     * @throws UnreadableReplacementBody
     */
    private static function costOf(mixed $cost): ReplacementCost
    {
        $parts = is_array($cost) && array_is_list($cost) ? $cost : [$cost];
        [$energy, $power, $anyPower, $domains, $exhausts, $kills] = [0, 0, 0, [], false, false];

        foreach ($parts as $part) {
            $kind = is_array($part) ? ($part['kind'] ?? null) : null;
            $amount = is_array($part) && is_int($part['amount'] ?? null) ? $part['amount'] : null;
            $domain = is_array($part) && is_string($part['domain'] ?? null) ? $part['domain'] : null;
            $resource = is_array($part) ? ($part['resource'] ?? null) : null;

            if ($kind === 'exhaust' && ($part['target']['determiner'] ?? null) === 'self'
                && ($part['target']['filter'] ?? []) === []
            ) {
                $exhausts = true;
            } elseif ($kind === 'kill' && !$kills && self::isAFriendlyUnit($part['target'] ?? null)) {
                // 204.3 dans 371.2 (task-229) — « *you may KILL A FRIENDLY UNIT to …* » (`Mordekaiser, Twice Slain`).
                $kills = true;
            } elseif ($kind === 'resource' && $amount !== null && $resource === 'energy' && $domain === null) {
                $energy += $amount;
            } elseif ($kind === 'resource' && $amount !== null && $resource === 'power' && $domain === null) {
                $anyPower += $amount;
            } elseif ($kind === 'resource' && $amount !== null && $resource === 'power' && $domain !== null) {
                $power += $amount;
                $domains = array_values(array_unique([...$domains, $domain]));
            } else {
                throw new UnreadableReplacementBody('optional:cost:'.(is_string($kind) ? $kind : 'shape'));
            }
        }

        return new ReplacementCost(new CardCost($energy, $power, $domains, $anyPower), $exhausts, $kills);
    }

    /**
     * 740.1.a / 141.1 — « *a friendly unit* », et rien d'autre : un état, un tag, une Location ou un second type sur
     * l'unité à tuer n'ont aucun occupant et refusent par le nom du coût.
     */
    private static function isAFriendlyUnit(mixed $target): bool
    {
        if (!is_array($target) || ($target['determiner'] ?? null) !== 'a' || ($target['quantity'] ?? null) !== null
            || ($target['zone'] ?? null) !== null || ($target['reference'] ?? null) !== null
        ) {
            return false;
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $rest = array_diff_key($filter, ['cardTypeIds' => true, 'controller' => true]);

        return ($filter['cardTypeIds'] ?? null) === ['unit'] && ($filter['controller'] ?? null) === 'friendly'
            && array_filter($rest, static fn (mixed $value): bool => $value !== null && $value !== []) === [];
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

        // 371.2 — « *you may pay …* » ne se lit qu'en TÊTE du corps, par `readOptional()`
        // (`#loptionnel`) : un coût NICHÉ plus loin n'a aucun occupant et garde son refus.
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

        // Un montant sur un de ces six verbes n'a aucun occupant, et le lire à moitié soignerait
        // un nombre de dégâts au lieu de tous (419).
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
