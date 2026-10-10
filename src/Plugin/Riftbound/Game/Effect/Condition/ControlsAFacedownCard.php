<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **« *If you control a facedown card at a battlefield…* »** (107.3.c) — `Mushroom Pouch`
 * (ogn-101-298), task-149.
 *
 * ```
 * 107.3.a. Each Battlefield has an associated Facedown Zone.
 * 107.3.c. Only the controller of a Battlefield may put cards facedown in its Facedown Zone.
 * 107.3.e. Facedown Zones are not locations.
 * ```
 *
 * <a id="pas-un-objet-du-board"></a>
 * ## Pourquoi il ne passe pas par {@see BoardPopulation}
 *
 * Une carte face cachée n'est à **aucune** Location (107.3.e), donc le balayage des Bases et des
 * garnisons ne la voit jamais — c'est la stance d'{@see OpponentControlsABattlefield}
 * `#pourquoi-pas-un-comptage`, et le troisième prédicat de ce dossier qui interroge une CASE plutôt
 * qu'un objet posé dessus.
 *
 * <a id="le-controle-se-derive"></a>
 * **« contrôler une carte face cachée » se DÉRIVE de la 107.3.c** : seul le contrôleur d'un
 * Battlefield peut y cacher, donc une Facedown Zone non vide d'un lieu que tu contrôles EST une
 * carte que tu contrôles. Un lieu perdu depuis (190.4.c) garde sa carte jusqu'au Cleanup qui la
 * retire (107.3.d) — et ce Cleanup a lieu avant qu'une capacité ne lise quoi que ce soit (321).
 *
 * **Le camp est celui de la SOURCE** (740.1.a) : `$seatIndex` est le contrôleur de l'item.
 *
 * <a id="ici"></a>
 * **« *… a facedown card HERE* »** (`Evelynn, In Control`, task-223, 359.3.f.1) : la seule Facedown Zone lue est celle
 * du Battlefield où la SOURCE se trouve — le sujet que le `conditional` lui nomme
 * (`ConditionalInstruction` `#le-sujet-est-la-source`). Une source qui n'est à aucun Battlefield (sa Base, hors du
 * Board) n'a aucun « *here* » qui porte une Facedown Zone (107.3.a), donc la condition est fausse.
 */
final readonly class ControlsAFacedownCard implements BoardPredicate
{
    public function __construct(
        /** 359.3.f.1 — borné à la Facedown Zone du Battlefield de la source (`#ici`). */
        public bool $here = false,
    ) {
    }

    public function rule(): string
    {
        return '107.3.c';
    }

    public function label(): string
    {
        return $this->here ? 'you control a facedown card here' : 'you control a facedown card at a battlefield';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        $here = $this->here ? ($subject === null ? null : $game->locationOfDesignated($subject)) : false;

        if ($here === null) {
            return false;
        }

        foreach ($game->battlefields() as $index => $battlefield) {
            if ($here !== false && $here !== ZoneId::Battlefield->value.':'.$index) {
                continue;
            }

            if ($battlefield->controllerIndex() === $seatIndex && $battlefield->facedownZone->cards() !== []) {
                return true;
            }
        }

        return false;
    }
}
