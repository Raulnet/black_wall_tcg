<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitIsAlone;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * <a id="pourquoi"></a>
 * **« *When a friendly unit attacks or defends ALONE* »** — la circonstance `designation` d'un
 * déclenchement, lue sur l'unité que la 323.2 vient de désigner (task-145).
 *
 * ```
 * 740.2.a. A unit is alone when there are no other friendly units at the same location.
 * 740.2.b. A unit is one on one when it and the enemy unit at the same location are both alone.
 * 466.2.c. … gains the Attacker / Defender designation …
 * 323.2.   … combat designations are assigned during a Cleanup.
 * ```
 *
 * <a id="lu-a-la-detection"></a>
 * **Elle se lit à la DÉTECTION, sur le plateau du fait** — la stance de la 118 pour la condition
 * d'une déclenchée (383.2.a) : la 323.2 pose les désignations pendant le Cleanup, et le détecteur
 * regarde juste après, donc le Board qu'il lit est celui où la désignation a été posée. Rien
 * n'est stocké : « *le compte des unités d'un camp à l'instant du fait* » que le genre attendait
 * est celui du Board tant qu'aucun pas ne s'intercale, et aucun ne le fait.
 *
 * **L'objet interrogé est la SOURCE du cri** — l'unité désignée (`Cleanup::assignCombatDesignations()`
 * crie `gains_*_designation` avec elle en source), et le compilateur n'accepte ce genre que sous
 * ces deux événements : sur un autre fait, « *alone* » ne dirait pas de quelle unité il parle.
 *
 * <a id="un-lecteur-pour-deux"></a>
 * **« *one on one* » est deux `alone`** (740.2.b), et le second se lit sans une ligne de plus : en
 * Duel, l'unité ennemie est seule dès qu'elle est l'UNIQUE unité ennemie du lieu, ses amies étant
 * les ennemies du sujet. Le lecteur d'« *alone* » est {@see UnitIsAlone} (131), consulté et jamais
 * recopié, sur la couche 0 — la question « est-ce une Unit ? » ne demande aucune Might.
 */
enum TriggerDesignation: string
{
    /** 740.2.a — aucune autre unité amie au même lieu. */
    case Alone = 'alone';

    /** 740.2.b — seule, face à UNE unité ennemie elle aussi seule. */
    case OneOnOne = 'one_on_one';

    /** La règle qui fonde cette circonstance. */
    public function rule(): string
    {
        return match ($this) {
            self::Alone => '740.2.a',
            self::OneOnOne => '740.2.b',
        };
    }

    /** L'unité désignée satisfait-elle la circonstance, sur le Board de l'instant ? */
    public function holdsFor(Boardgame $game, ?string $instanceId, PrintedCharacteristics $printed): bool
    {
        $unit = $instanceId === null ? null : $game->findCard($instanceId);

        if ($unit === null) {
            return false;
        }

        $alone = (new UnitIsAlone($printed))->isSatisfiedBy($game, $unit->controllerIndex(), $unit->instanceId);

        return match ($this) {
            self::Alone => $alone,
            self::OneOnOne => $alone && count(self::enemyUnitsSharingLocationWith($game, $unit, $printed)) === 1,
        };
    }

    /**
     * 740.2.b — les unités ENNEMIES du lieu du sujet. Une Base n'en porte jamais (141.1.a.1), donc
     * une unité à sa Base n'est jamais « *one on one* ».
     *
     * @return list<CardInstance>
     */
    private static function enemyUnitsSharingLocationWith(
        Boardgame $game,
        CardInstance $unit,
        PrintedCharacteristics $printed,
    ): array {
        foreach ($game->battlefields() as $battlefield) {
            if (!$battlefield->units->contains($unit->instanceId)) {
                continue;
            }

            return array_values(array_filter(
                $battlefield->units->cards(),
                static fn (CardInstance $other): bool => $other->controllerIndex() !== $unit->controllerIndex()
                    // 718.5.c — une carte attachée n'est pas une unité DU lieu.
                    && $other->attachedToInstanceId() === null
                    && $printed->mightOf($other) !== null,
            ));
        }

        return [];
    }
}
