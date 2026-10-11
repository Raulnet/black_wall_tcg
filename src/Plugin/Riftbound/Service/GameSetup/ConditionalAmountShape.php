<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\AdditionalCostWasPaid;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\PhaseIs;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectHasState;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetState;

/**
 * **La condition NOMMÉE d'un « *… instead* »**, lue avec le SUJET dont elle parle (359.3.e,
 * 359.3.f.1, 359.3.e.14).
 *
 * <a id="deux-sujets-un-lecteur"></a>
 * ## Ce qu'elle ajoute à {@see SourceConditionShape}, et c'est le SUJET
 *
 * `SourceConditionShape` `#deux-sujets` lit trois noms dont le sujet est **toujours** la source,
 * et ne rend donc qu'un prédicat. Les conditions d'un montant conditionnel, elles, écrivent la
 * même question sur deux sujets — `Tools of Empire` demande « *If **THIS** is [Empowered]* » (la
 * source, 359.3.f.1), `Guttural Roar` « *If **IT** is [Empowered]* » (la cible d'un pas antérieur,
 * 359.3.e.14) — et ce lecteur rend donc **le sujet avec le prédicat**, pour que
 * {@see \App\Plugin\Riftbound\Game\Effect\DerivedAmount} `#le-sujet-dune-condition` le porte.
 *
 * <a id="trois-noms"></a>
 * ## Quatre noms, chacun avec son occupant MESURÉ
 *
 * | `conditionId` | Règle | Sujet | Qui l'écrit |
 * |---|---|---|---|
 * | tout état de {@see TargetState} | 424.1.a, 415.1, 416.2, 704, 442.2, 466.2.c.3 | la source, ou une cible liée | `Guttural Roar`, `Sudden Storm` |
 * | `is_beginning_phase` | 304 / 315 | **aucun** — c'est le tour qu'on interroge | `LeBlanc, Fragmented` |
 * | `paid_additional_cost` | 356.4.f.1 | **aucun** — c'est la DÉCISION de l'étape 2 (schéma 1.53) | `Boom!`, `Ruthless Strike` |
 * | `showed_off` | 832.1.c.1 | **aucun** — la décision de `[Show Off]` (schéma 1.102) | `Rousing Display` |
 *
 * **Le dictionnaire des états est {@see TargetState} lui-même**, consulté et jamais recopié : ce
 * qu'une cible sait exiger est exactement ce qu'une condition sait demander, et deux listes
 * auraient divergé au premier état de plus. Tout autre nom est refusé **par lui** (`named:{id}`),
 * ce qui le garde compté par `riftbound:effects:coverage` — la discipline de `#existence-par-forme`.
 *
 * <a id="le-nom-dabord"></a>
 * **Le NOM d'abord, la portée ensuite**, comme chez {@see SourceConditionShape} : une condition
 * que ce dictionnaire connaît mais dont la portée ne l'est pas se compte sous `…:subject`, parce
 * que le travail qui la débloquerait est de savoir nommer cet objet-là et non d'écrire l'état.
 */
final class ConditionalAmountShape
{
    /**
     * Ce lecteur connaît-il cette forme ? — sinon, l'appelant garde son refus habituel.
     *
     * @param array<string, mixed>|null $condition
     */
    public static function reads(?array $condition): bool
    {
        return is_array($condition) && ($condition['kind'] ?? null) === 'named';
    }

    /**
     * Le prédicat, le rang lié et le drapeau de source — ou un {@see UnreadableExistence} qui
     * nomme la forme.
     *
     * ⚠️ **Elle réemploie l'exception de l'existence** pour la raison qu'{@see UnreadableExistence}
     * `#pourquoi-pas-effectnotcompilable` donne : ce que les lecteurs partagent n'est pas la
     * grammaire mais le **contrat de refus** — un détail nu que chaque appelant préfixe.
     *
     * @param array<string, mixed> $condition
     * @param array<string, int>   $bindings `bindingId` du CardAst → rang du pas qui l'a posé
     *
     * @return array{BoardPredicate, int|null, bool} le prédicat, le rang lié (359.3.e.14), et
     *                                               « il parle de la source » (359.3.f.1)
     *
     * @throws UnreadableExistence
     */
    public static function read(array $condition, array $bindings): array
    {
        $named = $condition['conditionId'] ?? null;

        if ($named === 'is_beginning_phase') {
            // 304 — « *your* Beginning Phase » : la portée est le CONTRÔLEUR, et c'est elle qui
            // fait la moitié de la question ({@see PhaseIs} `#deux-questions-un-predicat`).
            if (self::role($condition) !== 'controller') {
                throw new UnreadableExistence('named:is_beginning_phase:subject');
            }

            return [new PhaseIs(Phase::Beginning), null, false];
        }

        // 356.4.f.1 — « *Deal 3. If you paid the additional cost, deal 5 instead* ». Elle ne parle
        // d'AUCUN objet : ce qu'elle lit est la décision de l'étape 2, portée par le fait
        // `card_played` (schéma 1.53, {@see AdditionalCostWasPaid} `#pourquoi-un-fait`). Son `of`
        // ne nomme donc ni la source ni une liaison, et le rang rendu est `null` comme pour la
        // phase — ce sont les deux conditions de ce lecteur qui n'ont aucun sujet.
        if ($named === 'paid_additional_cost') {
            return [new AdditionalCostWasPaid(), null, false];
        }

        // 832.1.c.1 (task-224) — « *If you showed off, play four … instead* » : la décision de l'étape 2 aussi,
        // sans sujet ({@see ShowedOffShape}).
        if (ShowedOffShape::reads($condition)) {
            return [ShowedOffShape::read($condition), null, false];
        }

        // {@see TargetState} EST le dictionnaire des états binaires que ce moteur sait lire, et il
        // est consulté plutôt que recopié : une seconde liste de noms aurait divergé de la
        // première le jour d'un état de plus (`#jamais-deux-listes` posé sur une table de noms).
        $state = is_string($named) ? TargetState::tryFrom($named) : null;

        if ($state === null) {
            throw new UnreadableExistence('named:' . (is_string($named) ? $named : 'none'));
        }

        $predicate = new SubjectHasState($state);
        $role = self::role($condition);

        // 359.3.f.1 — « *this* » : la source de la capacité, que l'exécuteur tient déjà.
        if ($role === 'self') {
            return [$predicate, null, true];
        }

        // 359.3.e.14 — « *it* » : la cible qu'un pas ANTÉRIEUR a figée (355.15), citée par son
        // `bindingId`. Une liaison que l'aplatissement n'a pas vue passer ne se résout pas — le
        // lecteur ne regarde jamais en avant (`RiftboundEffectCompiler` `#liaisons`).
        if ($role === 'target_binding') {
            $binding = $condition['of']['reference']['targetBindingId'] ?? null;
            $rank = is_string($binding) ? ($bindings[$binding] ?? null) : null;

            if ($rank === null) {
                throw new UnreadableExistence('named:' . $named . ':binding');
            }

            return [$predicate, $rank, false];
        }

        throw new UnreadableExistence('named:' . $named . ':subject');
    }

    /**
     * La portée que l'artefact écrit sous `of.reference.role`, ou `null`.
     *
     * @param array<string, mixed> $condition
     */
    private static function role(array $condition): ?string
    {
        $role = $condition['of']['reference']['role'] ?? null;

        return is_string($role) ? $role : null;
    }
}
