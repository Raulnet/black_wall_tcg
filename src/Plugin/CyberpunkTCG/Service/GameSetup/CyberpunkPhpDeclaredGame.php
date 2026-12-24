<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\SeatRequest;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;

/**
 * [The start of a declared game](CyberpunkDeclaredEngine.php) computed by the PHP engine (cyberpunk E8/4.5): judged by
 * `DeclaredGame::of()`, followed by `DeclaredGame::reach()` with the reader of the cards, so that a point of the turn is
 * reached through its Main Phase answers (E8/2.11), resumed by `Declaration::resumedAfter()`. It leaves with that engine
 * (E12/5.3).
 */
final readonly class CyberpunkPhpDeclaredGame
{
    public function __construct(private CyberpunkSessionSetup $setup, private CyberpunkCards $cards)
    {
    }

    /**
     * @param array<int, SeatRequest> $seats
     * @param array<mixed>            $declaration
     *
     * @throws \App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused malformed, or naming what the decks do not hold
     */
    public function atOrigin(array $seats, array $declaration): CyberpunkDeclaredStart
    {
        $read = Declaration::fromArray($declaration);
        $origin = $this->setup->origin($seats, null);
        DeclaredGame::of($origin, $read);

        return new CyberpunkDeclaredStart(self::payload($origin), self::payload($origin), $read->toArray());
    }

    /**
     * @param array<int, SeatRequest> $seats
     * @param array<mixed>            $declaration
     *
     * @throws \App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused also when it does not pass through the point
     */
    public function atPoint(array $seats, array $declaration, CyberpunkStatePayload $point): CyberpunkDeclaredStart
    {
        $state = GameStateVersion::read($point->version, $point->payload);
        $origin = $this->setup->origin($seats, null);
        $read = Declaration::fromArray($declaration);
        $declared = DeclaredGame::of($origin, $read, $this->cards->reader(), $this->cards->abilities());

        return new CyberpunkDeclaredStart(
            self::payload($origin),
            self::payload($state),
            $read->resumedAfter($declared->reach($state))->toArray(),
        );
    }

    private static function payload(GameState $state): CyberpunkStatePayload
    {
        return new CyberpunkStatePayload(GameStateVersion::CURRENT, $state->toArray());
    }
}
