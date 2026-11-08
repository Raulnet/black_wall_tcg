<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Exception\SeedSourceMismatch;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;
use App\Plugin\Riftbound\Game\Random\RandomSource;
use App\Plugin\Riftbound\Game\Random\SeededRandomOperations;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Garde (a) de la task 3.6 — une graine `null` EXIGE une source déclarée, et une source déclarée exige `null`
 * (`RandomSource` `#une-graine-si-et-seulement-si-seedee`, ⚖️ n°10 de l'ADR 0166).
 *
 * Les `DeclaredRandomOperations` d'ici sont construites directement, comme dans `DeclaredRandomOperationsTest` :
 * c'est l'unité de la source, pas un chemin de partie — la fabrique tient `src/`, pas les tests.
 */
final class NullSeedRefusalTest extends KernelTestCase
{
    public function test_set_up_with_a_null_seed_and_no_declared_source_is_refused(): void
    {
        $this->expectException(SeedSourceMismatch::class);
        $this->expectExceptionMessage('requires a declared RandomOperations');

        // Le refus tombe avant toute lecture des listes : deux decks vides suffisent à le prouver.
        $this->gameSetup()->setUp('m-null', null, new Deck(), new Deck());
    }

    public function test_set_up_with_a_declared_source_under_an_integer_seed_is_refused(): void
    {
        $this->expectException(SeedSourceMismatch::class);
        $this->expectExceptionMessage('A declared game has no seed, got 42');

        $this->gameSetup()->setUp('m-both', 42, new Deck(), new Deck(), random: $this->declared());
    }

    public function test_a_boardgame_with_a_null_seed_and_no_declared_source_is_refused(): void
    {
        $this->expectException(SeedSourceMismatch::class);

        Boardgame::newDuel('m', 'a', 'b', null);
    }

    public function test_a_boardgame_with_a_declared_source_under_an_integer_seed_is_refused(): void
    {
        $this->expectException(SeedSourceMismatch::class);

        Boardgame::newDuel('m', 'a', 'b', 0, random: $this->declared());
    }

    /**
     * Une partie déclarée se sérialise (un coureur de scénario peut la lire), mais ce qu'elle écrit ne se reprend
     * pas : sans source déclarée, `rngSeed: null` est le premier cas refusé. Rien ne la rend rejouable par erreur.
     */
    public function test_a_declared_game_serialises_without_a_seed_and_does_not_resume(): void
    {
        $game = Boardgame::newDuel('m', 'a', 'b', null, random: $this->declared());
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($game, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        self::assertNull($state['rngSeed']);
        self::assertSame([], $state['rngOperationCounts']);

        $this->expectException(SeedSourceMismatch::class);
        Boardgame::fromArray($state);
    }

    /** Rien ne change pour une graine entière : le hasard seedé d'aujourd'hui, et `fromArray()` le reprend. */
    public function test_an_integer_seed_stays_seeded_and_resumes(): void
    {
        self::assertInstanceOf(SeededRandomOperations::class, RandomSource::resolve(7, null));

        $game = Boardgame::newDuel('m', 'a', 'b', 7);
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($game, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(7, $state['rngSeed']);
        self::assertSame(7, Boardgame::fromArray($state)->rngSeed);
    }

    private function gameSetup(): RiftboundGameSetup
    {
        $setup = static::getContainer()->get(RiftboundGameSetup::class);
        \assert($setup instanceof RiftboundGameSetup);

        return $setup;
    }

    private function declared(): DeclaredRandomOperations
    {
        return new DeclaredRandomOperations([], [], []);
    }
}
