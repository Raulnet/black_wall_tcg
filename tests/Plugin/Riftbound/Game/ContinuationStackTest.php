<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\Play\ContinuationKind;
use App\Plugin\Riftbound\Game\Play\Continuations;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Player;
use PHPUnit\Framework\TestCase;

/**
 * **La PILE de continuations** (task-124 T1, schéma 1.49, ADR 0070).
 *
 * Ce que ce fichier tient est ce qu'un enregistrement plat ne pouvait pas dire, et **rien de plus** :
 * les neuf arrêts, leurs énumérateurs et les identifiants d'action ne sont pas touchés ici — ils
 * opèrent sur la TÊTE, qui est ce qu'ils lisaient déjà ({@see Continuations} `#la-tete`).
 */
final class ContinuationStackTest extends TestCase
{
    /**
     * **Un payload 1.48 se relit comme une pile d'UNE frame**, et c'est la lecture EXACTE.
     *
     * `suspendResolution()` refusait alors la seconde plutôt que de l'empiler (340.1, 321), et le
     * seul chemin qui en demanderait deux — un SORT joué en résolution (420.3) — était refusé à la
     * compilation. Aucun plateau antérieur ne peut donc porter plus d'une frame.
     */
    public function test_a_1_48_payload_reads_as_a_stack_of_one_frame(): void
    {
        $payload = $this->payloadOf($this->game());
        unset($payload['continuations']);
        $payload['suspended'] = [
            'instanceId' => 'i-spell',
            'seatIndex' => 1,
            'stepIndex' => 2,
            'remaining' => 3,
            'stage' => SuspensionStage::Resolution->value,
        ];

        $board = Boardgame::fromArray($payload);

        self::assertCount(1, $board->continuations(), 'une frame, exactement');
        $head = $board->suspendedResolution();
        self::assertNotNull($head);
        self::assertSame('i-spell', $head->instanceId);
        self::assertSame(3, $head->remaining);
        self::assertNull($head->awaitsChainItem, '1.48 ne pouvait porter aucune frame parquée');
    }

    /** Un payload 1.48 SANS `suspended` se relit comme une pile VIDE, pas comme une frame nulle. */
    public function test_a_1_48_payload_without_a_suspension_reads_as_an_empty_stack(): void
    {
        $payload = $this->payloadOf($this->game());
        unset($payload['continuations'], $payload['suspended']);

        $board = Boardgame::fromArray($payload);

        self::assertCount(0, $board->continuations());
        self::assertNull($board->suspendedResolution());
    }

    /** La clef est TOUJOURS présente, `[]` compris : « rien ne s'est interrompu » est une réponse. */
    public function test_the_key_is_always_present_even_empty(): void
    {
        $payload = $this->payloadOf($this->game());

        self::assertArrayHasKey('continuations', $payload);
        self::assertSame([], $payload['continuations']);
        self::assertArrayNotHasKey('suspended', $payload, '1.49 n’écrit pas deux vérités sur l’arrêt');
    }

    /** Une frame porte sa SORTE, et c'est le discriminant que la relecture lit en premier. */
    public function test_a_frame_carries_its_kind(): void
    {
        $game = $this->game();
        $game->suspendResolution(new SuspendedResolution('i-spell', 0, 1, 2, SuspensionStage::Predict));

        $payload = $this->payloadOf($game);

        self::assertCount(1, $payload['continuations']);
        self::assertSame(ContinuationKind::Resolution->value, $payload['continuations'][0]['kind']);
        self::assertArrayNotHasKey(
            'awaitsChainItem',
            $payload['continuations'][0],
            'ABSENTE quand la frame n’est pas parquée, jamais `null` écrit',
        );
    }

    /** **La relecture LÈVE sur une sorte inconnue**, la stance des dix autres `from()`. */
    public function test_an_unknown_continuation_kind_throws(): void
    {
        $payload = $this->payloadOf($this->game());
        $payload['continuations'] = [['kind' => 'une_troisieme_sorte', 'instanceId' => 'x', 'seatIndex' => 0, 'stepIndex' => 0, 'remaining' => 1]];

        $this->expectException(\ValueError::class);

        Boardgame::fromArray($payload);
    }

