<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Decision\Payment\PaymentPolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\AfterStateView;
use App\Plugin\Riftbound\Game\Decision\Scoring\BattlefieldReadings;
use App\Plugin\Riftbound\Game\Decision\Scoring\ScoredCandidate;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Service\Simulation\RiftboundInMemoryStateWriter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **Jouer une réponse sur une COPIE, et lire l'état qu'elle laisse** — le ⚖️ n°2 de la task-176, option A.
 *
 * <a id="le-meme-pas"></a>
 * ## Le même pas, sur une copie qui n'écrit rien
 *
 * Chaque réponse offerte est appliquée par le chemin de `POST /action` ({@see RiftboundApplySessionAction}) sur
 * une session EN MÉMOIRE dont le seul snapshot est l'état courant, recopié ; puis la partie avance
 * ({@see RiftboundAdvanceSession}) jusqu'à ce que le pas soit **retombé** (`#retombe`). Ce sont les deux services
 * du chemin réel, câblés sur l'écrivain en mémoire et le journal jeté (`config/services.yaml`,
 * `#le-troisieme-advance`) — la stance de la task-36 : « une seconde façon de jouer un pas est interdite ; une
 * seconde façon de NE PAS ÉCRIRE ne l'est pas ». Le plateau réel n'est jamais touché : la copie a sa propre
 * graine consommée, donc la partie réelle tire ce qu'elle aurait tiré.
 *
 * <a id="les-deux-sieges"></a>
 * **Dans la copie, les deux sièges jouent le défaut du plugin** (`deck_plan`) : une copie qui rejouerait
 * `plays_everything` regarderait un pas plus loin à chaque pas — une récursion sans fond. Le défaut rend la
 * parole et le Focus sans regarder, donc l'adversaire de la copie ne joue aucune carte de sa main.
 *
 * <a id="retombe"></a>
 * ## Le pas est retombé quand le siège de tour retrouve sa Main Phase
 *
 * Chain vide, aucune question ouverte, aucun Showdown, aucun déclenchement en attente et aucun pas du moteur dû —
 * ou la partie finie. Un sort joué a donc résolu, un Showdown ouvert s'est joué jusqu'au bout, une cible a produit
 * son effet. Un garde de {@see self::MAX_STEPS} pas protège d'une copie qui ne retomberait jamais : il lit l'état
 * où elle s'est arrêtée, et ce n'est pas un seuil de décision mais la borne d'une boucle.
 *
 * <a id="ce-quelle-sait"></a>
 * **Ce que la copie sait et que le siège ne sait pas** : l'ordre du deck. Les lectures sont des COMPTES publics
 * (points, taille de main, Might et unités du Board), mais un effet qui pioche puis joue ce qu'il a pioché
 * produirait dans la copie ce que le vrai deck contient. C'est nommé ici plutôt que caché.
 */
