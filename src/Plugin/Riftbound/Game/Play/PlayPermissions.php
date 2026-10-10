<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Delayed\NextPlayedCard;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;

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
 * 466.2.c.1 The Attacker is the player whose unit(s) applied the Contested status.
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
 * ennemi seul » (170.11.a + 740.2.a), « que tu attaques » (466.2.c.1) et « où il y a des unités
 * ennemies » (822.1.d) ne se lisent pas au même endroit du règlement, et un nom commun les aurait
 * rendus illisibles au refus comme à la relecture.
 *
 * ⚠️ **Ce ne sont pas des `BoardPredicate`**, et c'est un écart au cadrage assumé : cette
 * interface répond sur une **source** (`isSatisfiedBy($game, $seatIndex, $sourceInstanceId)`), or
 * la question posée ici porte sur une **Location** que personne ne contrôle nécessairement. Les
 * trois sont donc des méthodes privées de cette classe, ce qui les garde à un seul lecteur.
 *
 * <a id="la-054"></a>
 * ## 054.1 — « *Can't beats Can* », et elle a DEUX occupants ici depuis la task-100
 *
 * L'ordre de lecture est **accord PUIS restriction** : un accord ne fait qu'ajouter à une liste,
 * donc une interdiction lue après retire ce qu'il vient d'ouvrir — y compris ce que la 355.2.a
 * donnait sans condition. C'est ce qui fait de `forbids()` un **filtre** et non une quatrième
 * source : {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards::locationsFor()}
 * l'applique à la liste entière, la Base comprise.
 *
 * ```
 * 054.2. If a card specifies that an action can "only" be performed under certain circumstances,
 *        it cannot be performed under any other circumstances.
 * ```
 *
 * | Ce qu'une carte écrit | Où la restriction est écrite | Ce qu'elle retire |
 * |---|---|---|
 * | « *Units can't be played here* » (`Rockfall Path`, sfd-216-221) | sur la carte du **LIEU**, qui est sa propre Location | ce Battlefield-là, pour une Unit |
 * | « *Play me only to a battlefield you conquered this turn* » (`Perched Grimwyrm`, sfd-015-221) | sur la carte **JOUÉE**, lue depuis la main (002) | **tout le reste**, Base comprise |
 *
 * <a id="la-054-2"></a>
 * ## Le « *only* » se lit sur la carte en main, et le registre du tour répond
 *
 * La 054.2 est une restriction écrite à l'envers : elle ne nomme pas ce qu'elle interdit mais la
 * seule circonstance qu'elle permet, et le `permissionId` du corpus la retourne mot pour mot
 * (`play_to_battlefield_not_conquered_this_turn`). « *conquered this turn* » se lit au **registre
 * du tour** (383.1, schéma 1.35) et nulle part ailleurs : le Board dit qui contrôle un lieu
 * *maintenant*, jamais qu'on l'a conquis pendant CE tour — un lieu conquis puis perdu, ou contrôlé
 * depuis le tour d'avant, sont deux états que le contrôle ne distingue pas.
 *
 * La 054.1 est TENUE ailleurs aussi, avec ses propres occupants : du côté du Move
 * (`StandardMove::destinations()` refuse toute destination à une unité interdite de Move, 144),
 * du ciblage (757), de la somme de Combat (467.2) et du Readying (416).
 */
