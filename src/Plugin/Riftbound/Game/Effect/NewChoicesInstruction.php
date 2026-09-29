<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **751 / 752.1 / 753 / 754 / 755 — « *You may make new choices for it* »** (`Mystic Reversal`,
 * task-162, ⚖️ n°1 option A).
 *
 * ```
 * 751.   Some Game Effects will instruct a player to make new choices for a finalized item on the chain.
 * 752.1. The relevant choices that can be remade for these Game Effects are locations to be played to,
 *        modes, destinations, and targets.
 * 753.   When making new choices in this way, a player can choose any subset of the possible choices
 *        to remake, so long as doing so doesn't lead to an illegal state.
 * 754.   If, as a result of new choices, the spell or ability targets a Game Object it previously did
 *        not target, any Targeting Effects of that Game Object will trigger as appropriate at that time.
 * 755.   Any costs "to play" the spell or ability that are incurred as a result of new choices made in
 *        this way are ignored.
 * ```
 *
 * <a id="un-arret-par-rang"></a>
 * ## L'arrêt `new_choices` : les cibles de l'item, refaites rang par rang
 *
 * Le pas s'arrête ({@see \App\Plugin\Riftbound\Game\Play\SuspensionStage::NewChoices}) : les cibles
 * de l'item nommé au rang {@see self::$ofStep} sont défaites (`ChainItem` `#nouveaux-choix`) puis
 * reposées par SON contrôleur — celui que le `gain_control` du rang d'avant vient d'écrire —, par la
 * question de cible de la finalisation (355.8), sur l'offre COURANTE et sans coût (755). Chaque rang
 * offre en plus « *garder* » (753 : tout sous-ensemble, y compris rien) ; un rang sans autre cible
 * légale est gardé sans question (753.2). Une cible nouvelle crie `chosen` (754).
 *
 * **« *You may* » n'est pas un oui/non de plus** : ne rien refaire est le sous-ensemble vide de la
 * 753, donc « garder » à chaque rang EST décliner — un arrêt de moins, la même partie.
 *
 * **Les MODES ne se refont pas, et c'est un écart nommé** : la 752.1 les liste, ce moteur garde le
 * mode choisi et n'en refait que les cibles. Les Locations (355.2) ne concernent que les permanents,
 * qu'aucun « *spell* » ne désigne, et les destinations d'un sort se choisissent à sa résolution
 * (449.1), donc par son contrôleur du moment.
 */
final readonly class NewChoicesInstruction implements CompiledInstruction
{
    /** @param int $ofStep le rang qui a désigné l'item (359.3.e.14 — « *for IT* ») */
    public function __construct(public int $ofStep)
    {
    }

    /** 355.15 — la clef, sur l'item qui résout, de l'item dont les cibles sont refaites à ce rang. */
    public static function subjectKey(int $rank): string
    {
        return sprintf('new_choices:%d', $rank);
    }

    /** 753 — la clef des cibles d'origine, gardées pour un rang qu'on ne refait pas. */
    public static function formerKey(int $rank): string
    {
        return sprintf('new_choices:%d:former', $rank);
    }

    public function rule(): string
    {
        return '751';
    }

    public function label(): string
    {
        return 'new_choices';
    }

    public function needsTarget(): bool
    {
        return false;
    }

    public function choosesFromHand(): bool
    {
        return false;
    }

    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