final readonly class RiftboundLookahead implements CopyAttempt
{
    /** La borne de la boucle de `#retombe` — jamais atteinte par une mesure de la task-176. */
    public const MAX_STEPS = 400;

    public function __construct(
        #[Autowire(service: 'riftbound.lookahead.apply_action')]
        private RiftboundApplySessionAction $gestures,
        #[Autowire(service: 'riftbound.lookahead.advance_session')]
        private RiftboundAdvanceSession $advance,
        private RiftboundInMemoryStateWriter $writer,
        private UnitMight $might,
        private RiftboundSeatOffer $seatOffer,
        private RiftboundDiscretionaryAction $discretionaryAction,
        private PaymentPolicy $payment,
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * Les lectures de l'état que laisse chaque réponse, dans l'ordre de l'offre ; `null` s'il reste moins de deux
     * réponses à comparer (rien à décider).
     *
     * @param list<string> $actionIds
     */
    public function view(GameSession $session, Boardgame $board, int $seat, array $actionIds): ?AfterStateView
    {
        $actionIds = array_values(array_unique($actionIds));
        if (count($actionIds) < 2) {
            return null;
        }

        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $candidates = [];
        foreach ($actionIds as $actionId) {
            $after = $this->after($session, $state, $seat, $actionId);
            if ($after !== null) {
                $candidates[] = new ScoredCandidate($actionId, $this->readings($after, $seat));
            }
        }

        return count($candidates) < 2 ? null : new AfterStateView($seat, $candidates);
    }

    /**
     * <a id="un-pas-de-sequence"></a>
     * **Un pas joué sur une copie de CE plateau, retombé** (`#retombe`) — l'extension d'un pas à une séquence
     * (task E3/3.5, ⚖️ E3-8) : `TerminalSweep` rappelle cette méthode sur le plateau que le pas précédent a laissé, et
     * le plateau rendu n'appartient à aucune session. `null` quand le moteur refuse le geste sur la copie : la
     * branche se ferme, rien ne lève.
     */
    public function step(GameSession $session, Boardgame $board, int $seat, string $actionId): ?Boardgame
    {
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        return $this->after($session, $state, $seat, $actionId);
    }

    /**
     * <a id="un-pas-qui-dit-son-refus"></a>
     * **Le même pas, qui LÈVE le refus du moteur au lieu de le taire** (task E3/3.6) — le rejeu de la porte 3
     * (`ChainGates#porte-3`) : une séquence trouvée est rejouée pas à pas, et le refus du moteur ferme la porte avec
     * son code et sa règle (`LegalityResult`). Même copie, même paiement, même retombée que {@see self::step()}.
     *
     * @throws SessionActionRefusedException le moteur refuse ce geste sur la copie
     */
    public function attempt(GameSession $session, Boardgame $board, int $seat, string $actionId): Boardgame
    {
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        return $this->settle($this->applied($session, $state, $seat, $actionId));
    }

    /**
     * @param array<string, mixed> $state
     */
    private function after(GameSession $session, array $state, int $seat, string $actionId): ?Boardgame
    {
        try {
            $copy = $this->applied($session, $state, $seat, $actionId);
        } catch (SessionActionRefusedException) {
            // La réponse n'était pas légale sur cette copie : elle ne concourt pas (`AfterStateView`).
            return null;
        }

        return $this->settle($copy);
    }

    /**
     * La copie, le paiement et le geste — ce que le moteur peut refuser.
     *
     * @param array<string, mixed> $state
     *
     * @throws SessionActionRefusedException
     */
    private function applied(GameSession $session, array $state, int $seat, string $actionId): GameSession
    {
        $copy = $this->copyOf($session, $state);
        $this->tapBefore($copy, $seat, $actionId);
        $this->gestures->apply($copy, $actionId, $seat);

        return $copy;
    }

    /** `#retombe` — la copie avancée jusqu'à retomber. */
    private function settle(GameSession $copy): Boardgame
    {
        for ($steps = 0; $steps < self::MAX_STEPS; ++$steps) {
            if ($this->settled($this->latest($copy))) {
                break;
            }

            if ($this->advance->advance($copy) === null) {
                break;
            }
        }

        return $this->latest($copy);
    }

    /**
     * <a id="taper-d-abord"></a>
     * **Un jeu de Main Phase se paie comme le siège CPU le paie** : il tape ses runes et ses capacités d'ajout
     * AVANT de jouer ({@see RiftboundDiscretionaryAction::tapBefore()}), et c'est ce que la copie refait. Sans ce
     * pas, la copie jouerait la carte d'abord et la paierait ensuite par la 445 — dont les options ne comptent pas
     * une unité qui s'épuise pour de l'Energy : le siège de la copie resterait devant un item que rien ne paie,
     * alors que la partie réelle l'aurait payé (trouvé par la mesure de sortie, `Voilbear`, graine 14).
     */
    private function tapBefore(GameSession $copy, int $seat, string $actionId): void
    {
        if (RiftboundTurnActions::parsePlay($actionId) === null) {
            return;
        }

        for ($taps = 0; $taps < self::MAX_STEPS; ++$taps) {
            $board = $this->latest($copy);
            if (!$board->chainIsEmpty() || $board->showdown() !== null) {
                return;
            }

            $tap = $this->discretionaryAction->tapBefore($this->seatOffer->of($board, $seat), $actionId, $this->payment);
            if ($tap === null) {
                return;
            }

            $this->gestures->apply($copy, $tap, $seat);
        }
    }

    /** `#retombe`. */
    private function settled(Boardgame $board): bool
    {
        return $board->isGameOver()
            || (
                $board->replacementChoices()->question() === null
                && !$board->replacementChoices()->hasReplay()
                && $board->seatsAwaitingMulligan() === []
                && $board->chainIsEmpty()
                && $board->showdown() === null
                && !$board->resolutionInProgress()
                && $board->pendingTriggers()->isEmpty()
                && !$this->advance->engineStepIsOutstanding($board)
            );
    }

    /**
     * {@see StateReading} — ce que le siège a, moins ce qu'a son adversaire ; les cinq lectures par lieu sont
     * l'agrégat de {@see self::battlefieldReadings()} (`StateReading` `#par-lieu`).
     *
     * Publique depuis la task E3/3.6 : `ChainArrivals` y lit les `features` de l'étage 4 sur l'état d'arrivée
     * d'une option, la même lecture que {@see self::view()}.
     *
     * @return array<string, float>
     */
    public function readings(Boardgame $board, int $seat): array
    {
        $opponent = $board->opponentOf($seat)->index;

        return [
            StateReading::Points->value => (float) ($board->player($seat)->points() - $board->player($opponent)->points()),
            StateReading::Hand->value => (float) ($board->player($seat)->hand->count() - $board->player($opponent)->hand->count()),
            StateReading::Might->value => (float) ($this->totalMight($board, $seat) - $this->totalMight($board, $opponent)),
            ...$this->battlefieldReadings($board, $seat)->flat(),
        ];
    }

    /**
     * <a id="par-lieu"></a>
     * **Les lectures par lieu d'un plateau, en différence moi moins lui** (task E3/1.2) : les unités en Base (106,
     * 109), puis par Battlefield les unités (109), leur Might courante — celle du `LayersResolver` (143.2, 109.2) —,
     * la carte cachée de la Facedown Zone (811.1.b) et les Gear déployés non attachés (830.1.b). Lu sur le plateau
     * tel qu'il est, ici celui de la copie.
     */
    public function battlefieldReadings(Boardgame $board, int $seat): BattlefieldReadings
    {
        $opponent = $board->opponentOf($seat)->index;
        $battlefields = [];
        foreach ($board->battlefields() as $index => $battlefield) {
            $mine = $this->atBattlefield($board, $battlefield, $seat);
            $theirs = $this->atBattlefield($board, $battlefield, $opponent);
            $difference = [];
            foreach ($mine as $key => $value) {
                $difference[$key] = $value - $theirs[$key];
            }
            $battlefields[$index] = $difference;
        }

        return new BattlefieldReadings(
            count($this->unitsIn($board, $this->baseCardsOf($board, $seat)))
                - count($this->unitsIn($board, $this->baseCardsOf($board, $opponent))),
            $battlefields,
        );
    }

    /**
     * Les quatre lectures d'UN siège à UN lieu.
     *
     * @return array<string, int>
     */
    private function atBattlefield(Boardgame $board, Battlefield $battlefield, int $seat): array
    {
        $units = $this->unitsIn($board, $battlefield->unitsOf($seat));
        $gear = array_filter(
            $battlefield->unitsOf($seat),
            fn (CardInstance $card): bool => $card->attachedToInstanceId() === null && $this->isGear($card),
        );
        $hidden = array_filter(
            $battlefield->facedownZone->cards(),
            static fn (CardInstance $card): bool => $card->controllerIndex() === $seat,
        );

        return [
            StateReading::BattlefieldUnits->value => count($units),
            StateReading::BattlefieldMight->value => array_sum($units),
            StateReading::BattlefieldHidden->value => count($hidden),
            StateReading::BattlefieldDeployedGear->value => count($gear),
        ];
    }

    /** 830.1.b.1 — un Gear qui n'est pas une unité. */
    private function isGear(CardInstance $card): bool
    {
        $types = $this->printed->cardTypesOf($card);

        return in_array('gear', $types, true) && !in_array('unit', $types, true);
    }

    /** La Might courante de toutes les unités qu'un siège contrôle sur le Board, Base et Battlefields confondus. */
    private function totalMight(Boardgame $board, int $seat): int
    {
        $sum = array_sum($this->unitsIn($board, $this->baseCardsOf($board, $seat)));
        foreach ($board->battlefields() as $battlefield) {
            $sum += array_sum($this->unitsIn($board, $battlefield->unitsOf($seat)));
        }

        return $sum;
    }

    /**
     * @return list<CardInstance>
     */
    private function baseCardsOf(Boardgame $board, int $seat): array
    {
        return array_values(array_filter(
            $board->player($seat)->base->cards(),
            static fn (CardInstance $card): bool => $card->controllerIndex() === $seat,
        ));
    }

    /**
     * La Might courante de chaque unité parmi ces cartes, par identifiant d'instance — une carte sans Might (une rune,
     * un équipement) n'est pas une unité (`UnitMight` `#null`).
     *
     * @param list<CardInstance> $cards
     *
     * @return array<string, int>
     */
    private function unitsIn(Boardgame $board, array $cards): array
    {
        $units = [];
        foreach ($cards as $card) {
            $value = $this->might->of($board, $card);
            if ($value !== null) {
                $units[$card->instanceId] = $value;
            }
        }

        return $units;
    }

    /**
     * @param array<string, mixed> $state
     */
    private function copyOf(GameSession $session, array $state): GameSession
    {
        $copy = (new GameSession())
            ->setMode((string) $session->getMode())
            ->setRngSeed($session->getRngSeed())
            ->setStatus($session->getStatus())
        ;
        $game = $session->getGame();
        if ($game !== null) {
            $copy->setGame($game);
        }

        foreach ($session->getSeats() as $seat) {
            $copy->addSeat(
                (new GameSessionSeat())
                    ->setPosition($seat->getPosition())
                    ->setController(SeatController::Cpu)
                    ->setBehaviour(RiftboundSeatPolicyResolver::DEFAULT)
                    ->setDeck($seat->getDeck()),
            );
        }

        $this->writer->write($copy, Boardgame::fromArray($state));

        return $copy;
    }

    private function latest(GameSession $copy): Boardgame
    {
        $snapshot = $this->writer->latest($copy)
            ?? throw new \LogicException('A look-ahead copy lost its only state.');

        return Boardgame::fromArray($snapshot->getState());
    }
}
