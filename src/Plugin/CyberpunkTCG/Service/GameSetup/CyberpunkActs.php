<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * `projection.acts` — what the buttons of VOS GESTES say (cyberpunk E9/5.25.1, ADR 0826, ADR 0827), derived at each
 * reading from the offer served to the seat and never stored, so that the screen counts and composes nothing.
 *
 * <a id="les-gestes"></a>
 * `null` unless the Main Phase request is open and served to the seat reading (its `legalActions`); otherwise
 * `{play, sell, call, attack, effects}`, each gesture `null` when the offer holds none of its kinds:
 *
 * - `play` — `{count, text}`: the cards of the hand a `play_*` offer designates first (4.5, 4.6, 4.10, 4.14), each
 *   once — « 5 jouables dans votre main »;
 * - `sell` — `{count, text}`: the cards a `sell_for_turn` offer designates (8.11.1, once a turn) — « 1 fois par tour ·
 *   4 cartes à Sell Tag »;
 * - `call` — `{cost, text}`: the price the `call_legend` offers serve (`legalActions[].cost`, 11.14.2.1) when they
 *   all serve the same, `null` otherwise — « 1 €$ · retourner une Legend face cachée », the price left out when
 *   `cost` is `null`;
 * - `attack` — `{count, cards, text}`: the Units an `attack` offer designates first (8.15), each once, and their
 *   printed names — « 2 prêtes sans Lag : Coureuse, Garde du corps »;
 * - `effects` — one entry per `activate` offer, in the order served (8.14, 10.18):
 *   `{id, card, line, label, text}`, the offer's identifier, the card and line it designates, « Effet {cost} · {printed
 *   name} » (`{cost}` the printed cost of the line, `Ability::$cost['text']`, « {Spend} ») and the printed text of the
 *   line, its cost left out when it begins with it — the English of the CardAst, the only text a line has.
 *
 * Built from the offer AS SERVED to that seat (`CyberpunkSeatMask::actions()`): a card it does not see is a name by
 * place there, which the state never resolves, so nothing hidden is named — a face-down Legend of `call_legend` is
 * counted in no phrase and named in none.
 */
final class CyberpunkActs
{
    /** The phrases of the design target (`cp-board-kit.html`, `cp-acts`), in French like every label served. */
    private const string PLAY = '%d %s dans votre main';
    private const string SELL = '1 fois par tour · %d %s à Sell Tag';
    private const string CALL = 'retourner une Legend face cachée';
    private const string ATTACK = '%d %s sans Lag : %s';
    private const string EFFECT = 'Effet%s · %s';

    /**
     * @param list<array<string, mixed>> $served the offer as `CyberpunkSeatMask::actions()` serves it to `$viewer`
     *
     * @return array<string, mixed>
     */
    public static function of(array $served, GameState $state, int $viewer, CyberpunkCards $cards): array
    {
        $firsts = static fn (array $kinds): array => array_values(array_unique(array_map(
            static fn (array $offer): string => (string) $offer['designates'][0],
            array_filter($served, static fn (array $offer): bool => \in_array($offer['kind'], $kinds, true)
                && [] !== $offer['designates']),
        )));
        $play = $firsts(['play_unit', 'play_gear', 'play_program', 'play_legend']);
        $sell = $firsts(['sell_for_turn']);
        $attack = $firsts(['attack']);

        return [
            'play' => [] === $play ? null : [
                'count' => \count($play),
                'text' => sprintf(self::PLAY, \count($play), self::plural(\count($play), 'jouable')),
            ],
            'sell' => [] === $sell ? null : [
                'count' => \count($sell),
                'text' => sprintf(self::SELL, \count($sell), self::plural(\count($sell), 'carte')),
            ],
            'call' => self::call($served),
            'attack' => [] === $attack ? null : [
                'count' => \count($attack),
                'cards' => $attack,
                'text' => sprintf(
                    self::ATTACK,
                    \count($attack),
                    self::plural(\count($attack), 'prête'),
                    implode(', ', array_filter(array_map(
                        static fn (string $id): ?string => self::name($state, $viewer, $id, $cards),
                        $attack,
                    ))),
                ),
            ],
            'effects' => self::effects($served, $state, $viewer, $cards),
        ];
    }

    /**
     * @param list<array<string, mixed>> $served
     *
     * @return array{cost: int|null, text: string}|null
     */
    private static function call(array $served): ?array
    {
        $offers = array_filter($served, static fn (array $offer): bool => 'call_legend' === $offer['kind']);
        if ([] === $offers) {
            return null;
        }
        $costs = array_values(array_unique(array_map(
            static fn (array $offer): mixed => $offer['cost'] ?? null,
            $offers,
        )));
        $cost = 1 === \count($costs) && \is_int($costs[0]) ? $costs[0] : null;

        return ['cost' => $cost, 'text' => null === $cost ? self::CALL : $cost . ' €$ · ' . self::CALL];
    }

    /**
     * @param list<array<string, mixed>> $served
     *
     * @return list<array{id: string, card: string, line: int, label: string, text: string}>
     */
    private static function effects(array $served, GameState $state, int $viewer, CyberpunkCards $cards): array
    {
        $effects = [];
        foreach ($served as $offer) {
            if ('activate' !== $offer['kind'] || 2 !== \count($offer['designates'])) {
                continue;
            }
            [$id, $designation] = $offer['designates'];
            $card = self::card($state, $viewer, (string) $id);
            $index = Designation::indexOf('l', (string) $designation);
            $line = null;
            foreach (null === $card ? [] : $cards->abilities()->abilities($card->card)->lines as $one) {
                $line = $one->index === $index && LineGenre::Activated === $one->genre ? $one : $line;
            }
            if (null === $card || null === $line) {
                continue;
            }
            $cost = (string) ($line->ability?->cost['text'] ?? '');
            $text = '' !== $cost && str_starts_with($line->text, $cost)
                ? ltrim(substr($line->text, \strlen($cost)), " :\u{00a0}")
                : $line->text;
            $effects[] = [
                'id' => (string) $offer['id'],
                'card' => $card->id,
                'line' => $line->index,
                'label' => sprintf(
                    self::EFFECT,
                    '' === $cost ? '' : ' ' . $cost,
                    $cards->corpus()->card($card->card)->name,
                ),
                'text' => $text,
            ];
        }

        return $effects;
    }

    /** The printed name of a card of the seat's field or Legends area it sees, `null` for a name by place. */
    private static function name(GameState $state, int $viewer, string $id, CyberpunkCards $cards): ?string
    {
        $card = self::card($state, $viewer, $id);

        return null === $card ? null : $cards->corpus()->card($card->card)->name;
    }

    /** A face-up card of the seat's field or Legends area, by the identity served; `null` for a name by place. */
    private static function card(GameState $state, int $viewer, string $id): ?CardInstance
    {
        foreach ([ZoneKind::Field, ZoneKind::Legends] as $zone) {
            foreach ($state->seat($viewer)->cards($zone) as $card) {
                if ($id === $card->id && $card->faceUp) {
                    return $card;
                }
            }
        }

        return null;
    }

    private static function plural(int $count, string $word): string
    {
        return $count > 1 ? $word . 's' : $word;
    }
}
