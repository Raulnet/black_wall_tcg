<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementCost;
use App\Plugin\Riftbound\Game\Replacement\ReplacementSite;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le Standard Move** (règle 144) — la capacité inhérente qu'a toute Unit de changer de Location,
 * et la première Game Action de ce moteur qui déplace un objet **sur** le plateau plutôt qu'entre
 * des zones.
 *
 * ```
 * 144.   Units have the Inherent Ability to perform a Standard Move.
 * 144.2. Exhausting the Unit is the Cost for this action.
 * 144.4. The Destinations where Units can Move to with their Standard Move are restricted:
 * 448.   Moving is a Limited Action.
 * 448.3. Moving is instantaneous.
 * 455.   When a Move action is complete, perform a Cleanup.
 * ```
 *
 * <a id="pas-la-chain"></a>
 * ## Il ne touche jamais la Chain, et la règle le dit deux fois
 *
 * « *Moving is instantaneous* » (448.3), « *There is no state for Permanents between locations* »
 * (448.3.a), « *Moving does not use the Chain, nor is it able to be Reacted to* » (448.3.c). Un
 * Move n'a donc **pas de FEPR** : pas de Pending Item, pas de fenêtre de Reactions, pas de
 * résolution. C'est ce qui en fait un pas et un seul, et ce qui rend le critère de découpe de la
 * task-02 trivial ici — *un pas se termine là où une fenêtre d'opportunité s'ouvre*, et celle-ci
 * ne s'ouvre qu'au Cleanup qui suit, quand la 323.12 fait commencer un Combat.
 *
 * <a id="tout-arrive-au-cleanup"></a>
 * ## Tout ce qui compte arrive APRÈS, au Cleanup
 *
 * Cette classe ne fait que quatre choses — épuiser, déplacer, appliquer Contested, **crier** — puis
 * appelle la 455. Le reste du jeu de position est **constaté** par le Cleanup qui suit, et c'est la
 * répartition du règlement, pas une paresse : le staging d'un Showdown (323.7) ou d'un Combat
 * (323.8), le retrait d'un Contested devenu sans objet (323.10), la perte de contrôle d'un
 * Battlefield vidé (323.5) sont tous des **constats**, et le point fixe de la 322 les enchaîne
 * jusqu'à ce que le plateau soit cohérent. Un Move qui les ferait lui-même les ferait une fois
 * pour son propre battlefield, là où le Cleanup les fait pour tous.
 *
 * <a id="le-cri"></a>
 * ## Ce qu'il fait de plus depuis le 2026-08-25 : il CRIE (455, task-37)
 *
 * `GameEvent::MoveCompleted` part de `perform()`, après le déplacement et **avant** le Cleanup —
 * l'ordre de la 455 lue dans le sens où elle est écrite. C'est le neuvième émetteur du moteur, et
 * il ferme le **cas 2** de `EventProducer` `#grain` : `move_completed` en était l'unique porteur,
 * donc le Standard Move d'une unité qui écoute son propre Move n'est plus retenu.
 *
 * `Traveling Merchant` (ogn-185-298) — « *When I move, discard 1, then draw 1* », la carte qui a
 * fait naître la doctrine du grain en partie 95 — **bouge**. Le détail du cri et de sa place est sur
 * `GameEvent::MoveCompleted` `#avant-le-cleanup`.
 *
 * **Elle ne défausse ni ne pioche pour autant, et il faut le lire une fois** : le cri part, et
 * **aucune capacité du corpus ne l'entend**. Les 44 écoutantes de `move_completed` sont toutes
 * refusées à la compilation — 41 sur la forme NICHÉE de leur `reference.role`, que ce compilateur ne
 * lit pas, et le marchand en plus sur son effet `cost_gated`. C'est un émetteur écrit et **sans
 * auditeur**, exactement comme `became_mighty` depuis la task-25, et les deux murs sont chiffrés
 * dans `.agent/mesures.md#move-completed-sans-auditeur`.
 *
 * <a id="pas-le-type"></a>
 * ## Il ne vérifie PAS que la carte est une Unit, et c'est une frontière, pas un trou
 *
 * La 144 donne le Standard Move aux **Units** et à elles seules — une rune de la Base n'en a pas,
 * un Gear non plus (148.1.a.1 le range à la Base « *unless an effect specifies otherwise* »). Or
 * « cette carte est-elle une unité » est une classification du **corpus** (140), et `Game/` ne lit
 * jamais de base de données : c'est la même frontière que le Total Cost (`CardCost` `#source`) et
 * que le `ChainItemKind` que `PlayCard` reçoit tout fait.
 *
 * Le garde vit donc une couche plus haut, dans `RiftboundMoveView`, qui demande le type
 * positivement. **Ce n'est pas théorique** : le premier jet du scénario rejouable a fait marcher
 * une rune sur un battlefield, parce que son chemin n'a pas de base et n'était donc protégé par
 * rien. Un appelant qui court sans corpus doit nommer l'unité qu'il bouge, exactement comme il
 * déclare un Might (`DeclaredCharacteristics`, lu par le `LayersResolver`).
 *
 * <a id="ecarte"></a>
 * ## Écarté nommément
 *
 * - ~~**144.3 — le Move simultané de plusieurs Units.**~~ — **écrit (task-232, ⚖️ n°1 en A)**, et l'entrée disait vrai :
 *   ce qui manquait était un identifiant d'action portant plusieurs instances (`moves:` de `RiftboundTurnActions`),
 *   pas une règle. Voir `#le-move-simultane`. Ce qu'il avait coûté depuis la task-02 : `Seraphine, Inspiring` (trois
 *   unités épuisées en un acte, 144.3.c), l'option groupée moins chère de `Gravity Field` (une taxe pour l'action
 *   entière) et `Mageseeker Investigator` (« *for each unit beyond the first* »). **Ce qui reste écarté** : seul le
 *   groupe MAXIMAL par destination est offert (un sous-groupe se compose par des Moves seuls), le CPU ne le choisit
 *   jamais (aucune politique ne nomme `MainPhaseActionKind::MoveGroup`, ADR 0065), et l'écran ne sait pas encore
 *   sélectionner plusieurs unités (`plateau.md`) ;
 * - **204.4.b — la couverture d'un Move payé ne suit que le FAIT de ce Move** (task-229,
 *   `#un-paiement-par-cause`) : un déclencheur sur un autre fait que ce Move a provoqué (« *When I
 *   attack* », `Jarvan IV, Royal Heir`, après le Move qui a ouvert le Combat) ne voit pas le paiement
 *   et repaie la taxe — plus cher que la carte. Ce qui le débloquerait est une couverture portée par
 *   la cause du Combat, que ni le fait d'attaque ni le Showdown ne notent ;
 * - ~~**144.4.c — Ganking**~~ — **écrit (task-28, tranche 1, 2026-08-25)**, et l'entrée disait
 *   vrai : ce qui manquait était le mot-clef compilé, rien d'autre. `destinations()` l'offre
 *   désormais quand `KeywordsResolver::has()` répond oui — imprimé (26 cartes du corpus) ou accordé
 *   par la couche Ability (810.2 : les deux sont la même permission). Voir `#ganking` ;
 * - **449.2.a / 449.2.b / 451.2 — les Invalid Destinations des modes à plus de deux joueurs.**
 *   Hors périmètre par `GameMode` : en Duel, « deux autres joueurs » n'existe pas. Ce n'est pas un
 *   oubli mais une condition vide, et `GameMode::Duel1v1` est ce qui la garde vide ;
 * - **456-460 — les Recalls.** Un Recall n'est **pas** un Move (458) et arrive par un Cleanup
 *   (323.6, 459.1) ou par le Combat (468.1.a.2), jamais par cette classe.
 */
