<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **355.2.b — les Locations qu'une PASSIVE rend valides**, et la TROISIÈME source de la liste de
 * jeu après la 355.2.a et `[Ambush]`.
 *
 * ```
 * 355.2.    For Units, choose a valid Location where that Unit will enter upon being Played.
 * 355.2.a.  By default, Valid locations include the controller's Base or a Battlefield the
 *           controller controls.
 * 355.2.b.  Some Game Effects may grant players permission to play Units to locations that are not
 *           normally Valid. Such locations become Valid for the purposes of Playing the Unit.
 * 170.11.a. Battlefields can be "occupied." This means they have a Unit present.
 * 740.2.a.  A unit is alone when there are no other friendly units at the same location.
 * 464.2.c.1 The Attacker is the player whose unit(s) applied the Contested status.
 * 822.1.d.  Rengar, Trophy Hunter … This ability expands the normal permissions of the Ambush
 *           keyword to include battlefields where there are enemy units.
 * ```
 *
 * <a id="un-seul-lecteur"></a>
 * ## Deux appelants, une seule lecture — le motif d'{@see AmbushPermission} mot pour mot
 *
 * | Appelant | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundPlayableCards::locationsFor()` | ajoute les Locations à l'offre (355.2.b) |
 * | `PlayCard::assertLocation()` | refuse celle qu'un client contournerait |
 *
 * Une seconde façon de décider aurait offert une case que le Process of Play refuse, ce que
 * `RiftboundSeatOffer` `#filtre` existe pour empêcher.
 *
 * <a id="deux-origines"></a>
 * ## DEUX origines pour un même droit, et la 002 explique la première
 *
 * - **la carte jouée elle-même** — « *I can be played to a battlefield where there are enemy
 *   units* » (`Rengar, Trophy Hunter`). Elle est encore en MAIN, donc la 363 (« *as long as their
 *   source is on the board* ») dirait que sa passive n'est pas active : c'est la **002** (« *Card
 *   text supersedes rules text* ») qui tranche, et seuls ses accords `sourceOnly` sont lus — un
 *   « *Friendly units can be played…* » écrit sur une carte encore en main ne s'applique à
 *   personne, sa source n'étant nulle part ;
 * - **une passive AMIE du Board** — « *Friendly units can be played to an occupied battlefield if
 *   an enemy unit is alone there* » (`Arachnoid Horror`, seconde capacité), lue par
 *   {@see PermissionGrants::grantsToPlayedUnit()} sur les deux Boards, le camp étant une donnée de
 *   l'accord (740.1.a).
 *
 * <a id="trois-predicats"></a>
 * ## Un prédicat par droit, chacun citant SA règle (⚖️ n°3, option A)
 *
 * Trois textes, trois règles, trois méthodes — jamais un prédicat paramétré : « occupé et un
 * ennemi seul » (170.11.a + 740.2.a), « que tu attaques » (464.2.c.1) et « où il y a des unités
 * ennemies » (822.1.d) ne se lisent pas au même endroit du règlement, et un nom commun les aurait
 * rendus illisibles au refus comme à la relecture.
 *
 * ⚠️ **Ce ne sont pas des `BoardPredicate`**, et c'est un écart au cadrage assumé : cette
 * interface répond sur une **source** (`isSatisfiedBy($game, $seatIndex, $sourceInstanceId)`), or
 * la question posée ici porte sur une **Location** que personne ne contrôle nécessairement. Les
 * trois sont donc des méthodes privées de cette classe, ce qui les garde à un seul lecteur.
 *
 * <a id="la-054"></a>
 * ## 054.1 — « *Can't beats Can* », et son occupant est ailleurs
 *
 * L'ordre de lecture est **accord PUIS restriction** : un accord ne fait qu'ajouter à une liste,
 * donc une interdiction lue après retire ce qu'il vient d'ouvrir. Sur les Locations de jeu la
 * règle n'a **aucun occupant** — {@see \App\Plugin\Riftbound\Game\Layers\PassivePermission} ne
 * porte aucun droit de *jeu*, ses trois valeurs parlant de ciblage et de Move —, et fabriquer un
 * lecteur pour une restriction qu'aucune carte n'écrit serait un chemin que rien n'exerce. Elle
 * est en revanche TENUE, avec un occupant réel, du côté du Move : `StandardMove::destinations()`
 * refuse toute destination à une unité interdite de Move (144) **avant** de demander ce que
 * `Baron Pit` ouvre, et un test le vérifie.
 */
