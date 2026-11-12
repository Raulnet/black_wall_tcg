<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAudit;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseClass;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepGoal;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PointTempoReader;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;

/**
 * **Le balayage terminal, portes 1 et 2** (task E3/3.5) — guideline §7.1 : « *Le balayage terminal s'active quand
 * `N(s) ≤ 1` pour soi (porte 1) ou pour l'adversaire à son prochain tour (porte 2). Il est borné par le but […] et
 * par le budget du tour […], jamais par un nombre de nœuds, et répond trouvé ou non trouvé, jamais « interrompu »* »
 * (RFT-IA-007, `12-9-17` §8) ; ⚖️ E3-8. Côté arbitre : il lit le {@see Boardgame} et joue sur des COPIES, par
 * {@see RiftboundLookahead::step()} (`#un-pas-de-sequence`), l'extension d'un pas à une séquence (ADR 0103). Il
 * n'importe rien de `Scoring\` ni aucun poids (RFT-IA-005). **Amendé par l'ADR 0174** : le balayage déduplique ses
 * états (`#etats-distincts`), les deux portes bornent leur arbre par un seul but, le lieu où le siège qui agit peut
 * prendre son point (`#le-but`), et chaque décision a un budget de copies, jamais en temps mural
 * (`#budget-de-copies`).
 *
 * <a id="activation"></a>
 * ## L'activation, dite et jamais omise
 *
 * `N(s) = ⌈(Victory Score − s) / k⌉` ({@see PointTempoReader::turnsToVictory()}, `k` = les champs du mode). La porte
 * 1 ({@see Gate::ForcedWin}) s'active quand `N(siège) ≤ 1`, la porte 2 ({@see Gate::LossToPrevent}) quand
 * `N(adversaire) ≤ 1`. Sinon la réponse est `not_found` / `not_active`. Une autre porte est refusée : la 3 rejoue, la
 * 4 audite, aucune ne balaie ({@see Gate::sweepGoal()}).
 *
 * <a id="le-but"></a>
 * <a id="but-de-la-porte-2"></a>
 * ## Le but : seules les actions qui rapprochent d'un point entrent dans l'arbre
 *
 * Un seul but pour les deux portes (guideline §7.1 ; ADR 0174, point 2) : celui du siège qui agit — le siège à la
 * porte 1, l'adversaire à la porte 2. Sur une copie retombée en Main Phase de ce siège (Chain vide, aucun Showdown),
 * l'offre du moteur ({@see RiftboundSeatOffer::legalActions()}) est filtrée par **les champs où il peut prendre son
 * point** (`goalBattlefields()`), relus sur chaque état et jamais recalculés ici :
 *
 * - un champ où un **Conquer** lui gagnerait un point, la condition du moteur `CombatProcess::conquerWouldScore()`
 *   (`#un-conquer-qui-marque` : champ pas encore scoré ce tour, Final Point non refusé par la 473.1.b, Score non
 *   interdit) ;
 * - un champ où un **combat se gagne** — l'autre siège y a des unités (466) — quand une capacité d'une carte qu'il a en
 *   jeu (Base, champs, Legend Zone) écoute `combat_won` (468.3, `RiftboundEffectCompiler::listeners()`). C'est par là
 *   qu'un **point d'effet** reste trouvable : *Draven, Audacious* (« *The first time I win a combat each turn, you
 *   score 1 point* ») fait d'un champ tenu par l'adversaire un lieu de point même quand la 473.1.b.1 refuse le
 *   Conquer. Le balayage ne lit pas ce que la capacité fait : la copie le dit, gagnée ou non.
 *
 * Entrent alors : un **Standard Move** dont la destination est un tel champ ; un **jeu de carte** (payer : il consomme
 * une carte et des runes ; le paiement est celui que le siège CPU fait, `RiftboundLookahead#taper-d-abord`) ou une
 * **activation** (377), joués sur la copie, seulement s'ils ont **fait marquer** le siège (le jeu d'une carte dont
 * l'effet marque), ou **placé ou renforcé** une de ses unités sur un tel champ ou une unité prête de sa Base, qu'un
 * Move peut y porter (plus d'unités, ou plus de Might) — sinon leur branche se ferme. À la porte 2, un jeu depuis la
 * main adverse n'entre jamais (`#porte-2`). **Aucun champ ne peut lui donner son point : aucune action n'entre**, et
 * la réponse est `not_found` sans copie de recherche. Restent toujours dehors : `pass` (il finit le tour), les `[Add]`
 * et leurs annulations (le paiement d'un jeu les fait déjà), un Move vers la Base (il s'éloigne du point), un Move
 * simultané (144.3 : les Moves un par un atteignent les mêmes destinations), un Hide (811.1.b : rien n'y marque).
 *
 * **Ce que le but exclut, nommé** : un point d'effet qui ne passe ni par un combat gagné ni par un jeu ou une
 * activation tentés sur un état où un champ du but existe (une capacité qui marque sans combat, un « *when I
 * conquer* » sur un champ sans adversaire), et tout geste qui ne fait que préparer (une unité jouée épuisée en Base,
 * une rune de plus). À la porte 2, la porte 4 et l'incertain restent ce qui dit « il pourrait quand même ».
 *
 * <a id="le-budget"></a>
 * <a id="terminaison"></a>
 * ## Le budget du tour, pourquoi le balayage termine, et ce qui fait sa taille
 *
 * Le budget est ce que le tour a, dans le vocabulaire de `Reservation` sans portefeuille (E4) : **`runes`** (les
 * runes prêtes du siège plus l'Energy et la Power de son pool), **`cards`** (sa main), **`might`** (ses unités
 * prêtes, porteuses de la Might qu'un Move pose). C'est un entier naturel, la somme des trois.
 *
 * **Preuve de terminaison.** Une branche ne descend sous une action que si le budget de l'état d'arrivée est
 * **strictement inférieur** à celui de l'état de départ ; sinon la branche se ferme sur cet état (son but a été lu
 * avant). Le long d'une branche, le budget est donc une suite strictement décroissante d'entiers naturels : elle a au
 * plus autant de termes que le budget initial a d'unités, et chaque branche finit. À chaque état, l'offre du moteur
 * est une liste finie. Un arbre dont chaque nœud a un nombre fini de fils et chaque branche une fin est fini (lemme de
 * König) : le balayage termine, sans compteur ni plafond. Chaque action du but consomme d'ailleurs par règle — un
 * Move épuise l'unité (144.2), un jeu retire une carte de la main (353) — et celle qui ne consommerait pas (un jeu
 * qui pioche plus qu'il ne coûte) ferme sa branche au lieu d'ouvrir une boucle. Les deux réponses sont donc
 * `found` / `not_found`, jamais « interrompu » ({@see \App\Plugin\Riftbound\Game\Decision\Chain\SweepOutcome}).
 *
 * **La terminaison vient toujours du budget du tour ; la TAILLE de l'arbre vient du nombre d'états distincts**, pas du
 * nombre de suites (`#etats-distincts`) : la preuve ci-dessus borne chaque branche, elle ne borne pas le nombre de
 * branches, que dix actions indépendantes portent à des millions d'ordres — la 3.7 a mesuré un pas de 8 h 54 sur la
 * porte 2. Dédupliquées, ces suites ne comptent qu'une fois par plateau atteint ; et la décision les borne encore par
 * son budget de copies (`#budget-de-copies`).
 *
 * <a id="etats-distincts"></a>
 * ## Les états distincts (ADR 0174, point 1)
 *
 * Dans un même balayage, un état déjà atteint **ferme la branche qui y arrive** : son sous-arbre a été (ou est en
 * train d'être) exploré depuis la première arrivée, et il n'a pas de réponse différente à donner. La clef est le
 * plateau sérialisé sans la graine ni les compteurs d'opérations aléatoires, clefs triées (`SweepStates#la-clef`). Ce
 * n'est pas une borne, c'est une égalité : aucun état n'est perdu, seules ses répétitions le sont.
 *
 * <a id="budget-de-copies"></a>
 * ## Le budget de copies de la décision (ADR 0174, point 3)
 *
 * Sous la chaîne, chaque copie de recherche est demandée au {@see CopyBudget} de la décision avant d'être jouée. À
 * zéro, la descente remonte sans rien explorer de plus et le balayage répond `not_found` / `search_budget_exhausted`
 * avec le compte des copies jouées par la décision — **jamais `found`** : une séquence trouvée avant l'épuisement est
 * un `found` réel (la copie a gagné), un balayage arrêté n'en produit aucun. Un balayage qui reçoit un budget déjà
 * épuisé répond de même sans jouer de copie (les portes suivantes de la même décision, une parade). Le budget ne lit
 * pas l'heure : la même graine joue la même décision. Hors de la chaîne (`$budget` `null`), le balayage ne compte
 * aucune copie et ne s'arrête que par le but et le budget du tour.
 *
 * <a id="trouve"></a>
 * ## Trouvé : le moteur compte
 *
 * `found` dès qu'un état de la copie a `points ≥ victoryScore` **au sens du moteur** : la partie de la copie est
 * finie et le siège qui agit l'a gagnée (474, le Victory Score courant de 194.3.a, le dernier point de 473.1.b, la
 * 195 d'un effet). Le balayage ne refait aucune arithmétique ; la séquence rendue est la suite des identifiants
 * d'action joués sur la copie. Un refus du moteur (`SessionActionRefusedException`, un `RefusalCode`) ferme la
 * branche et ne lève pas. `not_found` porte `budget_exhausted` et la ou les dimensions tombées à zéro sur une
 * feuille (`runes,cards,might`, dans cet ordre), ou `no_goal_action` quand aucune feuille n'a vidé une dimension.
 *
 * <a id="l-adversaire-qui-passe"></a>
 * ## L'adversaire qui passe : la forme retenue
 *
 * La copie est celle de {@see RiftboundLookahead} : ses deux sièges sont CPU au défaut `deck_plan`
 * (`RiftboundLookahead#les-deux-sieges`), dont les politiques de Reaction et de Showdown sont les aveux
 * `PassAlwaysPolicy` / `PassFocusAlwaysPolicy` (`RiftboundSeatPolicyResolver::profile()`). L'adversaire ne reçoit la
 * parole que dans une fenêtre de Reactions ou un Showdown, donc il **passe par construction** ; le balayage ne lui
 * fait jamais jouer sa Main Phase (la porte 1 s'arrête dans notre tour). Ce n'est **pas** la politique déclarée de E1
 * (`Game/Decision/Declared/`, graine `null`, tests seulement, RFT-IA-011) : le balayage tourne en partie à graine, et
 * une politique déclarée y serait refusée (`DeclaredBehaviourGuard`). Une question que la règle lui impose (une
 * cible, un choix) reçoit la réponse du défaut, la première offerte ; ce n'est pas une décision, c'est une réponse due.
 * Que l'adversaire ait pu répondre est la question de la porte 4 (`ResponseAudit`), pas de celle-ci.
 *
 * <a id="porte-2"></a>
 * ## La porte 2 : son plateau public, et l'incertain
 *
 * Sur la copie, le siège **passe** (`pass`, 305) : la copie retombe dans la Main Phase adverse, son Beginning Phase
 * jouée (une tenue y marque, 471.1). Puis le même balayage, du point de vue adverse, sur ce que son plateau public
 * permet : Moves, activations, et les jeux d'une carte qui **n'est pas dans sa main** (sa Champion Zone, 108.3.e) —
 * jamais un jeu depuis sa main. La séquence rendue commence par notre `pass` : c'est la ligne qu'une parade doit
 * fermer, cherchée par la chaîne (3.6), pas ici. Non trouvé, la réponse est `uncertain` quand sa main **pourrait**
 * l'ouvrir : sa main n'est pas vide et `ResponseAudit` (2.13), lu sur le contexte du siège, classe `uncertain` (la
 * plage à coût nul, ou une plage illisible sans la case `opponent_decklist`) ; sans contexte, ou sans la case
 * `public_information` que l'audit lit, une main non vide est incertaine. Trouvé sur son seul plateau public, la réponse n'est jamais incertaine : sa main n'y est pas lue.
 *
 * <a id="effets-declenches"></a>
 * **Les effets publics adverses qu'une séquence déclenche** (`ResponseAudit::audit()`, `$triggeredPublicEffects`) :
 * le balayage ne les nomme pas. La copie les résout sans les distinguer d'un effet de notre côté, et la Chain d'un pas
 * retombé est vide — les lire demanderait de diffuser les déclenchements du moteur pas à pas. La 3.6 passe la liste
 * vide, et l'audit le dit (aucune raison `triggered:`).
 *
 * <a id="copies"></a>
 * **La session n'est jamais écrite** : chaque pas est joué sur une session EN MÉMOIRE recopiée du plateau
 * (`RiftboundLookahead#le-meme-pas`) ; la session reçue et son dernier snapshot sont inchangés (test).
 */
