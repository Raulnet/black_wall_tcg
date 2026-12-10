<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactNodes;
use App\Plugin\CyberpunkTCG\Game\Ability\Capability;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Ability\HandAbilities;

/**
 * States of an effect resolving, declared by hand for the requests of the effects (cyberpunk E8/1.8): the board of
 * {@see TurnStates::main()} (seat 0's turn 3), the effect 1 of `s0-m5` (`unit-3`) resolving at `$next`, and the
 * request open. The line it resolves is written as the CardAst writes it, read by `ArtifactNodes`, and served by
 * {@see HandAbilities} under the card `unit-3`.
 */
final class EffectStates
{
    /**
     * @param list<Binding> $done
     */
    public static function resolving(
        RequestKind $kind,
        int $seat = 0,
        string $next = 'effects.0',
        array $done = [],
    ): GameState {
        $effect = new EffectInstance(1, 0, self::source(), 0);

        return TurnStates::main()
            ->withEffects(new Effects(1, [], new Resolution($effect, $next, $done)))
            ->withRequest(new PendingRequest($seat, $kind));
    }

    /** Seat 0 has `$count` effects pending, nothing resolving, and is asked which it resolves first (10.12). */
    public static function pending(int $count): GameState
    {
        $pending = array_map(
            static fn (int $id): EffectInstance => new EffectInstance($id, 0, self::source(), 0, 0),
            range(1, $count),
        );

        return TurnStates::main()
            ->withEffects(new Effects($count, $pending))
            ->withRequest(new PendingRequest(0, RequestKind::OrderEffects));
    }

    public static function source(): EffectSource
    {
        return new EffectSource('s0-m5', 'unit-3', 0, 0, ZoneKind::Field, true, 0);
    }

    /**
     * The abilities of `unit-3`: ONE line, its ability as a CardAst writes it.
     *
     * @param list<array<string, mixed>> $effects
     * @param list<string>               $carries `dimension:value`, besides its genre
     * @param array<string, mixed>|null  $cost
     */
    public static function abilities(
        array $effects,
        LineGenre $genre = LineGenre::Triggered,
        ?array $cost = null,
        array $carries = [],
        string $card = 'unit-3',
    ): HandAbilities {
        $ability = ArtifactNodes::ability(['effects' => $effects, 'cost' => $cost]);
        $line = new AbilityLine(
            0,
            'line 0',
            $genre,
            null,
            ability: $ability,
            carries: array_map(Capability::of(...), ['genre:' . $genre->value, ...$carries]),
        );

        return new HandAbilities([$card => HandAbilities::card($card, [$line])]);
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    public static function instruction(string $verb, array $fields = []): array
    {
        return ['kind' => 'instruction', 'verb' => $verb, 'text' => $verb . ' it', ...$fields];
    }
}