final readonly class PlayPermissions
{
    public function __construct(
        private PrintedCharacteristics $printed,
        private PermissionGrants $grants,
    ) {
    }

    /**
     * **355.2.b** — les Battlefields qu'une passive rend valides pour cette carte, dans l'ordre du
     * plateau.
     *
     * L'ordre est celui de `battlefields()` et il compte : l'offre le publie, donc c'est celui
     * qu'une politique CPU lit comme « la première offerte ».
     *
     * @return list<PlayLocation>
     */
    public function locationsFor(Boardgame $game, int $seatIndex, string $cardId): array
    {
        $permissions = $this->permissionsFor($game, $seatIndex, $cardId);

        if ($permissions === []) {
            return [];
        }

        $locations = [];
        foreach ($game->battlefields() as $index => $battlefield) {
            if ($this->opens($game, $seatIndex, $battlefield, $permissions)) {
                $locations[] = PlayLocation::battlefield($index);
            }
        }

        return $locations;
    }

    /**
     * **355.2.b** — cette Location est-elle rendue valide par une passive, **maintenant** ?
     *
     * La Base n'en est jamais une : les trois droits disent « *a battlefield* », et la Base est
     * déjà offerte sans condition par la 355.2.a. La question est reposée à la finalisation par le
     * même chemin que la 822.3 emprunte pour Ambush — une passive peut cesser d'accorder entre
     * l'annonce et le paiement.
     */
    public function grants(Boardgame $game, int $seatIndex, string $cardId, PlayLocation $location): bool
    {
        if ($location->battlefieldIndex === null) {
            return false;
        }

        $battlefield = $game->battlefields()[$location->battlefieldIndex] ?? null;

        return $battlefield !== null
            && $this->opens($game, $seatIndex, $battlefield, $this->permissionsFor($game, $seatIndex, $cardId));
    }

    /**
     * **Les droits de Location dont ce siège dispose pour CETTE carte** (`#deux-origines`).
     *
     * @return list<GrantedPermission>
     */
    private function permissionsFor(Boardgame $game, int $seatIndex, string $cardId): array
    {
        $held = [];

        // 002 — la carte jouée parle d'elle-même, depuis la main (`#deux-origines`).
        foreach ($this->printed->permissionGrants($cardId) as $grant) {
            if ($grant->sourceOnly && in_array($grant->permission, GrantedPermission::playPermissions(), true)) {
                $held[$grant->permission->value] = $grant->permission;
            }
        }

        // 363 / 740.1.a — et ce qu'une passive du Board accorde aux unités qu'on joue.
        foreach (GrantedPermission::playPermissions() as $permission) {
            if (!isset($held[$permission->value]) && $this->grants->grantsToPlayedUnit($game, $seatIndex, $permission)) {
                $held[$permission->value] = $permission;
            }
        }

        return array_values($held);
    }

    /**
     * **L'un de ces droits ouvre-t-il ce Battlefield ?** — un `match` qui LÈVE plutôt qu'un
     * `default` permissif : une valeur de {@see GrantedPermission} ajoutée sans prédicat doit
     * planter, jamais ouvrir une case en silence.
     *
     * @param list<GrantedPermission> $permissions
     */
    private function opens(Boardgame $game, int $seatIndex, Battlefield $battlefield, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            $opens = match ($permission) {
                GrantedPermission::PlayToOccupiedBattlefield => $this->anEnemyIsAlone($battlefield, $seatIndex),
                GrantedPermission::PlayToAttackingBattlefield => $battlefield->contestedBy() === $seatIndex,
                GrantedPermission::PlayToBattlefieldWithEnemies => $this->holdsEnemyUnits($battlefield, $seatIndex),
                GrantedPermission::MoveHereFromAnywhere => throw new \LogicException(sprintf(
                    'Rule %s: "%s" is a Move permission (144.4) and is not read by the play offer.',
                    $permission->rule(),
                    $permission->value,
                )),
            };

            if ($opens) {
                return true;
            }
        }

        return false;
    }

    /**
     * **170.11.a / 740.2.a — « *occupied … if an enemy unit is alone there* »**.
     *
     * « Occupé » est impliqué par « une unité ennemie s'y trouve » (170.11.a : « *they have a Unit
     * present* »), et « seule » se lit **par camp** : la 740.2.a dit « *no other **friendly**
     * units at the same location* », donc ce sont les unités de SON contrôleur qu'on compte, pas
     * les nôtres. Une unité amie posée au même lieu ne la rend donc pas accompagnée — ce que la
     * carte veut dire, puisqu'elle sert précisément à venir la rejoindre.
     */
    private function anEnemyIsAlone(Battlefield $battlefield, int $seatIndex): bool
    {
        foreach ($battlefield->occupyingSeats() as $occupant) {
            if ($occupant !== $seatIndex && count($battlefield->unitsOf($occupant)) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * **822.1.d — « *where there are enemy units (even if you don't have units there)* »**.
     *
     * La parenthèse est la règle : cette permission ne demande **aucune** unité amie, à la
     * différence de l'`[Ambush]` qu'elle étend (822.1.b, « *where you control Units* »).
     */
    private function holdsEnemyUnits(Battlefield $battlefield, int $seatIndex): bool
    {
        foreach ($battlefield->occupyingSeats() as $occupant) {
            if ($occupant !== $seatIndex) {
                return true;
            }
        }

        return false;
    }
}
