<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **Ce qu'une unité du Board porte, servi aux DEUX Locations** (task-177, ⚖️ n°1, n°2, n°4, n°8).
 *
 * <a id="une-seule-source"></a>
 * ## Une seule source pour la garnison et la Base
 *
 * `RiftboundBattlefieldView` servait `damage` et `buffed`, `RiftboundBaseView` ne les servait pas
 * (`RiftboundBaseView` `#le-buff-manque-ici`) : deux listes de clefs pour une même unité, dont l'une
 * avait oublié la moitié. Les deux vues lisent maintenant CE service, donc une unité blessée à sa
 * Base se décrit comme une unité blessée à un Battlefield.
 *
 * Six clefs, toutes **dérivées** — aucun schéma ne bouge :
 *
 * | Clef | Règle | Ce qu'elle dit |
 * |---|---|---|
 * | `damage` | 143.1 | les dégâts marqués, `0` compris |
 * | `buffed` / `buffs` | 427, 702.3, 427.1.b.2 | la présence du compteur, et son COMPTE (plusieurs sous une permission) |
 * | `printedMight` | 142.4.b, 711 | la Might IMPRIMÉE — la clef `might` de `RiftboundHandView` l'est aussi, et la vue l'écrase par la courante |
 * | `mightCauses` | 475-482 | ce qui sépare l'imprimée de la courante, `#les-causes` |
 * | `prevent` | 438.3 | le Prevent Value encore suivi, `null` quand aucun |
 *
 * <a id="les-causes"></a>
 * ## `mightCauses` — ce que l'écran peut NOMMER, et un reste qu'il ne décompose pas
 *
 * Trois causes se lisent sans refaire le calcul des couches : l'imprimée (couche 0), le compteur de
 * Buff (703, +1 chacun) et le Might Bonus de chaque attaché (137). Le **reste** — `+X this turn`
 * (479.4), un mot-clef accordé en Combat (807.1.d.1), une Empowered Ability, un niveau d'XP
 * (824.1.c) — sort du point fixe de la 478 (`LayersResolver` `#point-fixe`) et **n'est pas
 * décomposé** : il est servi en UNE entrée `effects` dont le montant est la différence, jamais une
 * cause inventée. Le décomposer demanderait au résolveur de rendre sa trace, un chantier de moteur
 * nommé et non commencé (`src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`).
 */
final readonly class RiftboundUnitState
{
    public function __construct(
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $attachments déjà décrits (`mightBonus`, `instanceId`, `cardId`, `name`)
     *
     * @return array{damage: int, buffed: bool, buffs: int, printedMight: int|null, mightCauses: list<array<string, mixed>>, prevent: int|null}
     */
    public function of(Boardgame $board, CardInstance $unit, ?int $might, array $attachments): array
    {
        $printed = $this->printed->mightOf($unit);

        return [
            'damage' => $unit->damage(),
            'buffed' => $unit->isBuffed(),
            'buffs' => $unit->buffCount(),
            'printedMight' => $printed,
            'mightCauses' => $this->causes($printed, $might, $unit->buffCount(), $attachments),
            'prevent' => $this->prevent($board, $unit),
        ];
    }

    /**
     * @param list<array<string, mixed>> $attachments
     *
     * @return list<array<string, mixed>>
     */
    private function causes(?int $printed, ?int $might, int $buffs, array $attachments): array
    {
        if ($printed === null || $might === null) {
            // Pas une Unit (`UnitMight` `#null`) : la question ne se pose pas.
            return [];
        }

        $causes = [['cause' => 'printed', 'amount' => $printed, 'rule' => '142.4.b']];
        if ($buffs > 0) {
            $causes[] = ['cause' => 'buff', 'amount' => $buffs, 'rule' => '703'];
        }

        foreach ($attachments as $attached) {
            $bonus = $attached['mightBonus'] ?? null;
            if (!is_int($bonus) || $bonus === 0) {
                continue;
            }

            $causes[] = [
                'cause' => 'attachment',
                'amount' => $bonus,
                'rule' => '137',
                'source' => [
                    'instanceId' => $attached['instanceId'] ?? null,
                    'cardId' => $attached['cardId'] ?? null,
                    'name' => $attached['name'] ?? null,
                ],
            ];
        }

        $rest = $might - array_sum(array_map(static fn (array $cause): int => (int) $cause['amount'], $causes));
        if ($rest !== 0) {
            // `#les-causes` — le reste des couches, non décomposé.
            $causes[] = ['cause' => 'effects', 'amount' => $rest, 'rule' => '479'];
        }

        return $causes;
    }

    /** 438.3 — la somme des Prevent Values suivies sur cette unité, `null` quand aucune. */
    private function prevent(Boardgame $board, CardInstance $unit): ?int
    {
        $value = null;

        foreach ($board->activeEffectsOn($unit->instanceId) as $effect) {
            if ($effect->operation === ModifierOperation::Prevent) {
                $value = ($value ?? 0) + $effect->amount;
            }
        }

        return $value;
    }
}
