<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * **355.3 — répondre « je prends ce mode-là »**, et l'identifiant qui le porte.
 *
 * <a id="mode-et-pas-choice"></a>
 * ## `mode:{stepIndex}:{rank}`, et pourquoi PAS `choice:`
 *
 * L'attente est bien la même — `AwaitingKind::Choice`, qui retrouve ici sa règle d'ORIGINE, la
 * 355.3 (`AwaitingKind` `#pas-355-3`) —, mais l'identifiant ne peut pas l'être : `choice:` porte
 * déjà `choice:{stepIndex}:{instanceId}` (423.1.a), c'est-à-dire une **instance**. Un rang de mode
 * n'en est pas une, et deux grammaires sous un même préfixe finiraient par se lire l'une pour
 * l'autre — un `instanceId` numérique n'existe pas aujourd'hui, mais un identifiant se lit sans
 * connaître le corpus.
 *
 * D'où un préfixe à lui, sur le modèle d'`order:{rangs}` (383.3.d), dont le préfixe ne porte pas
 * non plus le nom du `kind` d'attente. Ce que le préfixe nomme est la **question**, jamais le genre.
 *
 * <a id="rangs"></a>
 * ## DEUX rangs, et ils ne comptent pas la même chose
 *
 * `stepIndex` est le rang du nœud `choice` dans l'effet — **0** pour les dix-neuf que le corpus
 * écrit à la racine —, `rank` est le rang du mode dans la liste que la carte imprime. Les servir
 * tous les deux est ce qui permet à une carte de porter un jour deux listes de modes sans que
 * l'identifiant devienne ambigu ; c'est la forme de `target:{stepIndex}:{instance}` et de
 * `choice:{stepIndex}:{instance}`, à la nature de la réponse près.
 *
 * **Aucune entrée servie ne porte d'`id` tout fait** : le navigateur compose depuis le `rank` que
 * `awaiting.detail` lui sert, et `POST /action` vérifie l'appartenance à l'offre — la discipline de
 * la 7a, appliquée pour la sixième fois.
 */
final readonly class RiftboundModeActions
{
    private const PREFIX = 'mode:';

    /** `mode:0:1` — le nœud `choice` de rang 0, son second mode. */
    public static function actionId(int $stepIndex, int $rank): string
    {
        return self::PREFIX . $stepIndex . ':' . $rank;
    }

    /**
     * L'offre : une entrée par mode, dans l'ordre où la carte les imprime.
     *
     * **Les rangs peuvent avoir des TROUS depuis la task-96** : un mode dont la 355.8 ne peut
     * satisfaire aucune cible n'est pas offert ({@see RiftboundModeChoice}
     * `#un-mode-injouable-nest-pas-offert`), donc le `rank` vient de la CLEF et jamais de la
     * position — c'est le `rank` **imprimé** que `mode:{rang}:{rang}` désigne, et le renuméroter
     * ferait jouer une branche que le joueur n'a pas demandée.
     *
     * @param array<int, list<string>> $modes les identifiants d'instruction de chaque mode
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, rank: int, steps: list<string>}>
     */
    public function forModes(int $stepIndex, array $modes): array
    {
        $actions = [];

        foreach ($modes as $rank => $steps) {
            $actions[] = [
                'id' => self::actionId($stepIndex, $rank),
                'type' => 'mode',
                'rule' => '355.3',
                'stepIndex' => $stepIndex,
                'rank' => $rank,
                'steps' => $steps,
            ];
        }

        return $actions;
    }

    /**
     * Le rang que cet identifiant désigne, **vérifié contre l'offre** et jamais contre sa forme.
     *
     * C'est la garde de `RiftboundChoiceActions::instanceFor()` mot pour mot : un identifiant bien
     * formé n'est pas un identifiant offert, et rien ne devient « accepté parce que bien formé »
     * (`src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md#plus-de-legalactions`).
     *
     * **Un mode servi NON SÉLECTIONNABLE** (`RiftboundModeChoice` `#un-mode-garde-reste-servi`, task-227) est refusé
     * au même site et sous le même code — il n'est pas offert —, avec la raison que l'écran a déjà servie.
     *
     * @param list<array{id: string, rank: int, ...}>                 $actions
     * @param array<int, array{steps: list<string>, reason: string}> $unselectable
     *
     * @throws SessionActionRefusedException
     */
    public function rankFor(string $actionId, array $actions, array $unselectable = []): int
    {
        foreach ($actions as $action) {
            if ($action['id'] === $actionId) {
                return $action['rank'];
            }
        }

        foreach ($unselectable as $rank => $mode) {
            if (str_ends_with($actionId, ':' . $rank) && str_starts_with($actionId, self::PREFIX)) {
                throw new SessionActionRefusedException(
                    sprintf('"%s" is served but cannot be chosen: %s', $actionId, $mode['reason']),
                    '355.3',
                    RefusalCode::ActionNotOffered->value,
                );
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not one of the modes offered right now.', $actionId),
            '355.3',
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * Ce que l'attente **dit** — un rang et ce que le mode fait, jamais une phrase.
     *
     * L'identifiant d'action est retiré, exactement comme
     * `RiftboundTargetActions::candidatesOf()` le fait pour une candidate : le navigateur compose,
     * il ne recopie pas.
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, rank: int, steps: list<string>}> $actions
     *
     * **Un mode servi non sélectionnable** (`RiftboundModeChoice` `#un-mode-garde-reste-servi`, task-227) entre à son
     * rang avec `selectable: false` et sa `reason` — deux clefs ABSENTES de toute entrée offerte, donc la forme d'une
     * question sans condition est inchangée.
     *
     * @param array<int, array{steps: list<string>, reason: string}> $unselectable
     *
     * @return list<array{rank: int, steps: list<string>, selectable?: false, reason?: string}>
     */
    public function offeredModes(array $actions, array $unselectable = []): array
    {
        $modes = array_map(
            static fn (array $action): array => ['rank' => $action['rank'], 'steps' => $action['steps']],
            $actions,
        );

        foreach ($unselectable as $rank => $mode) {
            $modes[] = ['rank' => $rank, 'steps' => $mode['steps'], 'selectable' => false, 'reason' => $mode['reason']];
        }

        usort($modes, static fn (array $a, array $b): int => $a['rank'] <=> $b['rank']);

        return $modes;
    }
}
