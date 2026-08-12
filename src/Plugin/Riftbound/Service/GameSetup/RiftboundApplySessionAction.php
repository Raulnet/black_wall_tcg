<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\SessionDecisionRecorder;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Rejouer une action légale sur une partie en base — **le chemin siège par siège**, celui qu'un
 * humain emprunte.
 *
 * <a id="iso"></a>
 * **Le même moteur que le simulateur, aux deux extrémités près.** Une vraie partie fait
 * `snapshot → Boardgame::fromArray() → règle → Boardgame → snapshot` ; le simulateur fait
 * `Boardgame → règle → Boardgame`, sans lire ni écrire. Le milieu est le **même objet** —
 * `PerformMulligan` pour la 117, `RiftboundTurnEngine` pour tout ce qui suit la 118 — et pas deux
 * implémentations qui se ressemblent. C'est la contrainte iso de
 * `document/deck-analyse/limits.md#iso` : sans elle, une mesure et une partie répondraient
 * différemment à la même question et rien ne le dirait.
 *
 * **Deux attentes ont un producteur, et cette classe les sert toutes les deux.** La 117 tant que
 * le montage n'est pas fini, la 410.1 ensuite — dont la seule action est la 305. Rien d'autre :
 * quand le moteur a une tâche imposée à faire (channeler, piocher), il n'attend personne, et une
 * action postée là est refusée plutôt qu'acceptée sans effet. `RiftboundAdvanceSession` est ce qui
 * fait avancer ces pas-là.
 *
 * <a id="refus"></a>
 * **Un refus est consigné avant d'être levé.** C'est le changement de contrat le plus visible ici :
 * une action illégale produisait un `422` et aucune trace, si bien que le journal d'une partie ne
 * racontait que ce qui avait réussi. Il porte désormais la tentative, la règle qui l'a refusée et
 * ce qui était ouvert à ce moment-là — un siège qui butte trois fois sur la même règle est un
 * défaut d'interface, et il fallait pouvoir le lire. La ligne est écrite **et flushée** avant que
 * l'exception ne parte : une exception qui remonte annule le reste, donc consigner après aurait
 * consigné dans le vide.
 */