final class StandardMove
{
    public function __construct(
        private readonly Cleanup $cleanup,
        private readonly KeywordsResolver $keywords,
        // 054.1 / 363 — les passives qui RETIRENT la Base de la liste de la 144.4. Elles sont lues
        // ici et pas dans un `ActiveEffect` : une passive se relit du plateau à chaque question
        // (`PermissionRestrictions` `#rien-nest-stocke`), donc une source qui meurt rend la case
        // sans qu'aucun chemin ait à retirer quoi que ce soit.
        private readonly PermissionRestrictions $restrictions,
        // 144.4 — et les passives qui AJOUTENT une case à cette même liste : « *Units can move here
        // from anywhere* » (`Baron Pit`, unl-t01). Elles se lisent ici pour la raison que la
        // 810.1.c.1 donne d'une permission de mot-clef — accords et restrictions parlent de la
        // liste de la 144.4, donc ils se lisent au même endroit.
        private readonly PermissionGrants $grants,
        // 452 / 830.1.b.2 (task-222) — un gear `[Deploy]` déplacé par un effet ne conteste rien : la 452 parle « *of the
        // Unit or Units that moved* ». `null` : la lecture d'avant, un plateau monté à la main.
        private readonly ?PrintedCharacteristics $printed = null,
        // 204.4 (task-229) — les coûts APPLIQUÉS au Move (`#la-taxe`). `null` : aucun Move n'est taxé, la lecture d'un
        // plateau monté à la main.
        private readonly ?AppliedMoveCosts $taxes = null,
    ) {
    }

    /**
     * 144.1 — le Standard Move est-il légalement timé pour ce siège **en ce moment** ?
     *
     * ```
     * 144.1.a. This action can be done any time during a player's Main Phase.
     * 144.1.b. This action cannot be performed during a Closed State.
     * 144.1.c. This action cannot be performed during a Showdown or Combat.
     * ```
     *
     * Les trois conditions se lisent d'un état et d'une phase, donc `TurnState::NeutralOpen` en dit
     * exactement deux (309.2 pour l'Open, 308.2 pour le Neutral) et la troisième est la phase. La
     * 144.1.c est **déjà** couverte par le Neutral et le restera : la 308.1 fait d'un Showdown ou
     * d'un Combat en cours un Showdown State, donc les deux formulations ne peuvent pas diverger.
     */
    public function isLegallyTimed(Boardgame $game, int $seatIndex): bool
    {
        return $game->currentPhase() === Phase::Main
            && $game->turnPlayerIndex() === $seatIndex
            && $game->mainPhaseIsOpen()
            && $game->turnState()->isNeutral()
            && !$game->turnState()->isClosed();
    }

    /**
     * **144.4** — où cette unité peut aller, dans l'ordre stable que l'énumération d'actions lit.
     *
     * ```
     * 144.4.a.   Units may move from their Base to a Battlefield.
     * 144.4.b.   Units may move from a Battlefield to their Base.
     * 144.4.c.1. Units with Ganking may use their Standard Move to Move from Battlefield to
     *            Battlefield.
     * ```
     *
     * **Une liste vide n'est pas une erreur** : une unité épuisée n'a pas de quoi payer la 144.2 et
     * n'a donc aucune destination, ce qui est la façon dont le coût se lit ici plutôt qu'un refus
     * de plus. `origin()` répond `null` pour une carte qui n'est ni à une Base ni à un
     * Battlefield — une unité sur la Chain, au Trash — et le Move ne la concerne pas.
     *
     * @return list<PlayLocation>
     */
    public function destinations(Boardgame $game, int $seatIndex, CardInstance $unit): array
    {
        return $this->affordable($game, $seatIndex, $this->reachable($game, $seatIndex, $unit));
    }

    /**
     * **144.4 avant la taxe** — les destinations de cette unité, sans demander si le Rune Pool couvre un coût appliqué :
     * le prix d'un Move SIMULTANÉ (144.3) ne se lit qu'avec le nombre d'unités du groupe (`#le-move-simultane`), donc
     * l'affordabilité se demande à l'action et non à l'unité. {@see self::destinations()} y ajoute celle d'un Move seul.
     *
     * @return list<PlayLocation>
     */
    private function reachable(Boardgame $game, int $seatIndex, CardInstance $unit): array
    {
        // 144.1 — le moment fait partie de la question, et il est demandé ICI plutôt que seulement
        // chez l'appelant : `RiftboundMoveView` le demande aussi, mais pour s'épargner une requête
        // de corpus. Deux gardes dont une seule serait la règle laisserait un troisième appelant
        // offrir un Move en pleine Draw Phase sans qu'aucun test ne le voie.
        if (!$this->isLegallyTimed($game, $seatIndex)) {
            return [];
        }

        if ($unit->isExhausted() || $unit->controllerIndex() !== $seatIndex) {
            return [];
        }

        // <a id="la-restriction"></a>
        // 144 — « *They can't move it this turn* » (`Vex, Apathetic`). C'est le MIROIR de
        // `gankingDestinations()` plus bas, et la 810.1.c.1 dit pourquoi les deux se lisent ici et
        // nulle part ailleurs : « *It does not restrict or remove options from the Unit's Standard
        // Move* » — les deux parlent de CETTE liste. Un Move par EFFET (451) n'est pas concerné, la
        // carte disant « ***they*** can't move it » : `destinationsByInstruction()` ne lit donc pas
        // cette restriction, et `#pas-la-144-4` porte déjà le reste du raisonnement.
        //
        // La liste rendue VIDE est ce qui retire le geste de l'offre : une unité interdite de Move
        // n'a aucun `move:`, absent et jamais grisé — « *un geste sans verdict est absent* »
        // (`.agent/routing.md`), la stance de l'épuisement une ligne plus haut.
        if ($this->isForbiddenToMove($game, $unit)) {
            return [];
        }

        $origin = $this->origin($game, $unit);
        if ($origin === null) {
            return [];
        }

        // 144.4.b — d'un Battlefield vers sa Base, **plus** les autres Battlefields si l'unité a
        // Ganking (144.4.c.1). L'ordre place la Base en premier et il compte : c'est celui dans
        // lequel les actions sont énumérées, donc celui que « la première offerte » désigne du côté
        // des politiques CPU (`FirstPlayThenFirstMovePolicy` `#aveu`). Ganking n'y **ajoute** que
        // des destinations, ce que la 810.1.c.1 garantit en toutes lettres — « *It does not restrict
        // or remove options from the Unit's Standard Move.* »
        if (!$origin->isBase()) {
            $ganking = $this->mergeDestinations(
                $this->gankingDestinations($game, $seatIndex, $unit, $origin),
                $this->openedDestinations($game, $unit, $origin),
            );

            // 054.1 — « *Can't beats Can* » : « *Units can't move to base* » (`Minotaur Reckoner`)
            // et « *Units can't move from here to base* » (`Vilemaw's Lair`, que la 359.3.e.6 cite)
            // retirent la Base de la liste, et RIEN d'autre — une unité interdite de rentrer garde
            // ses destinations de Ganking. La liste vide qui en résulte parfois retire le geste de
            // l'offre, comme pour une unité interdite de Move (`#interdite-de-base`).
            return $this->forbiddenToBase($game, $unit) ? $ganking : [PlayLocation::base(), ...$ganking];
        }

        // 144.4.a — de sa Base vers n'importe quel Battlefield. Une case ouverte par `Baron Pit`
        // n'ajoute donc RIEN ici : elles y sont déjà toutes, et « *from anywhere* » ne retire
        // aucune origine (`#ouverte`).
        $destinations = [];
        foreach ($game->battlefields() as $index => $battlefield) {
            if ($this->isValidDestination($game, $seatIndex, $battlefield)) {
                $destinations[] = PlayLocation::battlefield($index);
            }
        }

        return $destinations;
    }

