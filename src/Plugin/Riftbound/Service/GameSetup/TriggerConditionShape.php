<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\Condition\AdditionalCostWasPaid;
use App\Plugin\Riftbound\Game\Effect\Condition\AllOf;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\Not;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **383.2.a — le « *if* » qu'une capacité DÉCLENCHÉE porte**, lu vers les prédicats de la task-84.
 *
 * ```
 * 383.2.    Triggered Abilities have a Condition and an Effect.
 * 383.2.a.  The Condition is the clause with When, At, or the Nth Time.
 * 383.2.c.1 An ability is only able to trigger while it is active.
 * ```
 *
 * <a id="pourquoi-un-quatrieme-aiguillage"></a>
 * ## Pourquoi un QUATRIÈME aiguillage, et pas celui de {@see PassiveAbility}
 *
 * Les lecteurs de FORME sont partagés — {@see ExistenceConditionShape} `#trois-appelants` en a
 * quatre depuis cette task, {@see SourceConditionShape} aussi —, et c'est là que
 * `#jamais-deux-listes` porte : une existence, un nom de source, une comparaison se lisent au même
 * endroit pour tout le monde. **Ce qui diffère d'un appelant à l'autre est la LISTE des formes
 * qu'il a le droit de lire**, et elle est bornée par une règle et non par un goût :
 *
 * | Appelant | Lit une comparaison ? | Pourquoi |
 * |---|---|---|
 * | une **passive** ({@see PassiveAbility}) | **une SEULE forme** | 478 — sa condition est relue *pendant* le calcul d'une Might, donc {@see \App\Plugin\Riftbound\Game\Effect\Condition\TotalMightIs} relancerait le point fixe sur lui-même. Depuis la task-131 elle passe par la porte étroite de {@see ComparisonConditionShape::readsResourceSpent()} : une ressource DÉPENSÉE ne lit aucune Might ({@see ComparisonConditionShape} `#la-porte-etroite`) |
 * | un `conditional` d'EFFET | oui | il est lu à la résolution (359.3.d), hors de toute couche |
 * | une **déclenchée** (celui-ci) | **oui** | elle est lue à la DÉTECTION, après le Cleanup et hors de toute couche — la 478 n'a rien à protéger ici |
 *
 * <a id="la-negation"></a>
 * ## « *unless* » est « *while NOT* », et la négation se lit ICI
 *
 * ADR 0052 : la grammaire écrit `logical: not` et ce qu'il enveloppe est une condition comme une
 * autre, donc la récursion vit dans l'aiguilleur plutôt que dans chacun des lecteurs partagés. Un
 * `and` ou un `or` de plateau n'a **aucun occupant** sur cette famille et garde son refus nommé —
 * une PASSIVE en a, elle, depuis la task-131 ({@see PassiveAbility}
 * `#une-composition-nest-pas-un-predicat`).
 *
 * <a id="ce-qui-reste-refuse"></a>
 * ## Ce qui reste refusé porte son nom, jamais le mot `condition` seul
 *
 * Le motif opaque `unsupported_trigger: condition` — 6 cartes sous un mot — disparaît au profit de
 * lignes qui disent chacune leur travail : `condition:existence:{forme}`,
 * `condition:named:{id}`, `condition:count:{côté}:{champ}`. C'est le mouvement de la task-29
 * (`activated`), de la task-43 (`static`) et de la task-59 (`cost_modifier`).
 */
