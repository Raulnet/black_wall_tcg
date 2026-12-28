<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

use App\Core\Contract\NativeGameEngineInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * <a id="le-pont"></a>
 * The native engine of Cyberpunk TCG for the Core (cyberpunk E11/4.3): the Rust service `engine`, asked over HTTP by
 * {@see NativeEngineClient}. It writes the envelope, reads the status (`native/core/CONTRACT.md#reponses`) and hands
 * over the content under its last key, decoded and untouched:
 *
 * | Status | Outcome | Key |
 * |---|---|---|
 * | `200` | `Served` | `result` |
 * | `422` | `Refused` | `refusal` |
 * | `501` | `NotMigrated` | `not_migrated` |
 * | `400` | `Rejected` | `error` |
 * | `500` | `Failed` | `error` |
 *
 * A guard of the engine is a `400`, its name first in the message (`document/engine/http.md#erreurs-nommees`); the `501`
 * is the common contract's, for an engine being ported: this one gives none.
 *
 * `peakMemory`, beside a `result`, is carried beside the answer; an engine that does not write it is read all the same.
 *
 * Anything else — no answer, another status (`404 no_engine`), a body without its key — is
 * {@see NativeEngineUnavailable}: the service is not the one this plugin speaks to.
 *
 * The content survives the decoding to the byte: re-encoded by `json_encode()`, a state gives back what the service
 * wrote, since it writes what `json_encode()` writes (`document/engine/http.md`, « L'écriture à l'octet »).
 */
final readonly class CyberpunkNativeGameEngine implements NativeGameEngineInterface
{
    private const array OUTCOMES = [
        200 => [NativeGameOutcome::Served, 'result'],
        422 => [NativeGameOutcome::Refused, 'refusal'],
        501 => [NativeGameOutcome::NotMigrated, 'not_migrated'],
        400 => [NativeGameOutcome::Rejected, 'error'],
        500 => [NativeGameOutcome::Failed, 'error'],
    ];

    public function __construct(private NativeEngineClient $client)
    {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    public function ask(NativeGameRoute $route, array $request): NativeGameAnswer
    {
        return $this->read($route, $this->client->post($route->value, self::body($request)));
    }

    /**
     * One question whose answer is worth waiting longer than the client does. **This plugin's, not the Core's**, whose
     * contract gives a route no patience of its own: only a campaign asks it (cyberpunk E14/3.3).
     *
     * @param array<string, mixed> $request
     * @param float $timeout in seconds
     * @param CampaignProgress|null $progress asked, the service says where it is while it works
     *                                        ([how](NativeEngineClient.php#au-fil-de-l-eau))
     *
     * @throws NativeEngineUnavailable
     */
    public function askWithin(
        NativeGameRoute $route,
        array $request,
        float $timeout,
        ?CampaignProgress $progress = null,
    ): NativeGameAnswer {
        if (null !== $progress) {
            $body = self::body($request + ['progressEvery' => $progress->every]);

            return $this->read($route, $this->client->postTold($route->value, $body, $timeout, $progress->tell));
        }

        return $this->read($route, $this->client->post($route->value, self::body($request), $timeout));
    }

    /**
     * Several questions at once ([how](NativeEngineClient.php#plusieurs-a-la-fois)), each answer under the key of its
     * request, as soon as it comes. **This plugin's, not the Core's**: its contract asks one question at a time, and
     * only the measure of the speed asks more (cyberpunk E13/3.1).
     *
     * @param list<array<string, mixed>> $requests
     *
     * @return \Generator<int, NativeGameAnswer>
     *
     * @throws NativeEngineUnavailable
     */
    public function askAll(NativeGameRoute $route, array $requests, int $parallel): \Generator
    {
        $replies = $this->client->postAll($route->value, array_map(self::body(...), $requests), $parallel);
        foreach ($replies as $index => $reply) {
            yield $index => $this->read($route, $reply);
        }
    }

    /** @param array<string, mixed> $request */
    private static function body(array $request): string
    {
        $envelope = ['contract' => NativeEngineClient::CONTRACT, 'content' => NativeEngineClient::CONTENT];

        return json_encode($envelope + $request, \JSON_THROW_ON_ERROR);
    }

    private function read(NativeGameRoute $route, NativeEngineReply $reply): NativeGameAnswer
    {
        [$outcome, $key] = self::OUTCOMES[$reply->status] ?? [null, ''];
        $body = json_decode($reply->body, true);
        $payload = \is_array($body) ? $body[$key] ?? null : null;
        if (null === $outcome || !\is_array($payload)) {
            throw NativeEngineUnavailable::outOfContract($this->client->url(), sprintf(
                '/%s/%s rend %d, %s',
                NativeEngineClient::GAME,
                $route->value,
                $reply->status,
                mb_substr($reply->body, 0, 200),
            ));
        }

        $peak = $body['peakMemory'] ?? null;

        return new NativeGameAnswer($outcome, $payload, $reply->timings, \is_int($peak) ? $peak : null);
    }
}