    /**
     * <a id="le-move-simultane"></a>
     * **144.3 — le Standard Move SIMULTANÉ de plusieurs unités** (task-232, ⚖️ n°1 en A), offert par destination.
     *
     * ```
     * 144.3.   Players may perform multiple Units' standard move simultaneously. This is treated as one game action
     *          performed on multiple Units.
     * 144.3.a. When a Move like this is declared by a player, the units' Destination must be the same.
     * 144.3.b. When a Move like this is declared by a player, the Origins do not need to be the same.
     * 144.3.c. The Costs of Exhausting the Units are also paid Simultaneously.
     * ```
     *
     * Pour chaque destination (144.3.a), le groupe de TOUTES les unités prêtes de ce siège qui peuvent y aller par leur
     * propre Standard Move (144.4), d'où qu'elles partent (144.3.b), s'il en compte au moins deux et si le Rune Pool
     * couvre la taxe de l'action entière (`AppliedMoveCosts` `#un-move-groupe` : `Gravity Field` une fois, `Mageseeker
     * Investigator` par unité au-delà de la première). **Seul le groupe MAXIMAL est offert** : un sous-groupe se compose
     * en déplaçant d'abord, par un Move seul, les unités qu'on ne veut pas emmener — moins que la règle, jamais faux,
     * et une offre qui énumérerait les 2^n sous-ensembles noierait la liste d'actions (nommé, `#ecarte`).
     *
     * @param list<CardInstance> $units les unités du siège, dans l'ordre de l'offre
     *
     * @return list<array{destination: PlayLocation, units: list<CardInstance>, tax: CardCost|null}>
     */
    public function simultaneous(Boardgame $game, int $seatIndex, array $units): array
    {
        $groups = [];

        foreach ($units as $unit) {
            foreach ($this->reachable($game, $seatIndex, $unit) as $destination) {
                $groups[$destination->id()] ??= ['destination' => $destination, 'units' => []];
                $groups[$destination->id()]['units'][] = $unit;
            }
        }

        $offered = [];

        foreach ($groups as $group) {
            if (count($group['units']) < 2) {
                continue;
            }

            $tax = $this->taxOf($game, $seatIndex, $group['destination'], count($group['units']));

            if ($tax === null || $this->covers($game, $seatIndex, $tax)) {
                $offered[] = [...$group, 'tax' => $tax];
            }
        }

        return $offered;
    }

    /**
     * **144.3 — effectue le Move SIMULTANÉ** (`#le-move-simultane`) : UNE Game Action — les épuisements payés ensemble
     * en un acte (144.3.c, `Exhaust` `#un-acte`), la taxe de l'action une fois (204.4.b), puis chaque unité arrive
     * (449, 452), crie son `move_completed` (455), et UN Cleanup suit (455, 319.8).
     *
     * @param list<string> $instanceIds
     *
     * @return list<string> les instanceId déplacés, dans l'ordre donné
     *
     * @throws TurnRuleViolationException
     */
    public function performSimultaneous(Boardgame $game, int $seatIndex, array $instanceIds, PlayLocation $destination): array
    {
        if (!$this->isLegallyTimed($game, $seatIndex)) {
            throw new TurnRuleViolationException(
                sprintf('Seat %d cannot perform a Standard Move right now.', $seatIndex),
                '144.1',
                RefusalCode::WrongTurnPosition,
            );
        }

        $units = [];

        foreach (array_values(array_unique($instanceIds)) as $instanceId) {
            $unit = $game->findCard($instanceId);

            // 144.3.a — une destination commune : chaque unité doit pouvoir y aller par son propre Standard Move.
            if ($unit === null || !$this->offers($this->reachable($game, $seatIndex, $unit), $destination)) {
                throw new TurnRuleViolationException(
                    sprintf('"%s" cannot join a simultaneous Move to "%s".', $instanceId, $destination->id()),
                    '144.3.a',
                    RefusalCode::IllegalLocation,
                );
            }

            $units[] = $unit;
        }

        if (count($units) < 2) {
            throw new TurnRuleViolationException('Rule 144.3: a simultaneous Move is performed on multiple Units.', '144.3', RefusalCode::ActionNotOffered);
        }

        $tax = $this->taxOf($game, $seatIndex, $destination, count($units));

        if ($tax !== null && !$this->covers($game, $seatIndex, $tax)) {
            throw new TurnRuleViolationException('Rule 204.4.c: the Applied Cost of this Move is not paid.', '204.4.c', RefusalCode::ActionNotOffered);
        }

        // 144.3.c — les Coûts d'épuisement payés SIMULTANÉMENT : un acte, compté sur son dernier cri (370.1.a.2).
        Exhaust::act($game, $units);

        if ($tax !== null) {
            $this->pay($game, $seatIndex, $tax);
        }

        foreach ($units as $unit) {
            $this->arrive($game, $seatIndex, $unit, $destination, paidAt: $tax === null ? null : $destination->id());
        }

        // 455 / 319.8 — UNE action, UN Cleanup (`#tout-arrive-au-cleanup`).
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::MoveCompleted);

