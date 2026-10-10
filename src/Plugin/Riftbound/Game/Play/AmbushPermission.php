<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **Les deux moitiés de la 822.1.b, lues au même endroit** — « *un Battlefield où vous contrôlez des
 * unités* », qui est à la fois une **Location de plus** et la condition d'un `[Reaction]`.
 *
 * ```
 * 822.1.b. It is functionally short for "I may be played to a battlefield where you control Units"
 *          and "I have [Reaction] as long as I'm being played to a battlefield where you control
 *          Units."
 * 822.3.   If there are no units at the location chosen before Finalization completes for any
 *          reason, then it is no longer a valid location by Ambush's reasoning and cannot be
 *          played there.
 * 355.2.b. Some Game Effects may grant players permission to play Units to locations that are not
 *          normally Valid. Such locations become Valid for the purposes of Playing the Unit.
 * ```
 *
 * <a id="un-seul-lecteur"></a>
 * ## Quatre appelants, une seule lecture — et c'est ce qui rend la 822.3 gratuite
 *
 * | Appelant | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundPlayableCards::locationsFor()` | ajoute les Locations à l'offre (355.2.b) |
 * | `PlayCard::assertLocation()` | refuse celle qu'un client contournerait |
 * | `RiftboundEffectCompiler::isReaction()` | dit si le couple carte + Location porte `[Reaction]` |
 * | `PlayCard` à la **finalisation** | la 822.3, relue au dernier moment |
 *
 * **La 822.3 n'est pas un contrôle de plus, c'est le MÊME contrôle posé plus tard.** « *If there are
 * no units at the location chosen **before Finalization completes*** » : la règle ne demande pas de
 * détecter un départ, elle demande de **reposer la question** — et une question posée deux fois au
 * même lecteur ne peut pas répondre deux choses. Une seconde implémentation qui aurait guetté un
 * `move_completed` serait tombée sur les autres façons de vider un Battlefield (un Kill, un Recall,
 * un Cleanup 323.4) et se serait tue.
 *
 * <a id="controle-des-unites"></a>
 * ## « où vous contrôlez des Units » n'est PAS « que vous contrôlez »
 *
 * La 355.2.a offre un Battlefield que le siège **contrôle** (190.4, donc un Conquer ou un Hold) ;
 * la 822.1.b en offre un où il **a des unités**, ce qui est bien plus fréquent et parfois l'inverse
 * — un attaquant repoussé occupe un Battlefield que l'adversaire contrôle. Les deux ensembles se
 * recoupent sans s'inclure, et c'est pourquoi cette classe compte des **unités** (`unitsOf()`) et
 * ne regarde jamais `controllerIndex()`.
 *
 * <a id="pas-de-troisieme-forme"></a>
 * ## `PlayLocation` ne gagne AUCUNE forme, et c'est ce qui garde le schéma immobile
 *
 * Le cadrage de la task-28 annonçait « *une troisième forme de `PlayLocation*` » et prévoyait la
 * montée de version qu'elle aurait coûtée. Elle n'existe pas : `battlefield:2` **est**
 * `battlefield:2`, et ce que la 822.1.b change n'est pas l'identité de la Location mais la
 * **permission** qui la rend valide — ce que la 355.2.b dit mot pour mot (« *Such locations become
 * Valid* »). Un `ChainItem` sérialise donc exactement la même chaîne qu'avant, et le schéma ne bouge
 * pas d'un cran.
 *
 * C'est aussi ce qui rend la 822.3 lisible : la Location retenue est relue depuis le même
 * `choice('location')`, et c'est la **permission** qu'on réévalue, jamais la destination.
 */
final readonly class AmbushPermission
{
    public function __construct(
        // 822.1.b / 170.11.a (task-222) — « *where you have units* » : un gear `[Deploy]` n'en est pas une
        // ({@see \App\Plugin\Riftbound\Game\Battlefield} `#un-gear-n-occupe-rien`). `null` : rien n'est filtré.
        private ?PrintedCharacteristics $printed = null,
    ) {
    }

    /**
     * **822.1.b** — les Battlefields où ce siège contrôle au moins une unité, dans l'ordre du
     * plateau.
     *
     * L'ordre est celui de `battlefields()` et il compte : l'offre le publie, donc c'est celui qu'une
     * politique CPU lit comme « la première offerte ».
     *
     * @return list<PlayLocation>
     */
    public function locationsFor(Boardgame $game, int $seatIndex): array
    {
        $locations = [];

        foreach ($game->battlefields() as $index => $battlefield) {
            if ($battlefield->unitsOf($seatIndex, $this->printed) !== []) {
                $locations[] = PlayLocation::battlefield($index);
            }
        }

        return $locations;
    }

    /**
     * **822.1.b / 822.3** — cette Location est-elle celle qu'Ambush rend valide, **maintenant** ?
     *
     * La Base n'en est jamais une : la 822.1.b dit « *a battlefield* », et la Base est déjà offerte
     * sans condition par la 355.2.a. Répondre `true` pour elle donnerait un `[Reaction]` à une unité
     * posée chez soi, ce que la règle n'accorde pas.
     */
    public function grants(Boardgame $game, int $seatIndex, PlayLocation $location): bool
    {
        if ($location->battlefieldIndex === null) {
            return false;
        }

        $battlefield = $game->battlefields()[$location->battlefieldIndex] ?? null;

        return $battlefield !== null && $battlefield->unitsOf($seatIndex, $this->printed) !== [];
    }
}