    /**
     * **`combat_cleanup` se relit sans jamais avoir été écrite** — elle n'a aucun producteur, donc
     * un payload qui en porterait une viendrait d'un moteur que ce dépôt n'a pas écrit
     * ({@see ContinuationKind} `#une-seule-est-ecrite`).
     */
    public function test_the_combat_cleanup_kind_has_no_reader(): void
    {
        $this->expectException(\ValueError::class);

        Continuations::fromArray([['kind' => ContinuationKind::CombatCleanup->value]]);
    }

    /**
     * **Une frame PARQUÉE n'attend personne**, et elle survit à l'aller-retour avec ce qu'elle
     * attend ({@see SuspendedResolution} `#parquee`).
     */
    public function test_a_parked_frame_awaits_nobody_and_round_trips(): void
    {
        $game = $this->game();
        $game->parkResolution(SuspendedResolution::awaitingSpell('i-source', 0, 3, 'i-spell'));

        $head = $this->roundTrip($game)->suspendedResolution();

        self::assertNotNull($head);
        self::assertTrue($head->isParked());
        self::assertSame('i-spell', $head->awaitsChainItem);
        self::assertNull($head->awaitedSeat(), 'personne n’est attendu : la Chain a le sol');
        self::assertTrue($head->isAnswered(), 'rien n’est dû');
    }

    /**
     * **La TÊTE est la question ouverte, et elle seule** : une frame empilée par-dessus une frame
     * parquée devient ce que `suspendedResolution()` rend.
     */
    public function test_the_head_is_the_open_question(): void
    {
        $game = $this->game();
        $game->parkResolution(SuspendedResolution::awaitingSpell('i-source', 0, 3, 'i-spell'));
        $game->suspendResolution(new SuspendedResolution('i-spell', 1, 0, 2, SuspensionStage::Resolution));

        self::assertCount(2, $game->continuations());
        self::assertSame('i-spell', $game->suspendedResolution()?->instanceId);
        self::assertSame(1, $game->continuations()->awaitedSeat());

        // Une désignation répondue ne touche que la tête.
        $game->answerSuspendedResolution();
        self::assertSame(1, $game->suspendedResolution()?->remaining);
        self::assertCount(2, $game->continuations());

        // La tête part, la frame parquée redevient ce que le plateau porte.
        $game->clearSuspendedResolution();
        self::assertCount(1, $game->continuations());
        self::assertSame('i-source', $game->suspendedResolution()?->instanceId);
    }

    /**
     * **`clearFinishedResolution()` ne dépile jamais une frame PARQUÉE** — elle appartient à un
     * autre item ({@see Boardgame::clearFinishedResolution()} `#la-frame-de-litem-qui-finit`).
     */
    public function test_a_finished_resolution_never_pops_a_parked_frame(): void
    {
        $game = $this->game();
        $game->parkResolution(SuspendedResolution::awaitingSpell('i-source', 0, 3, 'i-spell'));

        $game->clearFinishedResolution();

        self::assertCount(1, $game->continuations(), 'la résolution extérieure attend toujours');
    }

    /** **340.1 — deux questions ouvertes en même temps restent une `LogicException`.** */
    public function test_two_open_questions_still_throw(): void
    {
        $game = $this->game();
        $game->suspendResolution(new SuspendedResolution('i-spell', 0, 0, 1));

        $this->expectException(\LogicException::class);

        $game->suspendResolution(new SuspendedResolution('i-other', 0, 0, 1));
    }

    /** @return array<string, mixed> */
    private function payloadOf(Boardgame $game): array
    {
        /** @var array<string, mixed> $payload */
        $payload = json_decode(json_encode($game, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        return $payload;
    }

    private function roundTrip(Boardgame $game): Boardgame
    {
        return Boardgame::fromArray($this->payloadOf($game));
    }

    private function game(): Boardgame
    {
        return new Boardgame(
            'm-124',
            GameMode::Duel1v1,
            8,
            [new Player(0, 'A'), new Player(1, 'B')],
            [],
            0,
            42,
        );
    }
}
