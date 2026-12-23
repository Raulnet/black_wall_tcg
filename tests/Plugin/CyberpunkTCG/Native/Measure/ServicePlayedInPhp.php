<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Service\NativeGameEngineService;
use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Native\CyberpunkNativeGameEngine;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameMeasure;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGamePlayer;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityReplay;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The service `engine` faked for the bridge (cyberpunk E11/4.3): a simulated HTTP client whose `play`, `advance` and
 * `answer` are played by the PHP engine and written as the parity harness expects the Rust to write them
 * (`ParityBodies`). What the bridge measures on it is therefore what `GameMeasure` measures, unless the bridge counts
 * wrong; that the real service answers the same bytes is the parity harness's proof, not this one's.
 *
 * `$alter` changes a `result` before it is sent (its route, the result decoded): an engine that errs.
 */
final readonly class ServicePlayedInPhp
{
    private AbilityCharacteristics $cards;

    private ?Abilities $abilities;

    /** @param \Closure(string, array<string, mixed>): array<string, mixed>|null $alter */
    public function __construct(bool $withAbilities = true, private ?\Closure $alter = null)
    {
        $this->cards = Corpus::cards();
        $this->abilities = $withAbilities ? $this->cards->abilities() : null;
    }

    public function measure(): NativeGameMeasure
    {
        return self::over($this->respond(...));
    }

    /** The measure over a simulated HTTP client. */
    public static function over(\Closure|MockResponse $service): NativeGameMeasure
    {
        return new NativeGameMeasure(self::player($service));
    }

    /** The bridge over a simulated HTTP client. */
    public static function player(\Closure|MockResponse $service): NativeGamePlayer
    {
        $client = new NativeEngineClient(new MockHttpClient($service));

        return new NativeGamePlayer(new NativeGameEngineService([new CyberpunkNativeGameEngine($client)]));
    }

    /** @param array<string, mixed> $options */
    private function respond(string $method, string $url, array $options): MockResponse
    {
        $body = json_decode((string) $options['body'], true, flags: \JSON_THROW_ON_ERROR);
        $route = basename($url);
        $result = match ($route) {
            'play' => $this->play($body),
            'advance' => $this->advance(self::state($body)),
            'answer' => $this->answer(self::state($body), $body['seat'], $body['action']),
            default => throw new \LogicException('The bridge never asks ' . $route),
        };
        if (null !== $this->alter) {
            $decoded = json_decode($result, true, flags: \JSON_THROW_ON_ERROR);
            $result = ParityBodies::json(($this->alter)($route, $decoded));
        }

        return new MockResponse('{"contract":"1.0","content":"1.0","result":' . $result . '}');
    }

    private function advance(GameState $state): string
    {
        $step = $this->referee($state)->advance($state);

        return null === $step
            ? ParityBodies::atRest(ParityBodies::json($state->toArray()))
            : ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray()));
    }

    private function answer(GameState $state, int $seat, string $action): string
    {
        $answer = $this->referee($state)->answer($state, $seat, $action);

        return ParityBodies::answered($answer, ParityBodies::json($answer->state->toArray()));
    }

    /** @param array<string, mixed> $body */
    private function play(array $body): string
    {
        $reader = new GameDeckReader($this->cards->corpus());
        [$first, $second] = array_column($body['decks'], 'list');
        $replay = new ParityReplay(GameOrigin::of($reader->read($first), $reader->read($second), $body['seed']));
        $referee = $this->referee($replay->state);
        while (null === $replay->state->result) {
            $step = $referee->advance($replay->state);
            if (null !== $step) {
                $after = ParityBodies::json($step->state->toArray());
                $entry = '{"step":' . ParityBodies::json($step->toArray()) . ',"state":' . $after . '}';
                $replay->moved($step->state, $after, $entry);
                continue;
            }
            $offer = $referee->offer($replay->state) ?? throw new \LogicException('Nothing asked.');
            $action = CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
            $answer = $referee->answer($replay->state, $offer->request->seat, $action);
            $fact = $answer->fact ?? throw new \LogicException((string) $answer->verdict->reason);
            $after = ParityBodies::json($answer->state->toArray());
            $entry = '{"fact":' . ParityBodies::json($fact->toArray()) . ',"state":' . $after . '}';
            $replay->moved($answer->state, $after, $entry, $fact);
        }

        return ParityBodies::played(
            $replay->origin,
            '[' . implode(',', $replay->facts) . ']',
            $replay->json,
            $replay->fingerprint(),
        );
    }

    private function referee(GameState $state): Referee
    {
        return Referee::for($state, null, $this->cards, $this->abilities);
    }

    /** @param array<string, mixed> $body */
    private static function state(array $body): GameState
    {
        return GameStateVersion::read($body['state']['version'], $body['state']['payload']);
    }
}
