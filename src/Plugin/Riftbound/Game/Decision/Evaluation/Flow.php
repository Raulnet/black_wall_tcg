<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;

/**
 * **Les quatre flux que l'évaluateur nomme** — guideline §6.1 : un flux est la « *variation d'un stock entre deux
 * états de l'historique sur une fenêtre* » ({@see FlowWindow}), lue en classes ({@see FlowClass}).
 *
 * <a id="stock"></a>
 * ## Chaque flux nomme son STOCK, et rien n'est stocké de neuf
 *
 * Un flux n'est pas une donnée de plus : c'est la différence d'un stock que les faits publics portent déjà, lue entre
 * deux pas de {@see \App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory} (`05-3-3` §8, « *aucun stockage
 * nouveau* »). {@see self::stock()} rend le nom de la propriété de {@see SeatPublicFacts} dont il est la variation —
 * le stock d'**un** siège, parce qu'un flux se lit siège par siège :
 *
 * | Flux | Stock | Règles |
 * |---|---|---|
 * | `rune_income` | `runes` — les runes de la Base | 107, 303, 431 : les runes sur le Board, channelées à chaque tour |
 * | `cards_drawn` | `handSize` — la taille de la main, publique (108.7.e) | 414 : piocher ajoute une carte à la main |
 * | `points` | `points` | 194 : la partie se gagne aux points |
 * | `might_placed` | `unitMight` — la Might courante par unité | 143.2 : la Might, publique par 109.2 |
 *
 * `cards_drawn` lit la **taille de la main** comme le dit l'étude (`05-3-3` §8, « *variations de taille de main* ») :
 * la main se vide aussi en jouant, et ce flux le montre tel quel — il ne prétend pas isoler la pioche.
 *
 * <a id="hors"></a>
 * Ce type ne lit rien : la lecture d'un flux est le `FlowReader` (task 2.2), le revenu **attendu** (2 + ramp
 * visible) l'`ExpectedIncomeReader` (2.3).
 */
enum Flow: string
{
    case RuneIncome = 'rune_income';

    case CardsDrawn = 'cards_drawn';

    case Points = 'points';

    case MightPlaced = 'might_placed';

    /** Le nom de la propriété de {@see SeatPublicFacts} dont ce flux est la variation (`#stock`). */
    public function stock(): string
    {
        return match ($this) {
            self::RuneIncome => 'runes',
            self::CardsDrawn => 'handSize',
            self::Points => 'points',
            self::MightPlaced => 'unitMight',
        };
    }

    /**
     * Les règles qui font lire ce stock au moteur, la première étant la règle principale.
     *
     * @return non-empty-list<string>
     */
    public function rules(): array
    {
        return match ($this) {
            self::RuneIncome => ['107', '303', '431'],
            self::CardsDrawn => ['414'],
            self::Points => ['194'],
            self::MightPlaced => ['143.2'],
        };
    }
}
