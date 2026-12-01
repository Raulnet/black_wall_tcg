<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Resolve\Alternative;
use App\Plugin\OnePieceCardGame\Game\Resolve\Destinations;
use App\Plugin\OnePieceCardGame\Game\Resolve\ResolvingEffects;
use App\Plugin\OnePieceCardGame\Game\Resolve\ZoneAlternatives;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * What the INSTRUCTION that asks says of its request (one-piece E5/4.23.1), read in its compiled artefact — never in
 * a text cut here — for `OnePieceEffectRequest`: a view, nothing of it enters a snapshot, a fact or an offer.
 *
 * <a id="verbe"></a>
 * - `verb()` — the `verb` of the instruction (ADR 0479), as the artefact writes it, the compiler's closed vocabulary
 *   (`Resources/Dictionary/instructions.json`: `trash`, `play`, `reveal`, `place`…); null for an instruction without
 *   one (a predicate, « gains ») and for a request no effect resolving poses (a replacement). « Discard » is `trash` on
 *   candidates of the asked seat's hand.
 * - <a id="options"></a>`options()` — one `{id, text}` per `choose_option` of the offer, in its order (ADR 0480): `text`
 *   the `source.text` of the branch, its only instruction (`Alternative`) or its zone (`Destinations`); null for a
 *   branch of several instructions, which the artefact gives no text of its own.
 * - <a id="destination"></a>`destination()` — where the cards of a box go and how its order reads (ADR 0485, point 3):
 *   the zone and position of the instruction's `to`, the `top` or `bottom` box of an arrangement with sides, the verb
 *   `trash` without `to`. `destination` in `deck_top`, `deck_bottom`, `life_top`, `life_bottom`, `life`, `trash`;
 *   `order` in `first_on_top` (the first designated is the top card: `Search#dessus-ou-dessous`,
 *   `LifeLooks#toute-la-vie`), `last_at_bottom` (the last designated is the bottom card: `Search#la-recherche`),
 *   `last_on_top` (each placed on top, the last on top: 3.5.2, ADR 0302). Both null when the instruction names neither.
 */
final readonly class OnePieceAskingInstruction
{
    private const array ZONES = ['deck_zone' => 'deck', 'life_zone' => 'life', 'trash_zone' => 'trash'];

    private const array ORDERS = [
        'deck_top' => 'first_on_top',
        'life_top' => 'first_on_top',
        'life' => 'first_on_top',
        'deck_bottom' => 'last_at_bottom',
        'life_bottom' => 'last_at_bottom',
        'trash' => 'last_on_top',
    ];

    private ResolvingEffects $effects;

    public function __construct(CompiledTexts $texts)
    {
        $this->effects = new ResolvingEffects($texts);
    }

    /** [Above](#verbe) */
    public function verb(GameState $state): ?string
    {
        return $this->instruction($state)?->string('verb');
    }

    /**
     * [Above](#options) — null when the offer has no option.
     *
     * @return list<array{id: string, text: string|null}>|null
     */
    public function options(GameState $state, Offer $offer): ?array
    {
        $options = array_values(array_filter(
            $offer->actions,
            static fn ($action): bool => ActionKind::ChooseOption === $action->kind,
        ));
        if ([] === $options) {
            return null;
        }
        $texts = $this->branchTexts($state);

        return array_map(static fn ($action): array => [
            'id' => $action->id,
            'text' => $texts[(int) $action->value] ?? null,
        ], $options);
    }

    /**
     * [Above](#destination) — of the box `$key` (`chosen`, `top`, `bottom`) of `$arrangement`.
     *
     * @return array{destination: string|null, order: string|null}
     */
    public function destination(GameState $state, Arrangement $arrangement, string $key): array
    {
        $instruction = $this->instruction($state);
        $to = $instruction?->node('to');
        $zone = null === $to ? ('trash' === $instruction?->string('verb') ? 'trash' : null)
            : self::ZONES[(string) $to->string('zone')] ?? null;
        $position = $arrangement->sides ? $key : $to?->string('position');
        $destination = match (true) {
            'trash' === $zone => 'trash',
            in_array($zone, ['deck', 'life'], true) && in_array($position, ['top', 'bottom'], true)
                => $zone . '_' . $position,
            'life' === $zone && null === $position => 'life',
            default => null,
        };

        return ['destination' => $destination, 'order' => null === $destination ? null : self::ORDERS[$destination]];
    }

    /** @return array<int, string|null> the text of each branch of the option asked, by its index */
    private function branchTexts(GameState $state): array
    {
        $current = $state->resolution->current;
        $instruction = $this->instruction($state);
        if (null === $current || null === $instruction) {
            return [];
        }
        if (Destinations::awaiting($current, $instruction)) {
            return array_map(
                static fn (Node $branch): ?string => $branch->node('to')?->node('source')?->string('text'),
                ZoneAlternatives::branches($instruction, 'to'),
            );
        }

        return array_map(
            static fn (array $branch): ?string => 1 === count($branch)
                ? $branch[0]->node('source')?->string('text') : null,
            Alternative::is($instruction) ? Alternative::branches($instruction) : [],
        );
    }

    /** The instruction the effect resolving stands at, or null for a request no such effect poses. */
    private function instruction(GameState $state): ?Node
    {
        $current = $state->resolution->current;
        $replacing = null !== $state->resolution->knockOut || 'asked' === $state->battle?->replacement;

        return null === $current || $replacing ? null : $this->effects->instruction($current);
    }
}
