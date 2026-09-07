<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **355.9.a / 355.15 — comment un JOUEUR désigné s'écrit là où l'on écrit des instances.**
 *
 * ```
 * 355.9.a.  A target is a valid choice if it meets all of the following requirements … It is a
 *           permanent or rune on the board, a spell or ability on the chain, A PLAYER or zone…
 * 355.15.   Once a choice has been made for a target, that choice is locked in.
 * ```
 *
 * <a id="pourquoi-un-prefixe"></a>
 * ## Un préfixe, et pas une seconde clef
 *
 * Le choix d'une cible vit dans `ChainItem::$choices` sous `target:{rang}` et voyage ensuite dans
 * la **table de cibles** que `EffectExecutor::execute()` reçoit — `array<int, string>`, clefée par
 * le rang du pas. Un joueur y entre par la même porte : lui donner une seconde clef ferait deux
 * structures à tenir d'accord pour une question que la 355 pose une seule fois, et un entier nu
 * serait ambigu avec un identifiant d'instance, que rien ne distingue d'un nombre.
 *
 * **Le préfixe est donc le SEUL discriminant**, et il est lu par trois endroits qui n'en tirent pas
 * la même conséquence : l'offre (ce qu'elle sert), la projection (`players[{index}]` au lieu de
 * `candidates[]`), et l'exécution — qui en fait le siège RESPONSABLE d'une Game Action (411.1).
 */
final readonly class PlayerTarget
{
    private const PREFIX = 'player:';

    /** L'écriture d'un siège dans le vocabulaire des cibles (`#pourquoi-un-prefixe`). */
    public static function of(int $seatIndex): string
    {
        return self::PREFIX . $seatIndex;
    }

    /**
     * Le siège que cet identifiant désigne, ou `null` quand il désigne un objet.
     *
     * **`null` est la réponse normale**, pas un aveu : la quasi-totalité des cibles du corpus sont
     * des objets du Board, et leurs identifiants ne portent pas ce préfixe.
     */
    public static function seatOf(?string $chosen): ?int
    {
        if ($chosen === null || !str_starts_with($chosen, self::PREFIX)) {
            return null;
        }

        $seat = substr($chosen, strlen(self::PREFIX));

        return ctype_digit($seat) ? (int) $seat : null;
    }
}