final class TriggerConditionShape
{
    /**
     * Le prédicat de cette condition, `null` quand la capacité n'en porte aucune, ou un
     * {@see UnreadableExistence} dont le détail NOMME la forme.
     *
     * Le détail est rendu **nu** et l'appelant le préfixe (`condition:`), le contrat de refus que
     * les quatre lecteurs partagent ({@see UnreadableExistence} `#pourquoi-pas-effectnotcompilable`).
     *
     * @throws UnreadableExistence
     */
    public static function read(
        mixed $condition,
        PrintedCharacteristics $printed,
        ?UnitMight $might,
        bool $readsTheEventsLocation = false,
    ): ?BoardPredicate {
        if ($condition === null) {
            return null;
        }

        /** @var array<string, mixed>|null $node */
        $node = is_array($condition) ? $condition : null;

        if ($node === null) {
            throw new UnreadableExistence('shape');
        }

        if (($node['kind'] ?? null) === 'logical') {
            return self::negated($node, $printed, $might);
        }

        if (($node['kind'] ?? null) === 'named' && ($node['conditionId'] ?? null) === TriggerEventConditionShape::PAID_ADDITIONAL_COST) {
            // 383.2.a.1 / 356.4.f.1 — lue sur le FAIT à la détection ({@see TriggerEventConditionShape}
            // `#le-cout-paye`).
            return new AdditionalCostWasPaid();
        }

        // 383.2.a.1 / 832.1.c.1 (task-224) — « *When you play me, if you showed off a card* » : lue sur le FAIT à la
        // détection, comme le coût payé ({@see TriggerEventConditionShape} `#lobjet-montre`).
        if (ShowedOffShape::reads($node)) {
            return ShowedOffShape::read($node);
        }

        // 190.6.a / 190.6.d (task-171) — « *While you control this battlefield, when you play a
        // spell…* » (`Forgotten Library`) : {@see ControlledBattlefieldShape}
        // `#while-you-control-this-battlefield`, relue à la détection comme toute condition ici.
        if (ControlledBattlefieldShape::reads($node)) {
            return ControlledBattlefieldShape::read();
        }

        if (ExistenceConditionShape::reads($node)) {
            // 383.2.a — une déclenchée est le SEUL appelant qui puisse lire « *that battlefield* » :
            // elle est évaluée à la détection, l'instant où le fait est sous la main
            // ({@see TriggerEventConditionShape} `#pourquoi-un-relevement`).
            return ExistenceConditionShape::read($node, $printed, $readsTheEventsLocation);
        }

        if (SourceConditionShape::reads($node)) {
            return SourceConditionShape::read($node);
        }

        if (ComparisonConditionShape::reads($node)) {
            return ComparisonConditionShape::read($node, $printed, $might);
        }

        throw new UnreadableExistence(self::name($node));
    }

    /**
     * **ADR 0052 — « *unless X* » est « *while NOT X* »** (`#la-negation`) ; et un « et » depuis la
     * task-186 (`#un-et`).
     *
     * Un seul membre, et c'est ce que la grammaire écrit : un `not` à plusieurs membres devrait
     * dire si c'est « ni l'un ni l'autre » ou « pas les deux », ce qu'aucune carte ne tranche.
     *
     * @param array<string, mixed> $node
     *
     * @throws UnreadableExistence
     */
    private static function negated(array $node, PrintedCharacteristics $printed, ?UnitMight $might): BoardPredicate
    {
        $op = $node['op'] ?? null;

        // <a id="un-et"></a>
        // 383.2.a / 133.8.a (task-186) — « *When I attack while your units have all 4 tags* »
        // (`Daisy!`) : la grammaire écrit la couverture complète comme quatre existences liées par
        // un `and`. Chaque membre se lit par CET aiguilleur, et tous doivent tenir à la détection
        // (`AllOf`). Un `or` garde son refus nommé : zéro occupant.
        if ($op === 'and') {
            $members = is_array($node['conditions'] ?? null) ? array_values($node['conditions']) : [];
            $read = [];

            foreach ($members as $member) {
                $read[] = (is_array($member) ? self::read($member, $printed, $might) : null)
                    ?? throw new UnreadableExistence('logical:and:member');
            }

            return $read === [] ? throw new UnreadableExistence('logical:and:empty') : new AllOf($read);
        }

        if ($op !== 'not') {
            throw new UnreadableExistence('logical:'.(is_string($op) ? $op : 'none'));
        }

        $members = is_array($node['conditions'] ?? null) ? array_values($node['conditions']) : [];

        if (count($members) !== 1 || !is_array($members[0])) {
            throw new UnreadableExistence('logical:not:members');
        }

        return new Not(
            self::read($members[0], $printed, $might)
                ?? throw new UnreadableExistence('logical:not:none'),
        );
    }

    /**
     * Comment un refus NOMME une forme que cet aiguilleur ne lit pas — le nom du `kind`, et
     * l'identifiant quand il y en a un, parce que c'est lui qui dit le travail.
     *
     * @param array<string, mixed> $node
     */
    private static function name(array $node): string
    {
        $kind = $node['kind'] ?? null;

        if ($kind === 'named') {
            $id = $node['conditionId'] ?? null;

            return 'named:'.(is_string($id) ? $id : 'none');
        }

        if ($kind === 'existence') {
            // Une existence dont le déterminant est `self` et que {@see ControlledBattlefieldShape}
            // ne lit pas (niée, ou filtrée) : le déterminant est dans le refus parce que c'est lui
            // qui dit ce qui manque.
            $determiner = ($node['target'] ?? [])['determiner'] ?? null;

            return 'existence:determiner:'.(is_string($determiner) ? $determiner : 'none');
        }

        return is_string($kind) ? $kind : 'shape';
    }
}