final readonly class PlayPermissions
{
    public function __construct(
        private PrintedCharacteristics $printed,
        private PermissionGrants $grants,
        // 054.1 — « *Can't beats Can* » : le MÊME balayage des deux Boards que la restriction de
        // Move et de ciblage interroge, jamais un second (`PermissionRestrictions` `#les-deux-boards`).
        private PermissionRestrictions $restrictions,
        // 391.4 (task-218) — la TROISIÈME origine d'un droit de Location : une FENÊTRE du siège qui joue
        // (`#trois-origines`). Sans lecteur, aucune fenêtre ne dit rien — la stance de `NoDelayedAbilities`.
        private DelayedAbilityReader $delayed = new NoDelayedAbilities(),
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
    public function locationsFor(Boardgame $game, int $seatIndex, string $cardId, ?CardInstance $card = null): array
    {
        $permissions = $this->permissionsFor($game, $seatIndex, $cardId, $card);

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
    public function grants(
        Boardgame $game,
        int $seatIndex,
        string $cardId,
        PlayLocation $location,
        ?CardInstance $card = null,
    ): bool {
        if ($location->battlefieldIndex === null) {
            return false;
        }

        $battlefield = $game->battlefields()[$location->battlefieldIndex] ?? null;

        return $battlefield !== null
            && $this->opens($game, $seatIndex, $battlefield, $this->permissionsFor($game, $seatIndex, $cardId, $card));
    }

    /**
     * <a id="accelerer-hors-de-la-main"></a>
     * **805 / 420.1.a — une passive vivante accorde-t-elle `[Accelerate]` à l'unité que ce siège
     * joue depuis CETTE origine ?** (`Rek'Sai, Breacher`, task-164 — {@see GrantedPermission}
     * `#accelerer-hors-de-la-main`). Une origine inconnue n'en satisfait aucune : le moteur offre
     * MOINS que la carte (la stance de `PlayOriginRequirement`).
     */
    public function grantsQuickDraw(Boardgame $game, int $seatIndex, string $instanceId): bool
    {
        // 819 / 366.2.a (task-165) — la carte est-elle EN MAIN de ce siège, et une passive amie lui
        // accorde-t-elle `[Quick-Draw]` ? (`PermissionGrants::grantsQuickDraw()`)
        $card = $game->player($seatIndex)->hand->find($instanceId);

        return $card !== null && $this->grants->grantsQuickDraw($game, $seatIndex, $card, ZoneId::Hand);
    }

    /**
     * **806.4 — une passive amie accorde-t-elle `[Action]` à cette carte de la MAIN ?** (task-222, `Jarvan IV`) —
     * `PermissionGrants::grantsAction()`, la stance de `grantsQuickDraw()`.
     */
    public function grantsAction(Boardgame $game, int $seatIndex, string $instanceId): bool
    {
        $card = $game->player($seatIndex)->hand->find($instanceId);

        return $card !== null && $this->grants->grantsAction($game, $seatIndex, $card);
    }

    /** **813.4 — une passive amie accorde-t-elle `[Reaction]` à cette carte de la MAIN ?** (task-223, `Kai'Sa, Rebel`). */
    public function grantsReaction(Boardgame $game, int $seatIndex, string $instanceId): bool
    {
        $card = $game->player($seatIndex)->hand->find($instanceId);

        return $card !== null && $this->grants->grantsReaction($game, $seatIndex, $card);
    }

    public function grantsAccelerate(Boardgame $game, int $seatIndex, ?ZoneId $origin): bool
    {
        return $origin !== null && $origin !== ZoneId::Hand
            && $this->grants->grantsToPlayedUnit($game, $seatIndex, GrantedPermission::AccelerateOutsideTheHand);
    }

    /**
     * **054.1 / 054.2 — cette Location est-elle INTERDITE à cette carte ?** (`#la-054`)
     *
     * Deux lectures et un seul appel, parce que les deux réponses sont un `true` qui retire la
     * case : une passive du **Board** qui ferme son lieu (`played_here`) et le « *only* » écrit sur
     * la carte **jouée** (054.2). L'ordre entre elles ne change rien — « *Can't beats Can* » ne
     * compte pas les sources, la stance de `PermissionRestrictions::forbid()`.
     *
     * `$isUnit` est passé par l'appelant et jamais relu : une carte en main n'est sur aucune couche
     * (`PermissionRestrictions` `#une-carte-en-main`).
     */
    public function forbids(
        Boardgame $game,
        int $seatIndex,
        string $cardId,
        bool $isUnit,
        PlayLocation $location,
    ): bool {
        // 002 / 054.2 — le « *only* » que la carte jouée écrit sur elle-même, lu depuis la main
        // comme ses accords `sourceOnly` le sont (`#deux-origines`). Une telle restriction ne
        // porte aucune condition, ce qu'un refus de compilation garantit
        // ({@see PassivePermission} `#lue-depuis-la-main`).
        foreach ($this->printed->permissionRestrictions($cardId) as $restriction) {
            // 366.1 / 115.1.c (task-194) — « *I can't be played on your first, second, or third turns* »
            // (`PassivePermission` `#etre-jouee`) : aucune Location n'est ouverte tant que le siège qui joue
            // n'a pas commencé son quatrième tour (`Boardgame::turnsStartedBy()`).
            if ($restriction->sourceOnly && $restriction->permission === PassivePermission::BePlayed
                && ($restriction->untilOwnTurn === null || $game->turnsStartedBy($seatIndex) < $restriction->untilOwnTurn)
            ) {
                return true;
            }

            if (!$restriction->sourceOnly
                || $restriction->permission !== PassivePermission::PlayToBattlefieldNotConqueredThisTurn
            ) {
                continue;
            }

            if (!$this->conqueredThisTurn($game, $seatIndex, $location)) {
                return true;
            }
        }

        // 054.2 — « *opponents can only play units to their base* » (`Mageseeker Warden`,
        // task-148, {@see PassivePermission} `#play-units-only-to-base`) : le « *only* » retire
        // toute Location sauf la Base, au siège d'EN FACE de la source. La Base n'est jamais
        // interrogée, et c'est ce qui fait de la restriction un « *only* ».
        if (!$location->isBase() && $this->restrictions->forbidsPlayedCard(
            $game,
            $seatIndex,
            $isUnit,
            PassivePermission::PlayUnitsOnlyToBase,
            $location->id(),
        )) {
            return true;
        }

        // 355.2.a / 054.1 — « *Units can't be played here* », écrit par la carte d'un LIEU.
        return $this->restrictions->forbidsPlayedCard(
            $game,
            $seatIndex,
            $isUnit,
            PassivePermission::PlayedHere,
            $location->id(),
        );
    }

    /**
     * <a id="jouer-depuis-la-face-cachee-ici"></a>
     * **054.1 / 811.1.b — jouer CETTE carte cachée depuis la Facedown Zone de ce lieu est-il
     * INTERDIT ?** (`Noxus Saboteur`, task-144, {@see PassivePermission} `#revealed-here`)
     *
     * Le même balayage des deux Boards que « *Units can't be played here* », sur un autre droit :
     * le camp est lu relativement au siège qui JOUE (740.1.a — « *your opponents'* »), et le
     * « *here* » est la Location de la source.
     */
    /**
     * **054.1 / 762 — « *opponents can't play spells with that name* »** (task-204) : la délégation au
     * lecteur unique ({@see PermissionRestrictions::forbidsTheNamedSpell()} `#le-sort-nomme`).
     */
    public function forbidsTheNamedSpell(Boardgame $game, int $seatIndex, CardInstance $card): bool
    {
        return $this->restrictions->forbidsTheNamedSpell($game, $seatIndex, $card) !== null;
    }

    public function forbidsFromFacedown(Boardgame $game, int $seatIndex, CardInstance $card, int $battlefieldIndex): bool
    {
        $isUnit = in_array('unit', $this->printed->cardTypesOf($card), true);
        $location = PlayLocation::battlefield($battlefieldIndex)->id();

        // 054.1 / 054.2 — la 811.1.d.1 FORCE la Location d'une carte cachée ; « *Can't beats
        // Can* » la retire quand même à une Unit qu'un `Mageseeker Warden` d'en face borne à la
        // Base (task-148) — la carte n'est alors jouable nulle part, ce que la 811.1.d.1 dit
        // « *unless … makes this impossible* ».
        return $this->restrictions->forbidsPlayedCard(
            $game,
            $seatIndex,
            $isUnit,
            PassivePermission::PlayUnitsOnlyToBase,
            $location,
        ) || $this->restrictions->forbidsPlayedCard(
            $game,
            $seatIndex,
            $isUnit,
            PassivePermission::RevealedHere,
            $location,
        );
    }

    /**
     * **054.2 / 471.1 — ce siège a-t-il conquis CE Battlefield pendant CE tour ?**
     *
     * La question se pose au registre du tour et à lui seul (`#la-054-2`) : `GameEvent::Conquered`
     * porte le siège conquérant et, en source, l'instance de la carte du Battlefield (471.1,
     * `CombatProcess`). **La Base n'est jamais une réponse** — aucun Conquer ne la nomme, donc le
     * « *only* » la retire sans qu'aucune ligne ne la nomme non plus.
     */
    private function conqueredThisTurn(Boardgame $game, int $seatIndex, PlayLocation $location): bool
    {
        $battlefield = $location->battlefieldIndex === null
            ? null
            : ($game->battlefields()[$location->battlefieldIndex] ?? null);

        if ($battlefield === null) {
            return false;
        }

        foreach ($game->turnLedger()->entries() as $fact) {
            if ($fact->event === GameEvent::Conquered
                && $fact->seatIndex === $seatIndex
                && $fact->sourceInstanceId === $battlefield->card->instanceId
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * **Les droits de Location dont ce siège dispose pour CETTE carte** (`#deux-origines`).
     *
     * @return list<GrantedPermission>
     */
    private function permissionsFor(Boardgame $game, int $seatIndex, string $cardId, ?CardInstance $card = null): array
    {
        $held = [];

        // <a id="trois-origines"></a>
        // 391.4 / 355.2.b (task-218) — la TROISIÈME origine : une fenêtre de CE siège qui décrit la carte qu'il joue
        // (« *The next unit you play this turn … can be played to any battlefield* », `Last Caress`), lue par la
        // même lecture que l'`[Accelerate]` et le `[Repeat]` accordés à la prochaine carte (`NextPlayedCard`).
        foreach ($this->delayedPermissions($game, $seatIndex, $card) as $instruction) {
            $granted = $instruction->grantsPermission;

            if ($granted !== null) {
                $held[$granted->value] = $granted;
            }
        }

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
     * **811.1.d.1 levée — une fenêtre « *(even from face down)* » atteint-elle CETTE carte cachée ?** (`Last Caress`,
     * task-218, `DelayedInstruction` `#une-permission-a-la-prochaine`). Vrai : sa Location n'est plus forcée au lieu
     * où elle était cachée, et l'offre comme le jeu la traitent comme une carte jouée depuis la main.
     */
    public function liftsFacedownLocation(Boardgame $game, int $seatIndex, CardInstance $card): bool
    {
        foreach ($this->delayedPermissions($game, $seatIndex, $card) as $instruction) {
            if ($instruction->evenFromFacedown) {
                return true;
            }
        }

        return false;
    }

    /**
     * `#trois-origines` — les fenêtres de ce siège qui accordent un droit de Location à cette carte.
     *
     * @return list<DelayedInstruction>
     */
    private function delayedPermissions(Boardgame $game, int $seatIndex, ?CardInstance $card): array
    {
        if ($card === null) {
            return [];
        }

        return array_column(NextPlayedCard::windows(
            $game,
            $this->delayed,
            $seatIndex,
            $this->printed->cardTypesOf($card),
            static fn (DelayedInstruction $instruction): bool => $instruction->grantsPermission !== null,
        ), 1);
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
                GrantedPermission::PlayToOccupiedEnemyBattlefield => $this->isAnOccupiedEnemyBattlefield($battlefield, $seatIndex),
                GrantedPermission::PlayToOpenBattlefield => $this->isOpen($battlefield),
                // 355.2.b (task-218) — « *any battlefield* » : chacun, sans autre condition.
                GrantedPermission::PlayToAnyBattlefield => true,
                GrantedPermission::MoveHereFromAnywhere, GrantedPermission::MultipleBuffs,
                GrantedPermission::MultipleEmpowerments,
                GrantedPermission::HideAdditionalCardHere, GrantedPermission::AccelerateOutsideTheHand,
                GrantedPermission::QuickDrawInHand, GrantedPermission::ActionInHand,
                GrantedPermission::ReactionInHand => throw new \LogicException(sprintf(
                    'Rule %s: "%s" is not a play permission and is not read by the play offer.',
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
        foreach ($battlefield->occupyingSeats($this->printed) as $occupant) {
            if ($occupant !== $seatIndex && count($battlefield->unitsOf($occupant, $this->printed)) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * **170.11.a / 190.2 / 740.1.a — « *an occupied enemy battlefield* »** (`Dauntless Vanguard`).
     *
     * ```
     * 170.11.a. Battlefields can be "occupied." This means they have a Unit present.
     * 190.2.b.  A Battlefield is Controlled by a specific player or Controlled by no one.
     * ```
     *
     * Les deux mots sont lus, et `null` n'est pas un ennemi : un Battlefield que personne ne
     * contrôle (190.2.b) n'appartient à aucun camp, donc la 740.1.a n'en fait pas un lieu
     * « *enemy* ». « Occupé » est lu sur la garnison entière (170.11.a dit « *a Unit* », sans
     * camp) — la carte qualifie le **lieu** par son contrôle et par sa population, pas la
     * population par son camp.
     */
    private function isAnOccupiedEnemyBattlefield(Battlefield $battlefield, int $seatIndex): bool
    {
        $controller = $battlefield->controllerIndex();

        return $controller !== null && $controller !== $seatIndex && $battlefield->occupyingSeats($this->printed) !== [];
    }

    /**
     * **170.11.c — « *an open battlefield* »** (`Sai Scout`), et la règle tient en une phrase :
     * « *They are unoccupied and uncontrolled* ».
     *
     * Les deux moitiés sont vérifiées et jamais l'une pour l'autre : la 190.4.a laisse un
     * Battlefield **contrôlé** sans unité le temps d'un Cleanup (190.4.c), donc « vide » ne veut
     * pas dire « ouvert ».
     */
    private function isOpen(Battlefield $battlefield): bool
    {
        return $battlefield->controllerIndex() === null && $battlefield->occupyingSeats($this->printed) === [];
    }

    /**
     * **822.1.d — « *where there are enemy units (even if you don't have units there)* »**.
     *
     * La parenthèse est la règle : cette permission ne demande **aucune** unité amie, à la
     * différence de l'`[Ambush]` qu'elle étend (822.1.b, « *where you control Units* »).
     */
    private function holdsEnemyUnits(Battlefield $battlefield, int $seatIndex): bool
    {
        foreach ($battlefield->occupyingSeats($this->printed) as $occupant) {
            if ($occupant !== $seatIndex) {
                return true;
            }
        }

        return false;
    }
}
