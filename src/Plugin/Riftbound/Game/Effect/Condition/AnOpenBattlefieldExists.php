<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *… if there are no open battlefields* »** (170.11.c) — un Battlefield OUVERT existe-t-il ? Nié par {@see Not},
 * c'est la condition d'un mode (`ChoiceEffectNode.modeConditions`, CardAst 2.189, `Demon Shade` rad-102-167).
 *
 * ```
 * 170.11.c. Battlefields can be "open." This means they are unoccupied and uncontrolled.
 * ```
 *
 * <a id="la-lecture-de-la-destination"></a>
 * ## La MÊME lecture que la destination « *to an open battlefield* »
 *
 * Une case est ouverte quand elle ne porte aucune carte en garnison et n'a aucun contrôleur — exactement le filtre que
 * `EffectExecutor` `#un-battlefield-open` applique aux destinations d'un Move. Les deux doivent rester d'accord : la
 * carte écrit la condition d'un mode comme le complément de la destination de l'autre, et deux lectures du même
 * mot qui divergeraient rendraient les deux modes vrais (ou aucun) sur un même Board.
 *
 * Le siège et le sujet ne sont pas lus : « *open* » ne dépend d'aucun camp (170.11.c parle d'un contrôleur, quel
 * qu'il soit).
 */
final readonly class AnOpenBattlefieldExists implements BoardPredicate
{
    public function rule(): string
    {
        return '170.11.c';
    }

    public function label(): string
    {
        return 'an_open_battlefield_exists';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->units->cards() === [] && $battlefield->controllerIndex() === null) {
                return true;
            }
        }

        return false;
    }
}