final readonly class RiftboundApplySessionAction
{
    public function __construct(
        private RiftboundSessionWriter $writer,
        private RiftboundMulliganActions $mulliganActions,
        private RiftboundTurnActions $turnActions,
        private PerformMulligan $mulligan,
        private RiftboundTurnEngine $engine,
        private SessionDecisionRecorder $decisions,
        private EntityManagerInterface $entityManager,
        private RiftboundBaseView $baseView,
        private AddAbilities $abilities,
    ) {
    }

    /**
     * @throws SessionActionRefusedException
     */
    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        $latest = $this->writer->latest($session);
        if ($latest === null) {
            throw new SessionActionRefusedException(
                'This session has no state to act on.',
                '110',
                RefusalCode::SessionHasNoState->value,
            );
        }

        $board = Boardgame::fromArray($latest->getState());

        $mulliganSeat = $board->seatsAwaitingMulligan()[0] ?? null;
        if ($mulliganSeat !== null) {
            return $this->mulligan($session, $latest, $board, $mulliganSeat, $actionId, $bySeat);
        }

        return $this->discretionary($session, $latest, $board, $actionId, $bySeat);
    }

    /**
     * Rule 117 — le Mulligan d'un siège, décidé par la personne qui l'occupe.
     *
     * **Le refus inter-sièges est ici et pas seulement dans la projection.** `legalActions` vide la
     * liste pour qui n'est pas attendu, mais ce n'est qu'un affichage : sans ce contrôle, un joueur
     * qui devine l'identifiant répondrait à la place de son adversaire.
     */
    private function mulligan(
        GameSession $session,
        GameSnapshot $latest,
        Boardgame $board,
        int $seat,
        string $actionId,
        int $bySeat,
    ): GameSnapshot {
        $handSize = $board->player($seat)->hand->count();
        $alternatives = $seat === $bySeat ? $this->mulliganActions->forHandSize($handSize) : [];

        if ($seat !== $bySeat) {
            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                AwaitingKind::Mulligan,
                $alternatives,
                sprintf('Rule 117: seat %d is deciding, not seat %d.', $seat, $bySeat),
                '117',
                RefusalCode::NotYourSeat->value,
            );
        }

        try {
            $decision = $this->mulliganActions->decisionFor($actionId, $handSize);
        } catch (SessionActionRefusedException $e) {
            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                AwaitingKind::Mulligan,
                $alternatives,
                $e->getMessage(),
                $e->rule,
                $e->refusalCode,
            );
        }

        $outcome = $this->mulligan->apply($board, $seat, $decision);
        $snapshot = $this->writer->write($session, $board);

        // `decidedBy` reste nul : personne n'a répondu pour ce siège, c'est le sens de la colonne.
        // Les alternatives sont celles de la main d'**avant**, mesurée plus haut : après coup elle
        // est revenue à quatre et la liste serait identique par coïncidence, jusqu'au jour où une
        // décision changera la taille d'une main.
        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Human,
            kind: AwaitingKind::Mulligan->value,
            rule: (string) AwaitingKind::Mulligan->rule(),
            actionId: $actionId,
            alternatives: $alternatives,
            detail: ['setAside' => $outcome->setAsideCardIds, 'drawn' => $outcome->drawnCardIds],
        ));
        $this->writer->commit($session, $board);

        return $snapshot;
    }

    /**
     * Rule 410.1 — l'action discrétionnaire du joueur actif, qui n'en a qu'une : la 305.
     *
     * **Le moteur revérifie derrière l'énumération, et il vérifie autre chose.**
     * `RiftboundTurnActions` répond « cet identifiant est-il dans la liste », `pass()` répond « le
     * tour est-il à une position où la 305 s'applique, et pour ce siège ». La seconde question est
     * celle qu'un client en retard d'un pas rate.
     */
    private function discretionary(
        GameSession $session,
        GameSnapshot $latest,
        Boardgame $board,
        string $actionId,
        int $bySeat,
    ): GameSnapshot {
        $awaited = $this->engine->awaitedSeat($board);

        if ($awaited === null) {
            // Soit la partie est finie, soit une tâche imposée par les règles attend le moteur et
            // pas un joueur. Le dire est plus honnête que d'accepter l'action et de n'en rien
            // faire — et c'est `advance()` qu'il faut appeler dans le second cas.
            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                AwaitingKind::None,
                [],
                'This game is waiting for nothing a seat can answer right now.',
                '303',
                RefusalCode::NobodyIsAwaited->value,
            );
        }

        $base = $this->baseView->of($board, $awaited);
        $alternatives = $awaited === $bySeat ? $this->turnActions->forMainPhase($base) : [];

        if ($awaited !== $bySeat) {
            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                AwaitingKind::Discretionary,
                $alternatives,
                sprintf('Rule 316.5.b: the Main Phase belongs to seat %d, not seat %d.', $awaited, $bySeat),
                '316.5.b',
                RefusalCode::NotYourSeat->value,
            );
        }

        try {
            $this->turnActions->assertLegal($actionId, $base);
            $outcome = $this->perform($board, $bySeat, $actionId, $base);
        } catch (SessionActionRefusedException|TurnRuleViolationException $e) {
            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                AwaitingKind::Discretionary,
                $alternatives,
                $e->getMessage(),
                $e->rule,
                $e->refusalCode,
            );
        }

        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $bySeat,
            controller: SeatController::Human,
            kind: AwaitingKind::Discretionary->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            alternatives: $alternatives,
            detail: array_merge(
                ['phase' => $outcome->phase->value, 'step' => $outcome->step?->value],
                $outcome->detail,
            ),
        ));
        $this->writer->commit($session, $board);

        return $snapshot;
    }

    /**
     * L'action discrétionnaire elle-même : la 305, ou l'une des deux capacités de la 164.2.
     *
     * **Ce que la carte donne est résolu par la VUE, pas ici et pas dans le moteur.** La même
     * lecture a construit la liste des actions légales quelques lignes plus haut ; la refaire
     * autrement serait la seule façon sûre de la faire différemment.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException
     */
    private function perform(Boardgame $board, int $seat, string $actionId, array $base): TurnTaskOutcome
    {
        $rune = $this->turnActions::parse($actionId);

        if ($rune === null) {
            return $this->engine->pass($board, $seat);
        }

        $card = $this->cardFor($base, $rune['instanceId']);

        if ($card === null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 107.1.c: no card "%s" answers on this board.', $rune['instanceId']),
                '107.1.c',
                RefusalCode::CardNotOnBoard,
            );
        }

        $outcome = match ($rune['verb']) {
            'exhaust' => $this->abilities->exhaust($board, $seat, $rune['instanceId'], $this->adds($card)),
            'ready' => $this->abilities->readyBack($board, $seat, $rune['instanceId'], $this->adds($card)),
            'recycle' => $this->abilities->recycle($board, $seat, $rune['instanceId'], $this->domain($card)),
            'takeback' => $this->abilities->takeBack($board, $seat, $rune['instanceId'], $this->domain($card)),
            default => throw new TurnRuleViolationException(
                sprintf('"%s" is not something a card on the board can do.', $rune['verb']),
                '316.5.a',
                RefusalCode::UnknownAbilityVerb,
            ),
        };

        $player = $board->player($seat);

        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: $rune['verb'] === 'exhaust' || $rune['verb'] === 'ready' ? '429.2' : '164.2.b',
            seatIndex: $seat,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            // Ce que le journal doit pouvoir raconter : quelle carte, et ce que le Rune Pool vaut
            // après — 166.3 dit qu'Energy et Power n'ont pas de marqueur physique, donc l'écrire
            // est la seule façon de relire une partie et de savoir ce qui était payable.
            detail: [
                'cardId' => $outcome->cardId,
                'instanceId' => $outcome->instanceId,
                'adds' => $card['adds'] ?? null,
                'energy' => $player->energy(),
                'power' => $player->powerPool(),
                'floating' => $board->isFloatingRune($seat, $rune['instanceId']),
            ],
        );
    }

    /**
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return array<string, mixed>|null
     */
    /**
     * Ce que la carte ajoute quand on l'épuise — la vue l'a déjà résolu, on ne le refait pas.
     *
     * Une carte sans capacité `[Add]` ne devrait jamais arriver ici : `assertLegal()` a vérifié
     * que l'identifiant figurait dans une liste que la même vue a construite. Le refus existe
     * pour le cas où les deux cesseraient d'être d'accord, et il vaut mieux qu'il soit bruyant.
     *
     * @param array<string, mixed> $card
     *
     * @throws TurnRuleViolationException
     */
    private function adds(array $card): AddAbility
    {
        $adds = is_array($card['adds'] ?? null) ? $card['adds'] : null;

        if ($adds === null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 429.2: card "%s" has no ability that adds resources.', $card['cardId'] ?? '?'),
                '429.2',
                RefusalCode::CardAddsNothing,
            );
        }

        return new AddAbility($adds['resource'], $adds['domain'], $adds['amount']);
    }

    /**
     * Le domaine d'une rune qu'on recycle (164.2.b.1).
     *
     * **Résolu ICI et pas dans le moteur**, et c'est la frontière que cette classe garde partout
     * ailleurs : `AddAbilities` est une fonction pure d'un plateau et ne connaît aucun corpus.
     * Une rune dont le corpus ne dit pas le domaine ne peut pas produire de Power ; refuser est
     * la seule réponse honnête, en inventer un ferait payer un coût dans une couleur que la carte
     * n'a pas.
     *
     * @param array<string, mixed> $card
     *
     * @throws TurnRuleViolationException
     */
    private function domain(array $card): string
    {
        $domain = $this->baseView->domainOf($card);

        if ($domain === null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 164.2.b.1: no Domain is known for rune "%s".', $card['cardId'] ?? '?'),
                '164.2.b.1',
                RefusalCode::RuneDomainUnknown,
            );
        }

        return $domain;
    }

    /**
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return array<string, mixed>|null
     */
    private function cardFor(array $base, string $instanceId): ?array
    {
        foreach ([...$base['adds'], ...$base['runes'], ...$base['floating']] as $card) {
            if (($card['instanceId'] ?? null) === $instanceId) {
                return $card;
            }
        }

        return null;
    }

    /**
     * Consigne la tentative, l'écrit vraiment, puis refuse.
     *
     * **Le `flush()` est la moitié de la méthode.** L'exception qui part d'ici traverse le
     * contrôleur jusqu'à un `422`, et rien ne persistera derrière elle : une ligne laissée dans
     * l'unité de travail serait perdue au premier `clear()`. Elle part donc en base tout de suite,
     * ce qui est sans risque — aucun snapshot n'a été écrit, il n'y a pas d'état à moitié appliqué
     * qu'un `flush()` pourrait figer.
     *
     * **`$code` traverse sans être traduit.** Un refus qui remonte du moteur garde le sien : le
     * réécrire en fonction de l'endroit où il a été rattrapé ferait dire à l'API autre chose qu'à
     * la règle. Les refus que cette classe lève elle-même nomment le leur au
     * point de refus, jamais dans ce puits — voir `RefusalCode`.
     *
     * @param list<array<string,mixed>> $alternatives
     * @param string                    $code          une valeur de `RefusalCode`, opaque au Core
     *
     * @throws SessionActionRefusedException
     */
    private function refuse(
        GameSession $session,
        GameSnapshot $latest,
        int $bySeat,
        string $actionId,
        AwaitingKind $kind,
        array $alternatives,
        string $message,
        string $rule,
        string $code,
    ): never {
        $this->decisions->refuse($session, $latest->getSequence(), new RecordedDecision(
            seatIndex: $bySeat,
            controller: SeatController::Human,
            kind: $kind->value,
            rule: $rule,
            actionId: $actionId,
            alternatives: $alternatives,
        ), $message, $code);

        $this->entityManager->flush();

        throw new SessionActionRefusedException($message, $rule, $code);
    }
}
