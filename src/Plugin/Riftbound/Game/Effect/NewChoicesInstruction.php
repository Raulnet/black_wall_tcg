<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **751 / 752.1 / 753 / 753.2 / 754 / 755 — « *You may make new choices for it* »** (`Mystic Reversal`,
 * `Rebuttal` ; task-162, réécrite pour RUP5 par la task-226).
 *
 * ```
 * 751.   Some Game Effects will instruct a player to make new choices for a finalized item on the chain.
 * 752.1. The relevant choices that can be remade for these Game Effects are locations to be played to, modes,
 *        destinations, and targets.
 * 753.   When making new choices in this way, a player must choose to remake all choices made for a chain item,
 *        even if they choose to make the same choice that was previously made.
 * 753.2. … In such a case, the instruction to make new choices is negated.
 * 754.   If, as a result of new choices, the chain item targets a Game Object, even if it previously targeted the
 *        same Game Object, any Targeting Effects of that Game Object will trigger as appropriate.
 * 755.   Any costs "to play" the chain item that are incurred as a result of new choices made in this way are ignored.
 * ```
 *
 * <a id="un-arret-par-rang"></a>
 * ## L'arrêt `new_choices` : le mode puis les cibles de l'item, TOUS refaits
 *
 * Le pas s'arrête ({@see \App\Plugin\Riftbound\Game\Play\SuspensionStage::NewChoices}) : le mode et les cibles
 * de l'item nommé au rang {@see self::$ofStep} sont défaits (`ChainItem` `#nouveaux-choix`) puis reposés par SON
 * contrôleur — celui que le `gain_control` du rang d'avant vient d'écrire —, le mode par la question de la 355.3
 * (`RiftboundTargetChoice` `#refaire-le-mode`), puis chaque rang par la question de cible de la finalisation (355.8),
 * sur l'offre COURANTE et sans coût (755). **Tout se refait** (753) : l'ancienne cible est une candidate comme une
 * autre, la rechoisir est un choix, et une réponse unique est prise d'office (355.10.d.2). **Chaque cible crie
 * `chosen`** (754), la même comprise. **Aucun choix légal nie l'instruction** (753.2) : l'item garde ses choix
 * d'origine et rien ne crie.
 *
 * Les Locations (355.2) ne concernent que les permanents, qu'aucun « *spell* » ne désigne, et les destinations d'un
 * sort se choisissent à sa résolution (451.1), donc par son contrôleur du moment. **Le « *may* » n'a pas de réponse à
 * lui** : décliner — ne rien refaire, donc ne rien crier — n'est pas offert, écart nommé par la task-226.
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

    /** 753.2 — la clef des choix d'origine, repris quand l'instruction est niée. */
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
