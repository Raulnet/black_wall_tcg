<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **« De combien ce -[M]-ci est-il amplifié ? »** (369.1, 370.1.b, 372) — le lecteur UNIQUE des
 * {@see MightReductionAmplifier}, relu à chaque instruction qualifiante (`EffectExecutor` `#amplifier-un-moins`).
 *
 * <a id="deux-sources-deux-remplacements"></a>
 * ## Deux sources, deux Replacements — et l'ordre de la 372 ne change rien
 *
 * Deux `Mel` Empowered sont deux Replacement Effects qui qualifient la MÊME instruction. La 372 fait choisir
 * l'ordre au contrôleur de l'objet AGI (l'unité qui reçoit le -[M]), et chacun s'applique à l'instruction que le
 * précédent a laissée (370.1.b : il remplace « l'instruction qualifiante par une autre ») : -2 devient -3, puis
 * -4. Les deux remplacements AJOUTENT un nombre au montant, donc tout ordre rend la même somme — l'ordre du
 * balayage (Base, puis Battlefields) est celui que le moteur applique, et aucune question n'est posée au
 * contrôleur de l'unité, parce qu'aucune réponse ne changerait le résultat. Un remplacement qui ne
 * commuterait pas (un « *instead* » qui annule, `Gangplank, Naval`) est lu AVANT, au même site
 * (`EffectExecutor` `#remplacer-ce-qui-me-choisit`) : le -[M] qu'il remplace n'existe plus pour personne.
 *
 * <a id="les-sources"></a>
 * Les sources sont les objets du Board que le contrôleur de l'item contrôle (« *you control* », 740.1.a) — une
 * passive ne s'applique que tant que sa source est sur le Board (363). Rien n'est mémorisé d'un appel à l'autre.
 */
final readonly class MightReductionAmplification
{
    public function __construct(private PrintedCharacteristics $printed)
    {
    }

    /**
     * @param int  $seatIndex  740.1.a — le contrôleur de l'item qui résout
     * @param bool $byAbility  355.9.a.2 — l'item est une capacité (« *spell OR ABILITY* »)
     */
    public function additionalFor(Boardgame $game, int $seatIndex, bool $byAbility): int
    {
        $additional = 0;

        foreach ($this->sources($game, $seatIndex) as $source) {
            foreach ($this->printed->mightReductionAmplifiers($source->cardId) as $amplifier) {
                if (($amplifier->requiresEmpowered && !$source->isEmpowered())
                    || ($byAbility && !$amplifier->includesAbilities)
                ) {
                    continue;
                }

                $additional += $amplifier->additional;
            }
        }

        return $additional;
    }

    /**
     * `#les-sources` — les objets du Board de ce siège, Base puis Battlefields.
     *
     * @return list<CardInstance>
     */
    private function sources(Boardgame $game, int $seatIndex): array
    {
        $sources = [...$game->player($seatIndex)->base->cards(), ...$game->player($seatIndex)->legendZone->cards()];

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                if ($unit->controllerIndex() === $seatIndex) {
                    $sources[] = $unit;
                }
            }
        }

        return array_values(array_filter(
            $sources,
            static fn (CardInstance $object): bool => $object->controllerIndex() === $seatIndex,
        ));
    }
}
