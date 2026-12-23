<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

use App\Core\Contract\NativeGameEngineInterface;
use App\Core\Game\Entity\Game;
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
        $envelope = ['contract' => NativeEngineClient::CONTRACT, 'content' => NativeEngineClient::CONTENT];
        $reply = $this->client->post($route->value, json_encode($envelope + $request, \JSON_THROW_ON_ERROR));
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

        return new NativeGameAnswer($outcome, $payload, $reply->timings);
    }
}