final readonly class TerminalSweep
{
    /** Les trois dimensions du budget du tour, dans l'ordre où `budget_spent` les nomme (`#le-budget`). */
    public const RUNES = 'runes';
    public const CARDS = 'cards';
    public const MIGHT = 'might';

    /** Le séparateur des dimensions de `budget_spent`. */
    private const SEPARATOR = ',';

    public function __construct(
        private CopyStep $lookahead,
        private RiftboundSeatOffer $seatOffer,
        private PrintedCharacteristics $printed,
        private UnitMight $might,
        private ResponseAudit $audit,
        private CombatProcess $combat,
        private RiftboundEffectCompiler $effects,
    ) {
    }

    /**
     * @param PlayGameContext|null $context le contexte du siège, que la porte 2 lit par `ResponseAudit` (`#porte-2`)
     * @param CopyBudget|null      $budget  le budget de copies de la décision (`#budget-de-copies`) ; `null` hors de
     *                                      la chaîne, et le balayage ne compte alors aucune copie
     *
     * @throws \InvalidArgumentException une porte qui ne balaie pas
     */
    public function sweep(
        GameSession $session,
        Boardgame $board,
        int $seat,
        Gate $gate,
        ModeParameters $mode,
        ?PlayGameContext $context = null,
        ?CopyBudget $budget = null,
    ): SweepResult {
        $goal = $gate->sweepGoal()
            ?? throw new \InvalidArgumentException(sprintf('The %s gate does not sweep.', $gate->value));
        $opponent = $board->opponentOf($seat)->index;
        $actor = SweepGoal::OwnPoint === $goal ? $seat : $opponent;
        if (PointTempoReader::turnsToVictory(
            $board->player($actor)->points(),
            $mode->victoryScore,
            $mode->battlefieldCount,
        ) > 1) {
            return SweepResult::notFound($goal, SweepResult::REASON_NOT_ACTIVE);
        }
        if (null !== $budget?->exhaustedAt()) {
            return SweepResult::searchBudgetExhausted($goal, $budget->played());
        }
        $states = new SweepStates($gate, $budget);
        $states->isNew($board);

        if (SweepGoal::OwnPoint === $goal) {
            return $this->answer($goal, $this->descend($session, $board, $seat, [], false, $states), $states);
        }

        return $this->opponentPoint($session, $board, $seat, $opponent, $context, $states);
    }

    /** `#porte-2`. */
    private function opponentPoint(
        GameSession $session,
        Boardgame $board,
        int $seat,
        int $opponent,
        ?PlayGameContext $context,
        SweepStates $states,
    ): SweepResult {
        $line = [RiftboundTurnEngine::PASS];
        $search = new SweepSearch();
        if (!$states->mayCopy()) {
            $search = $search->outOfCopies();
        } else {
            $theirs = $this->lookahead->step($session, $board, $seat, RiftboundTurnEngine::PASS);
            if (null !== $theirs && $states->isNew($theirs)) {
                $search = $this->reached($theirs, $opponent)
                    ? SweepSearch::found($line)
                    : $this->descend($session, $theirs, $opponent, $line, true, $states);
            }
        }
        $result = $this->answer(SweepGoal::OpponentPoint, $search, $states);
        if ($result->isFound() || !$this->handCouldOpen($board, $opponent, $context)) {
            return $result;
        }
        if ($result->isSearchBudgetExhausted()) {
            return SweepResult::searchBudgetExhausted(SweepGoal::OpponentPoint, $states->copiesPlayed(), true);
        }

        return SweepResult::notFound(
            SweepGoal::OpponentPoint,
            $result->reason ?? SweepResult::REASON_NO_GOAL_ACTION,
            $result->budgetSpent,
            true,
        );
    }

    /**
     * Le balayage d'un siège depuis un état retombé de sa Main Phase (`#le-but`, `#le-budget`).
     *
     * @param list<string> $line les identifiants joués pour arriver ici
     */
    private function descend(
        GameSession $session,
        Boardgame $board,
        int $actor,
        array $line,
        bool $publicOnly,
        SweepStates $states,
    ): SweepSearch {
        $search = new SweepSearch();
        $targets = $this->goalBattlefields($board, $actor);
        $actions = $this->goalActions($board, $actor, $targets, $publicOnly);
        if ([] === $actions) {
            return $search->leaf($this->emptied($board, $actor));
        }
        $before = $this->budget($board, $actor);
        foreach ($actions as $actionId) {
            if (!$states->mayCopy()) {
                return $search->outOfCopies();
            }
            $after = $this->lookahead->step($session, $board, $actor, $actionId);
            if (null === $after) {
                continue;
            }
            $sequence = [...$line, $actionId];
            if ($this->reached($after, $actor)) {
                return SweepSearch::found($sequence);
            }
            if (!$this->approaches($board, $after, $actor, $actionId, $targets) || !$states->isNew($after)) {
                continue;
            }
            if (array_sum($this->budget($after, $actor)) >= array_sum($before)) {
                $search = $search->leaf($this->emptied($after, $actor));
                continue;
            }
            $below = $this->descend($session, $after, $actor, $sequence, $publicOnly, $states);
            if (null !== $below->sequence) {
                return $below;
            }
            $search = $search->merge($below);
            if ($search->outOfCopies) {
                return $search;
            }
        }

        return $search;
    }

    /**
     * `#le-but` — les champs où ce siège peut prendre son point : un Conquer qui marque (`CombatProcess`,
     * `#un-conquer-qui-marque`), ou un combat qu'il gagnerait sous une capacité qui écoute `combat_won`.
     *
     * @return list<int>
     */
    private function goalBattlefields(Boardgame $board, int $actor): array
    {
        $other = $board->opponentOf($actor)->index;
        $listens = null;
        $targets = [];
        foreach ($board->battlefields() as $index => $battlefield) {
            if ($this->combat->conquerWouldScore($board, $index, $actor)) {
                $targets[] = $index;
                continue;
            }
            if ([] !== $battlefield->unitsOf($other) && ($listens ??= $this->listensToCombatWon($board, $actor))) {
                $targets[] = $index;
            }
        }

        return $targets;
    }

    /** `#le-but` — une carte qu'il a en jeu porte une capacité qui écoute `combat_won` (468.3). */
    private function listensToCombatWon(Boardgame $board, int $actor): bool
    {
        foreach ([...$this->boardCards($board, $actor), ...$board->player($actor)->legendZone->cards()] as $card) {
            foreach ($this->effects->listeners($card->cardId) as $listener) {
                if (\in_array(GameEvent::CombatWon, $listener->events, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * `#le-but` — un Move y entre par sa destination (`goalActions()`) ; un jeu ou une activation n'entre que s'il a
     * fait marquer le siège, ou placé ou renforcé une de ses unités sur un champ du but ou prête en Base.
     *
     * @param list<int> $targets
     */
    private function approaches(Boardgame $before, Boardgame $after, int $actor, string $actionId, array $targets): bool
    {
        if (null !== RiftboundTurnActions::parseMove($actionId)
            || $after->player($actor)->points() > $before->player($actor)->points()) {
            return true;
        }
        foreach ([...$targets, null] as $index) {
            [$units, $might] = $this->presence($before, $actor, $index);
            [$unitsAfter, $mightAfter] = $this->presence($after, $actor, $index);
            if ($unitsAfter > $units || $mightAfter > $might) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param int|null $index un champ, ou `null` pour ses unités prêtes en Base (celles qu'un Move peut y porter)
     *
     * @return array{int, int} ses unités à cet endroit, et leur Might courante
     */
    private function presence(Boardgame $board, int $actor, ?int $index): array
    {
        $units = null !== $index
            ? $board->battlefieldAt($index)->unitsOf($actor)
            : array_filter(
                $board->player($actor)->base->cards(),
                fn (CardInstance $card): bool => $card->controllerIndex() === $actor
                    && !$card->isExhausted()
                    && null !== $this->might->of($board, $card),
            );
        $might = 0;
        foreach ($units as $unit) {
            $might += $this->might->of($board, $unit) ?? 0;
        }

        return [\count($units), $might];
    }

    /**
     * `#le-but` — les identifiants offerts qui rapprochent d'un point ; aucun hors de la Main Phase retombée du siège,
     * et aucun quand aucun champ ne peut lui donner son point.
     *
     * @param list<int> $targets
     *
     * @return list<string>
     */
    private function goalActions(Boardgame $board, int $actor, array $targets, bool $publicOnly): array
    {
        if ([] === $targets) {
            return [];
        }
        if ($board->isGameOver()
            || Phase::Main !== $board->currentPhase()
            || $board->turnPlayerIndex() !== $actor
            || !$board->chainIsEmpty()
            || null !== $board->showdown()) {
            return [];
        }
        $hand = $publicOnly ? array_map(
            static fn (CardInstance $card): string => $card->instanceId,
            $board->player($actor)->hand->cards(),
        ) : [];
        $ids = [];
        foreach ($this->seatOffer->legalActions($this->seatOffer->of($board, $actor)) as $action) {
            if ($this->servesTheGoal($action['id'], $hand, $targets)) {
                $ids[] = $action['id'];
            }
        }

        return $ids;
    }

    /**
     * @param list<string> $hand    la main adverse à la porte 2, que le balayage ne joue pas (`#porte-2`) ; `[]` sinon
     * @param list<int>    $targets les champs du but (`#le-but`)
     */
    private function servesTheGoal(string $actionId, array $hand, array $targets): bool
    {
        $move = RiftboundTurnActions::parseMove($actionId);
        if (null !== $move) {
            $index = PlayLocation::fromId($move['destination'])->battlefieldIndex();

            return null !== $index && \in_array($index, $targets, true);
        }
        $play = RiftboundTurnActions::parsePlay($actionId);
        if (null !== $play) {
            return !\in_array($play['instanceId'], $hand, true);
        }

        return null !== RiftboundTurnActions::parseActivate($actionId);
    }

    /** `#trouve` — la partie de la copie est finie, et ce siège l'a gagnée. */
    private function reached(Boardgame $board, int $actor): bool
    {
        return $board->isGameOver() && $board->winnerIndex() === $actor;
    }

    /**
     * `#le-budget`.
     *
     * @return array<string, int>
     */
    private function budget(Boardgame $board, int $actor): array
    {
        $player = $board->player($actor);
        $runes = $player->energy() + array_sum($player->powerPool());
        $units = 0;
        foreach ($this->boardCards($board, $actor) as $card) {
            if ($card->isExhausted()) {
                continue;
            }
            if (\in_array('rune', $this->printed->cardTypesOf($card), true)) {
                ++$runes;
            } elseif (null !== $this->might->of($board, $card)) {
                ++$units;
            }
        }

        return [self::RUNES => $runes, self::CARDS => $player->hand->count(), self::MIGHT => $units];
    }

    /**
     * Ses cartes sur le Board : sa Base, puis ses unités de chaque Battlefield.
     *
     * @return list<CardInstance>
     */
    private function boardCards(Boardgame $board, int $actor): array
    {
        $cards = array_values(array_filter(
            $board->player($actor)->base->cards(),
            static fn (CardInstance $card): bool => $card->controllerIndex() === $actor,
        ));
        foreach ($board->battlefields() as $battlefield) {
            $cards = [...$cards, ...$battlefield->unitsOf($actor)];
        }

        return $cards;
    }

    /** @return list<string> les dimensions du budget tombées à zéro sur cet état */
    private function emptied(Boardgame $board, int $actor): array
    {
        return array_keys(array_filter($this->budget($board, $actor), static fn (int $left): bool => 0 === $left));
    }

    private function answer(SweepGoal $goal, SweepSearch $search, SweepStates $states): SweepResult
    {
        if (null !== $search->sequence) {
            return SweepResult::found($goal, $search->sequence);
        }
        if ($search->outOfCopies) {
            return SweepResult::searchBudgetExhausted($goal, $states->copiesPlayed());
        }
        $spent = array_values(array_filter(
            [self::RUNES, self::CARDS, self::MIGHT],
            static fn (string $dimension): bool => \in_array($dimension, $search->emptied, true),
        ));
        if ([] === $spent) {
            return SweepResult::notFound($goal, SweepResult::REASON_NO_GOAL_ACTION);
        }

        return SweepResult::notFound($goal, SweepResult::REASON_BUDGET_EXHAUSTED, implode(self::SEPARATOR, $spent));
    }

    /** `#porte-2` — sa main, inconnue, pourrait-elle ouvrir le point ? */
    private function handCouldOpen(Boardgame $board, int $opponent, ?PlayGameContext $context): bool
    {
        if (0 === $board->player($opponent)->hand->count()) {
            return false;
        }
        if (null === $context || !$context->knowledge->has(InformationBox::PublicInformation)) {
            return true;
        }
        $audit = $this->audit->audit($context->knowledge->publicFacts(), $opponent, $context, []);

        return ResponseClass::Uncertain === $audit->class;
    }
}
