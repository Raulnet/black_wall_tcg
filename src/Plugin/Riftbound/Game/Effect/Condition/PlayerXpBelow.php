<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **824.1.d — « *moins de N XP* »**, l'autre bord du même niveau.
 *
 * ```
 * 824.1.d. The Dependent Ability will be Inactive as soon as the controlling player has less than
 *          [N] XP.
 * ```
 *
 * <a id="pourquoi-un-second-predicat"></a>
 * ## ⚠️ Le cadrage n'en annonçait qu'UN, et le corpus en demande DEUX — écart mesuré
 *
 * La task-64 nommait `PlayerXpAtLeast` seul. Les **cinq** conditions `logical` du corpus sont des
 * **bandes** — `Concentrate` (unl-059-219) écrit « *xp >= 3 **et** xp < 6* », `Master Yi,
 * Unstoppable` (unl-091-219) « *xp >= 6 et xp < 11* » —, et la borne haute est un `less_than` que
 * `PlayerXpAtLeast` ne sait pas dire. Sans ce second prédicat, les trois cartes à `cost_modifier`
 * de Level restaient refusées et la tranche 1 n'aurait fait entrer personne.
 *
 * **Ce n'est pas une extension de périmètre mais sa moitié manquante** : la bande vient de la
 * grammaire, qui **désucre** trois `[Level N]` successifs en trois conditions disjointes pour que
 * les remises ne s'empilent pas. La 824.1.d est la règle qui l'autorise — un niveau cesse d'être
 * actif *dès que* l'XP passe sous le seuil du niveau suivant, donc chaque bande est un niveau et un
 * seul.
 *
 * **Il lit le JOUEUR comme son jumeau** (`PlayerXpAtLeast` `#le-joueur-et-pas-lobjet`,
 * `#le-seatindex-est-le-controleur`, `#pas-de-sujet`), et il n'existe **que** pour la borne haute
 * d'une bande : aucune carte du corpus ne l'écrit seul.
 */
final readonly class PlayerXpBelow implements BoardPredicate
{
    public function __construct(private int $threshold)
    {
    }

    public function rule(): string
    {
        return '824.1.d';
    }

    public function label(): string
    {
        return 'xp<'.$this->threshold;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        return $game->player($seatIndex)->xp() < $this->threshold;
    }
}