        return array_map(static fn (CardInstance $unit): string => $unit->instanceId, $units);
    }

    /**
     * <a id="la-taxe"></a>
     * **204.4.c — une destination TAXÉE n'est offerte que si le pool du siège couvre la taxe** (task-229, `Gravity
     * Field`) : la lecture de la 144.2 (`#ecarte`, « *le coût se lit comme une absence d'offre* ») appliquée au coût
     * appliqué. Le budget est le Rune Pool, jamais les sources : le siège tape ses runes AVANT de déclarer
     * (445.2.c, `RiftboundDiscretionaryAction` `#tape-puis-pose`), et une destination absente n'est pas un refus mais
     * un geste de plus à faire avant. Le contrôleur de la source n'est taxé par rien (`AppliedMoveCosts` `#le-payeur`).
     *
     * @param list<PlayLocation> $destinations
     *
     * @return list<PlayLocation>
     */
    private function affordable(Boardgame $game, int $seatIndex, array $destinations): array
    {
        return array_values(array_filter(
            $destinations,
            fn (PlayLocation $destination): bool => ($tax = $this->taxOf($game, $seatIndex, $destination)) === null
                || $this->covers($game, $seatIndex, $tax),
        ));
    }

    /**
     * 204.4 — la taxe que `$seatIndex` doit pour déplacer `$units` unités vers `$destination` en une action, ou `null`
     * (`#la-taxe`, `AppliedMoveCosts` `#un-move-groupe`).
     */
    public function taxOf(Boardgame $game, int $seatIndex, PlayLocation $destination, int $units = 1): ?CardCost
    {
        return $this->taxes?->taxOn($game, $seatIndex, $destination, $units)['cost'] ?? null;
    }

    /** 445.1 — le Rune Pool de ce siège couvre-t-il MAINTENANT ce coût ? */
    private function covers(Boardgame $game, int $seatIndex, CardCost $cost): bool
    {
        $player = $game->player($seatIndex);
        $for = Payable::other($game->showdown() !== null);

        return $cost->coveredBy($player->spendableEnergy($for), $player->spendablePower($for));
    }

    /** 445.1 / 204.4.b — retirer la taxe du Rune Pool du payeur. */
    private function pay(Boardgame $game, int $seatIndex, CardCost $cost): void
    {
        (new RunePoolPayment())->spend($game->player($seatIndex), $cost, Payable::other($game->showdown() !== null));
    }

    /**
     * <a id="ouverte"></a>
     * **144.4 — les Battlefields qu'une PASSIVE ouvre depuis n'importe quelle origine.**
     *
     * ```
     * 144.4.c.1. Units with Ganking may use their Standard Move to Move from Battlefield to
     *            Battlefield.
     * 810.1.c.1. [Ganking] … It does not restrict or remove options from the Unit's Standard Move.
     * ```
     *
     * C'est la **quatrième** source de destinations, après la Base (144.4.b), les Battlefields
     * depuis la Base (144.4.a) et `[Ganking]` (144.4.c.1) — et la seule que la carte du **LIEU**
     * porte plutôt que l'unité : « *Units can move here from anywhere* » (`Baron Pit`, unl-t01),
     * donc le « *here* » est la Location de la SOURCE, c'est-à-dire la destination demandée
     * ({@see GrantedPermission::impliesSourceLocation()}).
     *
     * **Elle n'est appelée que depuis un Battlefield**, et c'est une économie de règle et non un
     * oubli : depuis la Base, la 144.4.a offre déjà tous les Battlefields.
     *
     * **Elle n'accorde le droit qu'à des unités que l'accord vise** — `Baron Pit` dit « *Units* »
     * sans camp, donc le prédicat est celui de `PassiveGrant` et jamais un `true` implicite.
     *
     * <a id="pas-de-producteur"></a>
     * **Son producteur est `Baron Nashor`** (task-184, schéma 1.81) : `Baron Pit` est un **Battlefield
     * token** (unl-t01) que la 487.4 interdit à la mise en place, et que l'entrée de Baron AJOUTE en
     * partie (`PlayCard` `#le-lieu-ajoute`, `Boardgame` `#un-lieu-ajoute`).
     *
     * @return list<PlayLocation>
     */
    private function openedDestinations(Boardgame $game, CardInstance $unit, PlayLocation $origin): array
    {
        $destinations = [];

        foreach ($game->battlefields() as $index => $battlefield) {
            if ($index === $origin->battlefieldIndex) {
                continue;
            }

            $atSourceLocation = ZoneId::Battlefield->value.':'.$index;

            if ($this->grants->grants($game, $unit, GrantedPermission::MoveHereFromAnywhere, $atSourceLocation)) {
                $destinations[] = PlayLocation::battlefield($index);
            }
        }

        return $destinations;
    }

    /**
     * L'union de deux listes de destinations, dédoublonnée **par identifiant** : `[Ganking]` et
     * une case ouverte se recoupent sans s'inclure, et une destination offerte deux fois
     * produirait deux actions au même identifiant — donc une ligne de journal en double sur un
     * `alternatives` qui compte ce parmi quoi le siège a choisi.
     *
     * @param list<PlayLocation> $first
     * @param list<PlayLocation> $second
     *
     * @return list<PlayLocation>
     */
    private function mergeDestinations(array $first, array $second): array
    {
        $merged = $first;

        foreach ($second as $location) {
            foreach ($merged as $known) {
                if ($known->id() === $location->id()) {
                    continue 2;
                }
            }

            $merged[] = $location;
        }

        return $merged;
    }

    /**
     * Effectue le Move : le coût (144.2), le déplacement (449), Contested (452), le Cleanup (455).
     *
     * L'ordre est celui du règlement et il compte à un endroit : **Contested s'applique après le
     * déplacement**, parce que la 190.3.a le conditionne à la présence (« *when a Unit … Moves or
     * otherwise becomes present there* »). L'inverse contesterait un battlefield au nom d'une unité
     * qui n'y est pas encore.
     *
     * @return list<string> les instanceId déplacés — un seul ici, plusieurs pour le Move simultané
     *                      (`#le-move-simultane`, 144.3), la forme qu'un journal porte sans changer. **Un gear porté par
     *                      la 719.3.a n'y figure PAS** : il change de Location sans avoir fait de
     *                      Move — la 718.5.c dit qu'il « *cannot be moved separately* » et la
     *                      435.4.a rappelle qu'un changement de location d'attache « *is not a
     *                      Move* ». L'y ajouter ferait crier `move_completed` pour lui (455) et
     *                      déclencherait une capacité que personne n'a bougée
     *
     * @throws TurnRuleViolationException
     */
    public function perform(
        Boardgame $game,
        int $seatIndex,
        string $instanceId,
        PlayLocation $destination,
    ): array {
        if (!$this->isLegallyTimed($game, $seatIndex)) {
            throw new TurnRuleViolationException(
                sprintf('Seat %d cannot perform a Standard Move right now.', $seatIndex),
                '144.1',
                RefusalCode::WrongTurnPosition,
            );
        }

        $unit = $game->findCard($instanceId);
        if ($unit === null || $this->origin($game, $unit) === null) {
            throw new TurnRuleViolationException(
                sprintf('"%s" is not a Permanent on the Board, so nothing can Move it.', $instanceId),
                '448.1',
                RefusalCode::CardNotOnBoard,
            );
        }

        if (!$this->offers($this->destinations($game, $seatIndex, $unit), $destination)) {
            throw new TurnRuleViolationException(
                sprintf('"%s" is not a valid Destination for this Standard Move.', $destination->id()),
                '144.4',
                RefusalCode::IllegalLocation,
            );
        }

        // 144.2 — le Coût, payé avant le déplacement comme tout coût (445). **C'est la SEULE ligne
        // que `byInstruction()` ne partage pas** : la 421.3.a en fait le coût du geste
        // DISCRÉTIONNAIRE, et un Move causé par un effet (421.2.a, 451) n'en a aucun.
        // 415.3.a (task-211) — un coût d'Exhaust, crié par le point de passage ({@see Exhaust}).
        Exhaust::apply($game, $unit);

        // 204.4.b (task-229) — la taxe se paie PENDANT la Game Action, hors Chain : `destinations()` ne l'a offerte que
        // si le pool la couvre (`#la-taxe`), donc le paiement ne peut pas manquer ici.
        $tax = $this->taxOf($game, $seatIndex, $destination);

        if ($tax !== null) {
            $this->pay($game, $seatIndex, $tax);
        }

        return $this->complete($game, $seatIndex, $unit, $destination, paidAt: $tax === null ? null : $destination->id());
    }

    /**
     * **451 — le Move causé par un SORT, une CAPACITÉ ou un EFFET** (task-53).
     *
     * ```
     * 421.2.a. Players may only move Game Objects when instructed to do so by Game Effects or costs.
     * 421.3.   The Standard Move inherent to Units is a Discretionary Action.
     * 421.3.a. The Cost is Exhausting one or more Units.
     * 451.     Spells, Abilities, or other effects may cause a Move to occur.
     * 451.1.   The source of the Move will provide details on any restrictions on legality for
     *          Destination.
     * ```
     *
     * <a id="la-meme-machinerie"></a>
     * ## La MÊME machinerie, jamais une seconde (⚖️ n°1 de la task-53)
     *
     * Contested (452), le Showdown et le Combat que la garnison déclenche (453-454), le Cleanup
     * (455), les attachés qui suivent (719.3.a) et le cri `move_completed` sont **gratuits** ici :
     * les deux appelants passent par `complete()`, donc aucun d'eux ne peut en perdre un en
     * silence. Une seconde implémentation les aurait perdus **un par un** — c'est le motif qui a
     * déjà fait partager `Kill` entre ses deux causes (429.1.a, `#deux-appelants`).
     *
     * <a id="trois-gardes-contournees"></a>
     * ## Ce qui DIFFÈRE est la permission, et chaque garde contournée se nomme par sa règle
     *
     * | Garde de `perform()` | Règle | Pourquoi elle ne s'applique pas ici |
     * |---|---|---|
     * | `isLegallyTimed()` | **144.1** | elle borne *le Standard Move*, une Discretionary Action (421.3). Un effet résout où il résout — un Attack Trigger vit dans un Combat, que la 144.1.c interdit |
     * | `setExhausted(true)` | **144.2 / 421.3.a** | c'est le **coût** du geste discrétionnaire. La 451 n'en écrit aucun, donc en imposer un ferait payer une carte pour ce que son texte donne |
     * | `offers(destinations())` | **144.4** | « *The Destinations where Units can Move to **with their Standard Move*** ». La 451.1 dit l'inverse : « *the SOURCE of the Move will provide details* » — c'est l'instruction qui borne, pas la liste |
     *
     * **Les DEUX restrictions qui valent pour tous les Moves sont vides en Duel**, et c'est mesuré
     * plutôt que supposé : la 449.2.a, la 449.2.b et la 451.2 parlent toutes de « *2 other players*
     * » ou de coéquipiers, que `GameMode::Duel1v1` ne produit jamais. `isValidDestination()` le dit
     * déjà pour le Standard Move (« *une condition vide plutôt qu'un contrôle manquant* »), et la
     * 449.2.c — qui ferait **Recaller** un Move impossible — n'a donc aucun occupant non plus.
     *
     * **L'ORIGINE est vérifiée, elle** (448.1) : ce qui n'est sur aucune Location du Board n'a rien
     * à déplacer, et la 359.3.e.2 traite une cible qui a changé de zone comme une instruction qu'on
     * ne peut pas suivre. C'est un `false` rendu et jamais une levée — l'appelant est une
     * résolution, pas un joueur.
     *
     * @return bool `false` quand la carte n'est sur aucune Location du Board (448.1)
     */
    /**
     * <a id="ou-un-effet-peut-lenvoyer"></a>
     * **448.1 / 451.1 — les Locations qu'un Move PAR EFFET peut viser**, quand la carte n'en écrit
     * aucune.
     *
     * ```
     * 448.1. A Permanent changing its position from any space on the Board to another space on the
     *        Board is a Move …
     * 451.1. The source of the Move will provide details on any restrictions on legality for
     *        Destination.
     * ```
     *
     * <a id="pas-la-144-4"></a>
     * ## Pourquoi ce n'est PAS `destinations()`, et pourquoi ce serait faux de le réemployer
     *
     * `destinations()` porte la **144.4**, qui écrit « *The Destinations where Units can Move to
     * **with their Standard Move*** » : c'est la liste d'une Discretionary Action, bornée par son
     * moment (144.1), son coût (144.2), et par `[Ganking]` pour aller d'un Battlefield à un autre
     * (144.4.c.1). Rien de tout ça ne borne un Move par effet — c'est le tableau
     * `#trois-gardes-contournees` de `byInstruction()`, appliqué à la liste plutôt qu'au geste.
     *
     * Ce qui reste est la **448.1** lue à la lettre : « *from any space on the Board to another* ».
     * Donc la Base du contrôleur et **chaque** Battlefield, moins l'origine — Battlefield vers
     * Battlefield compris et **sans** `[Ganking]`, la 810.1.c.1 ne parlant que du Standard Move.
     *
     * **Les deux bornes qui vaudraient pour tous les Moves sont VIDES en Duel** et le restent ici :
     * la 449.2.a, la 449.2.b et la 451.2 parlent de « *2 other players* » ou de coéquipiers, que
     * `GameMode::Duel1v1` ne produit jamais. `isValidDestination()` les porte déjà, et il est
     * appelé ici pour que le jour où un Mode en ouvre une, les deux listes l'héritent ensemble.
     *
     * **La question a donc TOUJOURS au moins deux réponses en Duel** — depuis la Base, les deux
     * Battlefields ; depuis un Battlefield, la Base et l'autre —, ce qui fait qu'aucune
     * destination n'est jamais tranchée d'office. La liste vide reste possible et n'est pas une
     * erreur : une carte qui n'est sur aucune Location du Board (448.1) n'a rien à déplacer, ce
     * que la 359.3.e.5 laisse simplement tomber.
     *
     * **L'ordre place la Base en premier**, celui de `destinations()` mot pour mot : c'est celui
     * dans lequel les cases sont offertes, donc celui que « la première offerte » désigne du côté
     * des politiques CPU (`FirstLocationPolicy` `#aveu`).
     *
     * @return list<PlayLocation>
     */
    public function destinationsByInstruction(Boardgame $game, CardInstance $unit): array
    {
        $origin = $this->origin($game, $unit);

        if ($origin === null) {
            return [];
        }

        $seatIndex = $unit->controllerIndex();

        // <a id="la-base-par-effet"></a>
        // 359.3.e.6 — ET ici AUSSI, à la différence de la `permission: move` de la task-76 : le
        // règlement donne l'exemple lui-même sur `Vilemaw's Lair` — « *A player plays Ride the Wind
        // choosing to move their unit at Vilemaw's Lair to base … the move instruction will be
        // ignored because Vilemaw's restriction makes the instruction impossible* ». Ce que la 76
        // ne lisait pas ici est une restriction posée sur le JOUEUR (« *THEY can't move it* »,
        // 421.2.a) ; celle-ci est posée sur l'objet et sur la DESTINATION, donc elle vaut pour tout
        // Move, discrétionnaire ou par effet.
        $destinations = $origin->isBase() || $this->forbiddenToBase($game, $unit)
            ? []
            : [PlayLocation::base()];

        foreach ($game->battlefields() as $index => $battlefield) {
            if ($index === $origin->battlefieldIndex()) {
                continue;
            }

            if ($this->isValidDestination($game, $seatIndex, $battlefield)) {
                $destinations[] = PlayLocation::battlefield($index);
            }
        }

        return $destinations;
    }

    public function byInstruction(
        Boardgame $game,
        CardInstance $unit,
        PlayLocation $destination,
        // <a id="la-base-dun-autre"></a>
        // 451.1 (task-169) — « *move an enemy gear to YOUR base* » (`Akshan, Mischievous`) : la Base
        // nommée est celle du siège de l'instruction, pas celle du contrôleur de l'objet ; `null`
        // garde la lecture de toujours (la Base du contrôleur, 141.1.a.1).
        ?int $baseSeat = null,
        // 204.4 (task-229) — le siège qui CAUSE ce Move (le contrôleur de la résolution), c'est-à-dire celui qui paie un
        // coût appliqué (`AppliedMoveCosts` `#le-payeur`) ; `null` : le contrôleur de l'objet, la lecture d'avant.
        ?int $causedBy = null,
        // `#un-paiement-par-cause` — le fait du déclencheur dont la résolution instruit ce Move, `null` hors déclencheur.
        ?EventFacts $cause = null,
    ): bool {
        if ($this->origin($game, $unit) === null) {
            return false;
        }

        $paidAt = $this->taxByInstruction($game, $unit, $destination, $causedBy ?? $unit->controllerIndex(), $cause);

        if ($paidAt === false) {
            return false;
        }

        // 189 / 383.4.a — le siège responsable du Move est le CONTRÔLEUR de l'objet déplacé, et
        // jamais celui de l'instruction : la 412.4 attribue un Game Action à qui le performe, et
        // c'est ce siège que Contested (452) et le cri (455) portent. Le PAYEUR d'une taxe, lui, est
        // celui qui cause (`AppliedMoveCosts` `#le-payeur`) : deux sièges, deux questions.
        $this->complete($game, $unit->controllerIndex(), $unit, $destination, $baseSeat, $paidAt);

        return true;
    }

    /**
     * <a id="la-taxe-par-effet"></a>
     * **204.4.b / 204.4.c — la taxe d'un Move par EFFET** (task-229, ⚖️ n°2 en B précisé : « *Ride the Wind : must
     * pay* »), le seul point d'entrée de toute instruction de Move (`#la-meme-machinerie`).
     *
     * | La décision du payeur ({@see \App\Plugin\Riftbound\Game\Replacement\ReplacementChoices}) | Ici |
     * |---|---|
     * | aucune taxe, ou couverte par la cause (`#un-paiement-par-cause`) | le Move a lieu |
     * | aucune décision | {@see ReplacementChoiceRequired} (`ReplacementSite::AppliedCost`) : le pas est abandonné, la question posée au payeur, le pas rejoué (`ReplacementChoices` `#rejouer-le-pas`) |
     * | `false` (refusé, ou rien ne pourrait payer) | le Move TOMBE (204.4.c) ; le reste du pas continue (359.3.e.6) |
     * | `true` | la taxe est retirée du pool (445.1) — et le Move tombe si le pool ne la couvre plus |
     *
     * <a id="un-paiement-par-cause"></a>
     * **Un paiement par CAUSE** (⚖️ n°2, Raulnet : « *c'est un seul must pay* ») : « *one or more units* » couvre ce
     * que la cause déplace, et le Move qu'instruit le DÉCLENCHEUR d'un Move payé vers ce même Battlefield est couvert
     * par ce paiement (`Fae Porter`) — la couverture voyage avec le fait du déclencheur (`EventFact`
     * `#la-taxe-payee`), et un Move couvert la transmet à son tour.
     *
     * @return string|false|null la Location payée (ou couverte), `null` sans taxe, `false` quand le Move tombe
     */
    private function taxByInstruction(
        Boardgame $game,
        CardInstance $unit,
        PlayLocation $destination,
        int $payer,
        ?EventFacts $cause,
    ): string|false|null {
        $tax = $this->taxes?->taxOn($game, $payer, $destination);

        if ($tax === null) {
            return null;
        }

        if ($cause?->appliedCostPaidAt() === $destination->id()) {
            return $destination->id();
        }

        $key = AppliedMoveCosts::decisionKey($unit, $destination);
        $decision = $game->replacementChoices()->consume($key);

        if ($decision === null) {
            throw new ReplacementChoiceRequired(
                $key,
                $payer,
                new ReplacementCost($tax['cost']),
                $tax['source']->instanceId,
                site: ReplacementSite::AppliedCost,
            );
        }

        if ($decision !== true || !$this->covers($game, $payer, $tax['cost'])) {
            return false;
        }

        $this->pay($game, $payer, $tax['cost']);

        return $destination->id();
    }

    /**
     * **449 → 452 → 455** — ce qu'un Move fait une fois qu'il est autorisé, quelle que soit sa
     * cause (`#la-meme-machinerie`).
     *
     * @return list<string> les instanceId déplacés — voir le `@return` de `perform()`
     */
    private function complete(
        Boardgame $game,
        int $seatIndex,
        CardInstance $unit,
        PlayLocation $destination,
        ?int $baseSeat = null,
        // 204.4.b (task-229) — la Location dont ce Move a payé (ou dont sa cause couvre) la taxe (`EventFact`
        // `#la-taxe-payee`), `null` sans taxe.
        ?string $paidAt = null,
    ): array {
        $moved = $this->arrive($game, $seatIndex, $unit, $destination, $baseSeat, $paidAt);

        // 455 / 319.8 — et c'est lui qui fait tout le reste (`#tout-arrive-au-cleanup`).
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::MoveCompleted);

        return $moved;
    }

    /**
     * **449 → 452 → le cri de la 455**, sans le Cleanup : ce qu'une unité fait en arrivant, que le Move soit seul
     * ({@see self::complete()}) ou simultané (`#le-move-simultane`, un seul Cleanup pour l'action entière).
     *
     * @return list<string>
     */
    private function arrive(
        Boardgame $game,
        int $seatIndex,
        CardInstance $unit,
        PlayLocation $destination,
        ?int $baseSeat = null,
        ?string $paidAt = null,
    ): array {
        // 421.1 — la Location QUITTÉE, lue avant que `relocate()` ne l'efface du plateau
        // (`EventFact` `#dou-part-le-move`). `null` pour une unité qui n'était à aucune Location,
        // ce que `origin()` a déjà refusé en amont : le fait reste alors sans charge utile.
        $from = $game->locationOf($unit->instanceId);
        $this->relocate($game, $unit, $destination, $baseSeat);
        // 359.3.e.14 (task-183) — « *at THAT battlefield* » relu au rang suivant de la même résolution
        // (`Isolate`, {@see \App\Plugin\Riftbound\Game\Effect\Condition\AtTheBoundLocation}) : la case
        // quittée est notée comme celle d'un Banish ({@see CardInstance} `#la-case-davant`).
        $unit->rememberBoardLocation($from);

        // 452 — « *The Destination becomes Contested if it is an Uncontested Battlefield not
        // controlled by the controller of the Unit or Units that moved.* » La 190.3.a.1 ajoute la
        // garde « pas déjà Contested », et les deux vivent dans `Battlefield::applyContested()`.
        $types = $this->printed?->cardTypesOf($unit) ?? [];

        if ($destination->battlefieldIndex !== null && (!in_array('gear', $types, true) || in_array('unit', $types, true))) {
            $game->battlefieldAt($destination->battlefieldIndex)->applyContested($seatIndex);
        }

        // 455 — « *When a Move action **is complete**, perform a Cleanup* ». Le Move s'achève ICI :
        // le coût est payé (144.2), l'unité est à sa Location (449), Contested est appliqué (452).
        // Le cri part donc AVANT le Cleanup et non après (`GameEvent::MoveCompleted`
        // `#avant-le-cleanup`) — il est ainsi le premier de la file, devant les `permanent_killed`
        // (808.1.d.2) et le `became_mighty` (709) que ce Cleanup-là peut ajouter, ce qui est l'ordre
        // dans lequel les capacités arriveront sur la Chain (383.3.d.1).
        //
        // Le siège porté est le **contrôleur** de l'unité (189) et le sujet est l'unité elle-même :
        // « *when I move* » a besoin de savoir laquelle (383.4.a). Un gear emporté par la 719.3.a
        // n'y figure pas — voir le `@return` ci-dessus.
        $game->emit(new EmittedEvent(
            GameEvent::MoveCompleted,
            $seatIndex,
            $unit->instanceId,
            facts: $this->movedFacts($from, $paidAt),
        ));

        return [$unit->instanceId];
    }

    /** 421.1 / 204.4.b — ce que le cri d'un Move note : d'où il part, et la taxe qu'il a payée. */
    private function movedFacts(?string $from, ?string $paidAt): EventFacts
    {
        $facts = $from === null ? EventFacts::none() : EventFacts::none()->with(EventFact::MovedFrom, $from);

        return $paidAt === null ? $facts : $facts->with(EventFact::AppliedCostPaid, $paidAt);
    }

    /**
     * <a id="interdite-de-move"></a>
     * **144** — un effet retire-t-il à cette unité le droit de faire un Standard Move ?
     *
     * Le premier lecteur de {@see RestrictedPermission}, et il est ici pour la raison que la
     * 810.1.c.1 donne en toutes lettres — « *It does not restrict or remove options from the Unit's
     * Standard Move* » : une permission et une restriction parlent de la **même** liste, donc elles
     * se lisent au même endroit. Les poser à deux endroits aurait fait deux réponses à tenir
     * d'accord, dont l'une deviendrait fausse en silence.
     *
     * ⚠️ **La LECTURE de l'effet a déménagé à la task-100** : trois sites lisent désormais
     * `ActiveEffect::$permission` (le Move, le ciblage, le contre), donc le `foreach` vit dans
     * {@see PermissionRestrictions} `#le-lecteur-unique-des-effets` et celui-ci le demande. Ce qui
     * ne bouge pas est la règle : c'est toujours ici, et nulle part ailleurs, que la liste de la
     * 144 se construit.
     *
     * **Un `ActiveEffect` et non un champ de `CardInstance`**, et ce n'est pas un rangement : ce que
     * la carte pose a une **durée** (« *this turn* »), donc il expire à la 317.2.c avec les autres
     * effets du tour. Le Stun qui l'accompagne, lui, tombe au **3d** de la 424.1.a.2 : deux durées
     * qui coïncident aujourd'hui et que deux règles distinctes gouvernent — les confondre ferait
     * tomber l'une avec l'autre le jour où une carte n'écrirait que l'une des deux.
     */
    /**
     * <a id="interdite-de-base"></a>
     * **054.1 — cette unité a-t-elle le droit de rentrer à sa Base ?**
     *
     * Les DEUX permissions du corpus disent la même interdiction à deux portées, et une seule
     * question suffit à les poser : `move_to_base` vise les unités où qu'elles soient
     * (`Minotaur Reckoner`, `Determined Sentry`), `move_from_here_to_base` celles qui sont à la
     * Location de la source (`Vilemaw's Lair`) — un « *here* » que l'identifiant porte et que
     * {@see PassivePermission::impliesSourceLocation()} traduit en clause de population.
     *
     * Elle ne retire que la **Base** : une unité interdite de rentrer peut encore aller ailleurs,
     * donc la 810.1.c.1 (« *does not restrict or remove options* ») reste vraie du Ganking.
     */
    private function forbiddenToBase(Boardgame $game, CardInstance $unit): bool
    {
        return $this->restrictions->forbid($game, $unit, PassivePermission::MoveToBase)
            || $this->restrictions->forbid($game, $unit, PassivePermission::MoveFromHereToBase);
    }

    /**
     * <a id="grisee-par-sa-restriction"></a>
     * **144 — la restriction est-elle le SEUL obstacle au Move de cette unité ?** (task-177, ⚖️ n°4)
     *
     * Le pendant de `RiftboundActivations::restrictedOn()` pour le Move : le moment est légal
     * (144.1), l'unité est à ce siège, prête et sur le Board — et « *They can't move it this turn* »
     * vide la liste. L'écran grise alors l'entrée « Déplacer » avec son motif au lieu de la taire ;
     * l'offre, elle, ne change pas d'une ligne (`destinations()` reste vide).
     */
    public function isRestricted(Boardgame $game, int $seatIndex, CardInstance $unit): bool
    {
        return $this->isLegallyTimed($game, $seatIndex)
            && !$unit->isExhausted()
            && $unit->controllerIndex() === $seatIndex
            && $this->isForbiddenToMove($game, $unit)
            && $this->origin($game, $unit) !== null;
    }

    private function isForbiddenToMove(Boardgame $game, CardInstance $unit): bool
    {
        return $this->restrictions->forbiddenByEffect($game, $unit->instanceId, RestrictedPermission::Move);
    }

    /**
     * **144.4.c.1 — les Battlefields qu'un `[Ganking]` ajoute**, et `[]` pour tous les autres.
     *
     * ```
     * 144.4.c.1. Units with Ganking may use their Standard Move to Move from Battlefield to
     *            Battlefield.
     * 810.1.b.   It is functionally short for "I may move to a battlefield from another
     *            battlefield with a standard move."
     * ```
     *
     * <a id="ganking"></a>
     * ## Trois choses que cette méthode fait exprès de ne pas faire
     *
     * - **elle ne demande pas si la carte est une Unit.** La 810.1.a met Ganking sur des Units, et
     *   ce moteur ne lit pas le type ici (`#pas-le-type`) : le garde vit dans `RiftboundMoveView`,
     *   qui n'offre un Move qu'à une unité. Le redemander ici aurait été une seconde lecture d'une
     *   classification de corpus, à l'endroit précis qui refuse d'en faire ;
     * - **elle n'exclut PAS l'origine par une garde**, elle la retire par une comparaison
     *   d'index. « *from another battlefield* » (810.1.b) : bouger vers l'endroit où l'on est déjà
     *   n'est pas un Move, et la 448.3.a (« *There is no state for Permanents between locations* »)
     *   ne laisse aucune place à un aller-retour sur place — qui coûterait un épuisement (144.2)
     *   pour rien ;
     * - **elle applique la 449.2 comme les autres**, par le même `isValidDestination()`. Ganking
     *   ajoute une **origine** légale, jamais une destination illégale : la 810.1.c.1 dit
     *   « *It does not restrict or remove options* », et l'inverse serait tout aussi faux — un
     *   mot-clef qui ferait sauter une restriction de destination dirait plus que la carte.
     *
     * @return list<PlayLocation>
     */
    private function gankingDestinations(
        Boardgame $game,
        int $seatIndex,
        CardInstance $unit,
        PlayLocation $origin,
    ): array {
        if (!$this->keywords->has($game, $unit, MoveKeyword::Ganking)) {
            return [];
        }

        $destinations = [];
        foreach ($game->battlefields() as $index => $battlefield) {
            if ($index !== $origin->battlefieldIndex && $this->isValidDestination($game, $seatIndex, $battlefield)) {
                $destinations[] = PlayLocation::battlefield($index);
            }
        }

        return $destinations;
    }

    /**
     * D'où part cette carte : sa Base, ou le Battlefield où elle se trouve — `null` si elle n'est
     * sur aucune des deux Locations de la 141.1.a.1.
     */
    public function origin(Boardgame $game, CardInstance $unit): ?PlayLocation
    {
        if ($game->player($unit->controllerIndex())->base->contains($unit->instanceId)) {
            return PlayLocation::base();
        }

        foreach ($game->battlefields() as $index => $battlefield) {
            if ($battlefield->units->contains($unit->instanceId)) {
                return PlayLocation::battlefield($index);
            }
        }

        return null;
    }

    /**
     * 449.2 — ce Battlefield est-il une Destination valide pour ce siège ?
     *
     * En Duel, **toutes** les restrictions de la 449.2 portent sur des modes à plus de deux joueurs
     * (449.2.a, 449.2.b) ou sur trois joueurs présents (451.2) : la réponse est donc toujours
     * `true`, et c'est une condition vide plutôt qu'un contrôle manquant. La méthode existe pour
     * que la 449.2 ait un site le jour où un `GameMode` en ouvre un — et pour que ce site soit
     * évident, plutôt qu'à retrouver dans une boucle.
     */
    private function isValidDestination(Boardgame $game, int $seatIndex, Battlefield $battlefield): bool
    {
        return $game->mode->playerCount() === 2;
    }

    /** @param list<PlayLocation> $destinations */
    private function offers(array $destinations, PlayLocation $wanted): bool
    {
        foreach ($destinations as $destination) {
            if ($destination->id() === $wanted->id()) {
                return true;
            }
        }

        return false;
    }

    /**
     * 448.3.a — « *There is no state for Permanents between locations.* » Le retrait et l'ajout
     * sont donc un seul geste, et surtout **pas** un passage par une zone intermédiaire.
     *
     * `CardInstance::moveTo()` n'efface aucun dégât ici, et c'est la 124.1 qui le veut : Base et
     * Battlefield sont toutes deux **sur le Board** (107.1, 107.2), donc l'objet ne franchit pas la
     * frontière qui en ferait un nouvel objet. Une unité blessée reste blessée en changeant de
     * Location — ce qui est exactement ce que la 460.1 réaffirme pour les Recalls.
     */
    private function relocate(Boardgame $game, CardInstance $unit, PlayLocation $destination, ?int $baseSeat = null): void
    {
        // 719.3.a — « *When the Top-Most Card changes locations, all Attached cards change
        // locations with it.* » La liste est prise AVANT le déplacement : `attachedTo()` retrouve
        // les attachés par leur lien et non par leur zone, mais les déplacer après avoir bougé le
        // porteur ferait dépendre l'ordre de la boucle de zones — un détail qui n'a pas à décider
        // d'un résultat. Voir `#719-3-a`.
        $carried = $game->attachedTo($unit->instanceId);

        foreach ([$unit, ...$carried] as $card) {
            $this->place($game, $card, $destination, $baseSeat ?? $unit->controllerIndex());
        }
    }

    /**
     * **449 / 719.3** — poser une carte à sa nouvelle Location, porteur comme attaché.
     *
     * <a id="719-3-a"></a>
     * ## Les attachés suivent, et deux choses les distinguent du porteur
     *
     * - **la zone du Battlefield reçoit les deux** (`$battlefield->units`), et c'est ce que la
     *   719.3 impose : « *A Top-Most Card and all cards Attached to it are at the same location.* »
     *   Un gear rangé ailleurs pendant que son unité marche aurait rompu la règle à chaque Move ;
     * - **la Base est celle du contrôleur du PORTEUR** et pas celle du gear. La 718.5.e est
     *   explicite — « *Attached cards may have different Controllers from their Top-Most card* » —
     *   et la 719.3 parle de **location**, pas de contrôle : renvoyer un gear adverse à sa propre
     *   Base le séparerait de l'unité à laquelle il reste attaché. Le contrôle, lui, ne bouge pas
     *   (718.5.f), et rien ici ne le touche.
     *
     * **L'attache elle-même survit sans qu'on la retienne** : Base et Battlefield sont toutes deux
     * des zones du Board, donc la condition de `CardInstance::moveTo()` (`#detache`) ne se
     * déclenche pas et le lien reste écrit. C'est le même mécanisme qui garde les dégâts et le
     * compteur de Buff d'une unité qui marche.
     */
    private function place(
        Boardgame $game,
        CardInstance $card,
        PlayLocation $destination,
        int $controllerIndex,
    ): void {
        $this->zoneHolding($game, $card)?->remove($card->instanceId);

        if ($destination->battlefieldIndex === null) {
            $card->moveTo(ZoneId::Base);
            $game->player($controllerIndex)->base->add($card);

            return;
        }

        $card->moveTo(ZoneId::Battlefield);
        $game->battlefieldAt($destination->battlefieldIndex)->units->add($card);
    }

    private function zoneHolding(Boardgame $game, CardInstance $unit): ?Zone
    {
        foreach ($game->allZones() as $zone) {
            if ($zone->contains($unit->instanceId)) {
                return $zone;
            }
        }

        return null;
    }
}
