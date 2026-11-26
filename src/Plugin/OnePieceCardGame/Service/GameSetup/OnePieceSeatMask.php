<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The state as ONE seat may read it (one-piece E5/4.5) — `GameState::toArray()`, its keys where they are, what the seat
 * does not see taken out. The key by key table is `document/engine/state.md#projection`.
 *
 * <a id="cartes"></a>
 * **A card of a secret zone the seat does not see** (`OnePieceHiddenCards`) is served as `{id, hidden: true}` — its
 * name by place, neither its number nor the turn it arrived —, so the count of every zone stays served (3.1.4).
 *
 * <a id="references"></a>
 * **Every other mention of a hidden card is its name by place**: a DON!! holder, the cards of an effect in progress,
 * the designations of a resolving effect, a K.O. awaiting. A mention that would name its number or its effect — an
 * effect queued, an outcome, an effect activated this turn, the effect resolving or applying — is not served at all:
 * its presence alone would say the card has that effect (`document/engine/README.md#trigger-cache`).
 *
 * <a id="retires"></a>
 * **Never served to a seat**: `seed` and `draws` (the game's chance — with them the shuffles, hence both decks and both
 * hands, are recomputed), `policyPicks` (the CPU's own chance, ADR 0372), the request of the OTHER seat (`pending`,
 * `null` for it, the `[Déclenchement]` included) and `battle.checked` (set only for a Life card whose `[Déclenchement]`
 * will be asked). The cards an effect revealed (11.2.1) are served with their number, `resolution.revealed`.
 * **But a public request** (`OnePieceHiddenCards#publique`, the discard of a sixth Character): served to both seats
 * whole — its kind, its seat, the card it is about —, its answers staying with the seat asked (`legalActions`).
 */
final class OnePieceSeatMask
{
    /** @return array<string, mixed> */
    public static function of(GameState $state, int $viewer): array
    {
        $hidden = OnePieceHiddenCards::for($state, $viewer);
        $data = $state->toArray();
        unset($data['seed'], $data['draws'], $data['policyPicks']);
        $public = OnePieceHiddenCards::publicRequest($state);
        if (null !== $state->pending && $state->pending->seat !== $viewer && !$public) {
            $data['pending'] = null;
        }
        if (is_array($data['battle'])) {
            unset($data['battle']['checked']);
            $data['battle'] = self::renamed($data['battle'], ['attacker', 'target'], $hidden);
        }
        $data['effects'] = array_map(static function (array $effect) use ($hidden): array {
            $effect['source']['card'] = $hidden->name($effect['source']['card']);
            $effect['cards'] = array_map($hidden->name(...), $effect['cards']);

            return $effect;
        }, $data['effects']);
        if (is_array($data['resolution'])) {
            $data['resolution'] = self::resolution($data['resolution'], $state, $hidden);
        }
        $data['seats'] = [self::seat($data['seats'][0], $hidden), self::seat($data['seats'][1], $hidden)];

        return $data;
    }

    /**
     * @param array<string, mixed> $seat
     *
     * @return array<string, mixed>
     */
    private static function seat(array $seat, OnePieceHiddenCards $hidden): array
    {
        foreach ($seat['zones'] as $zone => $cards) {
            $seat['zones'][$zone] = array_map(
                static fn (array $card): array => $hidden->hides($card['id'])
                    ? ['id' => $hidden->name($card['id']), 'hidden' => true]
                    : $card,
                $cards,
            );
        }
        $seat['don'] = array_map(
            static fn (array $don): array => self::renamed($don, ['holder'], $hidden),
            $seat['don'],
        );
        if (isset($seat['battled'])) {
            $seat['battled'] = array_map($hidden->name(...), $seat['battled']);
        }

        return $seat;
    }

    /**
     * @param array<string, mixed> $resolution
     *
     * @return array<string, mixed>
     */
    private static function resolution(array $resolution, GameState $state, OnePieceHiddenCards $hidden): array
    {
        $named = static fn (array $entry): bool => !$hidden->hides($entry['card']);
        $resolution['queue'] = array_values(array_filter($resolution['queue'], $named));
        $resolution['outcomes'] = array_values(array_filter($resolution['outcomes'], $named));
        if (isset($resolution['activated'])) {
            $resolution['activated'] = array_values(array_filter($resolution['activated'], $named));
        }
        $current = $resolution['current'];
        if (is_array($current)) {
            $resolution['current'] = $named($current['effect']) ? self::current($current, $hidden) : null;
        }
        if (isset($resolution['knockOut'])) {
            $resolution['knockOut'] = self::knockOut($resolution['knockOut'], $hidden);
        }
        if (isset($resolution['revealed'])) {
            $resolution['revealed'] = self::revealed($state);
        }

        return $resolution;
    }

    /**
     * @param array<string, mixed> $current
     *
     * @return array<string, mixed>
     */
    private static function current(array $current, OnePieceHiddenCards $hidden): array
    {
        foreach ($current['designated'] as $node => $ids) {
            $current['designated'][$node] = array_map($hidden->name(...), $ids);
        }

        return $current;
    }

    /**
     * @param array<string, mixed> $knockOut
     *
     * @return array<string, mixed>
     */
    private static function knockOut(array $knockOut, OnePieceHiddenCards $hidden): array
    {
        $knockOut = self::renamed($knockOut, ['card'], $hidden);
        $knockOut['then'] = array_map($hidden->name(...), $knockOut['then']);
        $knockOut['chosen'] = array_map($hidden->name(...), $knockOut['chosen']);
        if (is_array($knockOut['applying']) && $hidden->hides($knockOut['applying']['card'])) {
            $knockOut['applying'] = null;
        }

        return $knockOut;
    }

    /** @return list<array{id: string, card: string}> the cards revealed since the last fact, with their number */
    private static function revealed(GameState $state): array
    {
        $cards = [...$state->seats[0]->cardsById(), ...$state->seats[1]->cardsById()];
        $revealed = [];
        foreach ($state->resolution->revealed as $id) {
            if (isset($cards[$id])) {
                $revealed[] = ['id' => $id, 'card' => $cards[$id]->cardNumber];
            }
        }

        return $revealed;
    }

    /**
     * @param array<string, mixed> $entry
     * @param list<string>         $keys
     *
     * @return array<string, mixed>
     */
    private static function renamed(array $entry, array $keys, OnePieceHiddenCards $hidden): array
    {
        foreach ($keys as $key) {
            if (is_string($entry[$key] ?? null)) {
                $entry[$key] = $hidden->name($entry[$key]);
            }
        }

        return $entry;
    }
}
