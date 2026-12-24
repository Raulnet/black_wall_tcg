<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Asked;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\HeldCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkAwaiting;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkBoard;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkEffectsView;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkHiddenCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkOfferPrices;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkOptionTexts;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatReadings;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionState;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStateNames;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * What a seat reads of the effects — cyberpunk E8/4.8: eight whole games of the pure engine with their effects, each
 * list once at each seat (a ring over `Resources/Decks/`, seed 2026), read at every rank by both seats as the routes
 * serve them — the masked state, the masked board, `projection.effects`, `awaiting`, the masked offer (its prices),
 * the masked step and, since E9/4.2, `costs`, `cards` and `result`. No identity of a card hidden to the seat is
 * served, a card an effect shows it is (B12), the queue is the order the engine opens, an answer to an effect says
 * what it answered. Without a base.
 *
 * Since E9/5.43, nor the corpus card (its slug) nor the printed name of a card hidden to the seat is served in
 * `awaiting` or in the step: before it, the ring served `revealed.expired[].card` of Mox Inciters gone to a deck
 * (hanako_control_bbg against ideal_blue_mono_bbb, turn 7) and the `printed` of the `finish_effect` of Modded Kusanagi
 * returned to its owner's hand by its own line (ideal_blue_mono_bbb against ola_rrg, turn 11). Since E9/5.44 the guard
 * also reads the board, and the printed text of a hidden card's instruction (`awaiting.effect.text`); nothing printed
 * is served beside a source the seat does not see — the ring produces neither case, `CyberpunkHiddenEffectSourceTest`
 * holds both.
 *
 * The 64 ordered pairs were swept once while the fiche was written: 23 identities were served by a step
 * (`revealed.expired`, `finish_effect`) and the board one (the source of a Power modifier bottom-decked), none since [the floor of a step](../../../../../src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSeatMask.php#plancher-du-pas).
 */
final class CyberpunkEffectRequestProjectionTest extends TestCase
{
    private const int SEED = 2026;

    public function test_eight_games_with_effects_serve_no_hidden_card_and_every_effect_request(): void
    {
        $cards = new CyberpunkCards();
        $lists = Corpus::lists();
        $asked = [];
        $sighted = 0;
        foreach ($lists as $index => $first) {
            $second = $lists[($index + 1) % \count($lists)];
            [$games, $seen] = self::play($first . ' against ' . $second, Setups::origin($first, $second, self::SEED), $cards);
            $sighted += $seen;
            foreach ($games as $kind => $count) {
                $asked[$kind] = ($asked[$kind] ?? 0) + $count;
            }
        }

        foreach (['optional_effect', 'choose_targets', 'choose_option', 'choose_number', 'order_effects'] as $kind) {
            self::assertGreaterThan(0, $asked[$kind] ?? 0, $kind . ' is asked in the ring');
        }
        self::assertGreaterThan(0, $asked['activate'] ?? 0, 'an effect is activated');
        self::assertGreaterThan(0, $sighted, 'a card is searched, looked at or revealed');
    }

    /** @return array{0: array<string, int>, 1: int} the effect requests answered by kind, and the cards shown */
    private static function play(string $pair, GameState $state, CyberpunkCards $cards): array
    {
        $abilities = $cards->abilities();
        $referee = Referee::for($state, null, $cards->reader(), $abilities);
        $profile = CpuBehaviour::Baseline->profile();
        $asked = [];
        $sighted = 0;
        while (null === $state->result) {
            self::assertLessThan(200, $state->turn, $pair . ': no end');
            $step = $referee->advance($state);
            $offer = null === $step ? $referee->offer($state) : null;
            foreach ([0, 1] as $viewer) {
                $sighted += self::assertServed($pair, $state, $offer, $viewer, $cards);
            }
            if (null !== $step) {
                self::assertTheQueueIsTheOrderOpened($pair, $state, $step, $abilities);
                $after = $step->state;
                $view = CyberpunkStepView::imposed($step, $state);
            } else {
                \assert($offer instanceof Offer);
                $actionId = $profile->answer($offer)->actionId;
                $answer = $referee->answer($state, $offer->request->seat, $actionId);
                $fact = $answer->fact ?? self::fail($pair . ': baseline answered off its offer');
                $after = $answer->state;
                $view = CyberpunkStepView::answer($fact, 'baseline', $state, $after, $answer->paid, $answer->skipped);
                $kind = $offer->request->kind;
                if ($kind->isEffect()) {
                    $asked[$kind->value] = ($asked[$kind->value] ?? 0) + 1;
                    self::assertSame($fact->action->designates, $view['chosen']);
                    self::assertSame(RequestKind::OrderEffects === $kind, null === $view['about'], $pair);
                } elseif (str_contains($actionId, 'activate')) {
                    $asked['activate'] = ($asked['activate'] ?? 0) + 1;
                }
            }
            foreach ([0, 1] as $viewer) {
                $masked = CyberpunkSeatMask::step($view, $state, $after, $viewer, $abilities);
                self::assertNoHiddenIdentity($pair, ['step' => $masked], [$state, $after], $viewer, $abilities);
                self::assertNoHiddenPrint($pair, ['step' => $masked], [$state, $after], $viewer, $cards);
            }
            $state = $after;
        }

        return [$asked, $sighted];
    }

    /** @return int the cards an effect shows this seat, each served by its identity in `effects.sights` */
    private static function assertServed(
        string $pair,
        GameState $state,
        ?Offer $offer,
        int $viewer,
        CyberpunkCards $cards,
    ): int {
        $abilities = $cards->abilities();
        $effects = CyberpunkEffectsView::of($state, $viewer, $abilities);
        self::assertLineTexts($pair, $effects, $abilities);
        $masked = CyberpunkSeatMask::state($state, $viewer, $abilities);
        $board = CyberpunkBoard::of($state, $cards->reader(), $abilities);
        $served = [
            'state' => $masked,
            'effects' => $effects,
            'board' => CyberpunkSeatMask::board($board, $state, $viewer, $abilities),
            ...CyberpunkSeatReadings::of($state, $viewer, $masked, $cards), // E9/4.2: costs, cards, result
        ];
        if (null !== $offer) {
            $request = $offer->toArray()['request'];
            $served['awaiting'] = self::named(CyberpunkOptionTexts::of(
                CyberpunkAwaiting::of($request, $state, $viewer, $cards->corpus(), $offer, $abilities),
                CyberpunkSessionState::payload($state),
                $cards->printed(),
            ), $state, $viewer, $cards);
            self::assertOptionTexts($pair, $offer, $served['awaiting'], $state, $abilities);
            if ($offer->request->seat === $viewer) {
                $prices = new CyberpunkOfferPrices($cards->reader(), $abilities);
                $served['legalActions'] = CyberpunkSeatMask::actions($offer, $state, $viewer, $abilities, $prices);
                self::assertOptionalCost($pair, $offer, $served['legalActions'], $state, $abilities);
                if ($offer->served) {
                    self::assertSame(
                        array_map(static fn ($action): string => $action->kind->value, $offer->actions),
                        array_map(static fn (array $action): string => $action['kind'], $served['legalActions']),
                        $pair . ': an effect request keeps its served order',
                    );
                }
            }
        }
        self::assertNoHiddenIdentity($pair, $served, [$state], $viewer, $abilities);
        self::assertNoHiddenPrint(
            $pair,
            ['awaiting' => $served['awaiting'] ?? null, 'board' => $served['board']],
            [$state],
            $viewer,
            $cards,
        );
        $shown = array_keys(array_filter(
            Sights::of($state, $abilities),
            static fn (array $seats): bool => \in_array($viewer, $seats, true),
        ));
        self::assertSame($shown, array_column($effects['sights'], 'card'), $pair . ': the window of B12');

        return \count($shown);
    }

    /**
     * E9/5.26: each effect served names the text of its line, the English of its CardAst — and nothing of a source
     * the seat does not see, `text` following `card` to `null`.
     *
     * @param array<string, mixed> $effects
     */
    private static function assertLineTexts(string $pair, array $effects, Abilities $abilities): void
    {
        $served = [...$effects['queue'], ...array_filter([$effects['resolving'], $effects['suspended']])];
        foreach ($served as $one) {
            if (null === $one['card']) {
                self::assertNull($one['text'], $pair . ': a hidden source has no text');
                continue;
            }
            $lines = array_filter(
                $abilities->abilities($one['card'])->lines,
                static fn ($line): bool => $line->index === $one['line'],
            );
            self::assertSame(array_values($lines)[0]->text ?? null, $one['text'], $pair . ': the text of its line');
        }
    }

    /**
     * E9/5.35: a `choose_option` request serves the text of every option it offers, in the order offered — the English
     * of the option in the CardAst of the source (or the card type as printed) — and no other request has `options`.
     *
     * @param array<string, mixed>|null $awaiting
     */
    private static function assertOptionTexts(
        string $pair,
        Offer $offer,
        ?array $awaiting,
        GameState $state,
        Abilities $abilities,
    ): void {
        if (RequestKind::ChooseOption !== $offer->request->kind) {
            self::assertArrayNotHasKey('options', (array) $awaiting, $pair . ': only a choice of option has options');

            return;
        }
        $options = (array) ($awaiting['options'] ?? []);
        $offered = array_map(static fn ($action): string => $action->designates[0], $offer->actions);
        self::assertSame($offered, array_column($options, 'option'), $pair . ': one text per option offered');
        $printed = $abilities->abilities(Asked::of($state, $abilities)->effect->source->card)->lines;
        $all = implode("\n", array_map(static fn ($line): string => $line->text, $printed));
        foreach ($options as $option) {
            self::assertIsString($option['text'], $pair . ': ' . $option['option'] . ' has its text');
            if (str_starts_with($option['option'], 'o')) {
                self::assertStringContainsString($option['text'], $all, $pair . ': the printed words of the option');
            }
        }
    }

    /**
     * E9/5.31: an optional instruction serves the €$ it pays on `apply_effect` — the N of « You may pay N €$ » (2.7),
     * `null` for any other — and `decline_effect` costs nothing. The ring asks no « pay » (`CyberpunkOptionalCostTest`
     * does).
     *
     * @param list<array<string, mixed>> $actions
     */
    private static function assertOptionalCost(
        string $pair,
        Offer $offer,
        array $actions,
        GameState $state,
        Abilities $abilities,
    ): void {
        if (RequestKind::OptionalEffect !== $offer->request->kind) {
            return;
        }
        $node = Asked::of($state, $abilities)->node;
        $amount = 'pay' === $node->verb ? ($node->fields['amount']['value'] ?? null) : null;
        $costs = array_column($actions, 'cost', 'kind');
        self::assertSame(['apply_effect' => $amount, 'decline_effect' => null], $costs, $pair . ': ' . $node->text);
    }

    /** The effect the queue serves first is the one the next step opens, or the seat asked to order its own. */
    private static function assertTheQueueIsTheOrderOpened(
        string $pair,
        GameState $state,
        StepTaken $step,
        Abilities $abilities,
    ): void {
        $queue = CyberpunkEffectsView::of($state, null, $abilities)['queue'];
        if (EffectStep::OpenEffect === $step->step && null === $state->effects->resolving) {
            self::assertSame($queue[0]['effect'] ?? null, $step->revealed['effect'], $pair);
        }
        if (EffectStep::AskEffectOrder === $step->step) {
            $first = array_filter($queue, static fn (array $one): bool => $one['seat'] === $queue[0]['seat']);
            self::assertSame(array_column($first, 'effect'), $step->revealed['effects'], $pair);
        }
    }

    /**
     * No identity of a card the seat sees in none of `$states` is in what it is served.
     *
     * @param array<string, mixed> $served
     * @param list<GameState>      $states
     */
    private static function assertNoHiddenIdentity(
        string $pair,
        array $served,
        array $states,
        int $viewer,
        Abilities $abilities,
    ): void {
        $json = (string) json_encode($served);
        $hidden = array_map(
            static fn (GameState $one): CyberpunkHiddenCards => CyberpunkHiddenCards::for(
                $one,
                $viewer,
                Sights::of($one, $abilities),
            ),
            $states,
        );
        foreach ($states[0]->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                $everywhere = array_filter($hidden, static fn (CyberpunkHiddenCards $one): bool => $one->hides($card->id));
                if (\count($everywhere) === \count($hidden)) {
                    self::assertDoesNotMatchRegularExpression(
                        '/(?<![\w-])' . preg_quote($card->id, '/') . '(?![\w-])/',
                        $json,
                        sprintf('%s: %s is hidden to seat %d at turn %d', $pair, $card->id, $viewer, $states[0]->turn),
                    );
                }
            }
        }
    }

    /**
     * `awaiting.effect.name` as the projection adds it (E9/5.42): what the seat reads for the source.
     *
     * @param array<string, mixed>|null $awaiting
     *
     * @return array<string, mixed>|null
     */
    public static function named(?array $awaiting, GameState $state, int $viewer, CyberpunkCards $cards): ?array
    {
        $source = $awaiting['effect']['source'] ?? null;
        if (null === $awaiting || !\is_string($source)) {
            return $awaiting;
        }
        $names = CyberpunkStateNames::for($state, $viewer, [], $cards);
        $awaiting['effect']['name'] = $names->card($source);

        return $awaiting;
    }

    /**
     * E9/5.43: no corpus card (its slug) nor printed name of a card the seat sees in none of `$states` is in what it
     * is served — unless a card it sees, or one no area holds (a Program played, 4.14.2), carries the same card.
     * E9/5.44: nor the printed text of one of its lines or instructions served whole as a value (`awaiting.effect.text`)
     * — unless a card the seat sees prints the same words; `awaiting.options` keeps its texts, by which the seat asked
     * answers (its printed name stays guarded above). **The named exception**: `awaiting.effect.text` read by the seat
     * asked, which always reads what it is asked, even once the source has left its sight.
     *
     * @param array<string, mixed> $served
     * @param list<GameState>      $states
     */
    public static function assertNoHiddenPrint(
        string $pair,
        array $served,
        array $states,
        int $viewer,
        CyberpunkCards $cards,
    ): void {
        if ($viewer === ($served['awaiting']['seat'] ?? null)) {
            unset($served['awaiting']['effect']['text']); // E9/5.44: the seat asked always reads what it is asked
        }
        self::assertNothingBesideAHiddenSource($pair, $served, $states, $viewer, $cards);
        $json = (string) json_encode($served, JSON_UNESCAPED_UNICODE);
        $withoutOptions = $served;
        unset($withoutOptions['awaiting']['options']); // E9/5.44: an option keeps its text, the seat asked answers by it
        $values = (string) json_encode($withoutOptions, JSON_UNESCAPED_UNICODE);
        $hiddenEverywhere = null;
        $seen = [];
        foreach ($states as $state) {
            $hidden = CyberpunkHiddenCards::for($state, $viewer, Sights::of($state, $cards->abilities()));
            $here = [];
            foreach ($state->seats as $seat) {
                foreach ($seat->allCards() as $card) {
                    if ($hidden->hides($card->id)) {
                        $here[$card->id] = $card->card;
                    } else {
                        $seen[$card->card] = true;
                    }
                }
            }
            foreach (HeldCards::of($state) as $card) {
                $seen[$card->card] = true;
            }
            $hiddenEverywhere = null === $hiddenEverywhere ? $here : array_intersect_key($hiddenEverywhere, $here);
        }
        $seenNames = [];
        foreach (array_keys($seen) as $slug) {
            $seenNames[$cards->corpus()->card((string) $slug)->name] = true;
        }
        $seenTexts = [];
        foreach (array_keys($seen) as $slug) {
            $seenTexts = [...$seenTexts, ...self::texts((string) $slug, $cards)];
        }
        foreach (array_unique(array_values($hiddenEverywhere ?? [])) as $slug) {
            if (isset($seen[$slug])) {
                continue;
            }
            $message = sprintf('%s: %%s of a card hidden to seat %d at turn %d', $pair, $viewer, $states[0]->turn);
            self::assertStringNotContainsString('"' . $slug . '"', $json, sprintf($message, $slug));
            foreach (array_diff(self::texts($slug, $cards), $seenTexts) as $text) {
                self::assertStringNotContainsString(
                    (string) json_encode($text, JSON_UNESCAPED_UNICODE),
                    $values,
                    sprintf($message, 'the printed text « ' . $text . ' » of ' . $slug),
                );
            }
            $name = $cards->corpus()->card($slug)->name;
            if (!isset($seenNames[$name])) {
                self::assertDoesNotMatchRegularExpression(
                    '/(?<!\w)' . preg_quote($name, '/') . '(?!\w)/u',
                    $json,
                    sprintf($message, $name),
                );
            }
        }
    }

    /**
     * E9/5.44: a `source` the seat sees in none of `$states` — its identity hidden, or its name by place — has nothing
     * printed beside it (but the text of the request to the seat asked, taken out by the caller): its `card`,
     * `printed` and `text` are `null` wherever served (`awaiting.effect`, a modifier of
     * the board, the effects queue, the step). The slug guard above cannot see it when a copy of that card is in sight
     * (a second Pyramid Song in a trash): a place served beside its card still says what that place holds.
     *
     * @param array<array-key, mixed> $served
     * @param list<GameState>         $states
     */
    private static function assertNothingBesideAHiddenSource(
        string $pair,
        array $served,
        array $states,
        int $viewer,
        CyberpunkCards $cards,
    ): void {
        $hidden = array_map(
            static fn (GameState $one): CyberpunkHiddenCards => CyberpunkHiddenCards::for(
                $one,
                $viewer,
                Sights::of($one, $cards->abilities()),
            ),
            $states,
        );
        $walk = static function (array $node, string $at) use (&$walk, $hidden, $pair, $viewer, $states): void {
            $source = $node['source'] ?? null;
            if (\is_string($source) && [] === array_filter(
                $hidden,
                static fn (CyberpunkHiddenCards $one): bool => !$one->hides($one->identity($source)),
            )) {
                foreach (['card', 'printed', 'text'] as $key) {
                    self::assertNull($node[$key] ?? null, sprintf(
                        '%s: %s.%s beside %s, hidden to seat %d at turn %d',
                        $pair,
                        $at,
                        $key,
                        $source,
                        $viewer,
                        $states[0]->turn,
                    ));
                }
            }
            foreach ($node as $key => $value) {
                if (\is_array($value)) {
                    $walk($value, $at . '.' . $key);
                }
            }
        };
        $walk($served, '');
    }

    /**
     * The printed texts of a card that a value may carry whole: each line, and each instruction of its ability — those
     * of a `delayed` and of each option of a choice included.
     *
     * @return list<string>
     */
    private static function texts(string $slug, CyberpunkCards $cards): array
    {
        $texts = [];
        $walk = static function (array $effects) use (&$walk, &$texts): void {
            foreach ($effects as $effect) {
                $texts[] = $effect->text;
                $walk($effect->effects);
                foreach ($effect->options as $option) {
                    $walk($option);
                }
            }
        };
        foreach ($cards->abilities()->abilities($slug)->lines as $line) {
            $texts[] = $line->text;
            $walk($line->ability->effects ?? []);
        }

        return array_values(array_unique(array_filter($texts, static fn (string $text): bool => '' !== $text)));
    }
}
