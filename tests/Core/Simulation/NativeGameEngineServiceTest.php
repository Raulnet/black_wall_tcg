<?php

declare(strict_types=1);

namespace App\Tests\Core\Simulation;

use App\Core\Contract\NativeGameEngineInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Core\Simulation\Service\NativeGameEngineService;
use PHPUnit\Framework\TestCase;

/**
 * **« Ce jeu n'a pas de moteur natif », « son moteur ne répond pas » et la réponse servie sont trois réponses** : le
 * seul contrat de ce service. Aucun jeu du dépôt n'est nommé ici, comme il n'en nomme aucun.
 */
final class NativeGameEngineServiceTest extends TestCase
{
    public function test_a_game_without_a_native_engine_gets_null_and_no_engine_is_asked(): void
    {
        $service = new NativeGameEngineService([
            self::engine('un-autre', static fn (): never => self::fail('le moteur d\'un autre jeu est interrogé')),
        ]);
        $game = self::game('sans-moteur');

        self::assertFalse($service->supports($game));
        self::assertNull($service->ask($game, NativeGameRoute::Play, []));
    }

    public function test_an_engine_that_does_not_answer_is_supported_and_throws(): void
    {
        $service = new NativeGameEngineService([
            self::engine('un-jeu', static fn (): never => throw new NativeGameEngineUnavailable('éteint')),
        ]);
        $game = self::game('un-jeu');

        self::assertTrue($service->supports($game), 'le jeu a un moteur, qu\'il réponde ou non');
        $this->expectException(NativeGameEngineUnavailable::class);
        $this->expectExceptionMessage('éteint');
        $service->ask($game, NativeGameRoute::Play, []);
    }

    public function test_the_engine_of_the_game_answers_and_its_payload_is_carried_untouched(): void
    {
        $asked = [];
        $answer = new NativeGameAnswer(NativeGameOutcome::Refused, ['une clef du jeu' => [1, null]]);
        $service = new NativeGameEngineService([
            self::engine('un-autre', static fn (): never => self::fail('le moteur d\'un autre jeu est interrogé')),
            self::engine('un-jeu', static function (NativeGameRoute $route, array $request) use (&$asked, $answer) {
                $asked[] = [$route, $request];

                return $answer;
            }),
        ]);

        self::assertSame($answer, $service->ask(self::game('un-jeu'), NativeGameRoute::Answer, ['état' => 7]));
        self::assertSame([[NativeGameRoute::Answer, ['état' => 7]]], $asked);
    }

    /** @param \Closure(NativeGameRoute, array<string, mixed>): NativeGameAnswer $ask */
    private static function engine(string $slug, \Closure $ask): NativeGameEngineInterface
    {
        return new readonly class ($slug, $ask) implements NativeGameEngineInterface {
            public function __construct(private string $slug, private \Closure $ask)
            {
            }

            public function supports(Game $game): bool
            {
                return $this->slug === $game->getSlug();
            }

            public function ask(NativeGameRoute $route, array $request): NativeGameAnswer
            {
                return ($this->ask)($route, $request);
            }
        };
    }

    private static function game(string $slug): Game
    {
        return (new Game())->setName($slug)->setSlug($slug);
    }
}
