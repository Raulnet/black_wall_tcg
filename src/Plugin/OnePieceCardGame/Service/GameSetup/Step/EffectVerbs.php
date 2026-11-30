<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;

/**
 * The verbs of the effects a rank resolves (one-piece E5/4.20) — read in their compiled artefact, the data the engine
 * resolves them from (`CompiledTexts`, the one `OnePieceEffectRequest` reads for `source.text`), never in the engine.
 *
 * <a id="verbe"></a>
 * **Why a verb is read at all**: two instructions write the same state — a Character K.O.'d (`ko`, 10.2.1) and one
 * trashed from the field (`trash`) both go from the Character area to the trash. The instruction that designated the
 * card says which (`resolution.current.designated`, keyed by the instruction's node: `t1.i0.target` → `t1.i0`); a card
 * no instruction designated is read by the verbs of every effect of the rank — the one taken before it, the ones taken
 * in it (their new outcomes), the one current after it, their costs included. A rank whose verbs do not decide leaves
 * the card unsaid.
 */
final readonly class EffectVerbs
{
    /**
     * @param array<string, string>       $verbs      instruction id => its verb
     * @param list<string>                $carried    every verb of the effects, their costs included
     * @param array<string, list<string>> $designated node id => identities, before then after
     */
    private function __construct(private array $verbs, private array $carried, private array $designated)
    {
    }

    public static function of(CompiledTexts $texts, GameState $before, GameState $after): self
    {
        $effects = array_filter([$before->resolution->current?->effect, $after->resolution->current?->effect]);
        $effects = array_map(static fn (QueuedEffect $effect): array => [$effect->number, $effect->effect], $effects);
        foreach (array_slice($after->resolution->outcomes, count($before->resolution->outcomes)) as $outcome) {
            $effects[] = [$outcome->number, $outcome->effect];
        }
        [$verbs, $carried] = [[], []];
        foreach ($effects as [$number, $id]) {
            foreach ($texts->effects($number) as $effect) {
                foreach ($id === $effect->id() ? self::walk($effect->node->data) : [] as [$node, $verb]) {
                    $verbs += null === $node ? [] : [$node => $verb];
                    $carried[] = $verb;
                }
            }
        }
        $designated = [...$before->resolution->current->designated ?? [],
            ...$after->resolution->current->designated ?? []];

        return new self($verbs, $carried, $designated);
    }

    /** Whether one of the effects of the rank carries `$verb`. */
    public function has(string $verb): bool
    {
        return in_array($verb, $this->carried, true);
    }

    /** Whether an instruction of the rank designated `$card`. */
    public function designates(string $card): bool
    {
        return null !== $this->designator($card);
    }

    /**
     * Whether a `reveal` instruction of the rank designated `$card` — « reveal up to 1 … and add it to your hand »
     * ([`EffectCards`](EffectCards.php#recherche-revelee), one-piece E5/4.20.1): any of its designations, the
     * `look_at` before it designating the same card too.
     */
    public function revealing(string $card): bool
    {
        foreach ($this->designated as $node => $ids) {
            $instruction = substr($node, 0, (int) strrpos($node, '.'));
            if ('reveal' === ($this->verbs[$instruction] ?? null) && in_array($card, $ids, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The cards an instruction `$verb` of the rank designated, once each in the order of the designations — the
     * Characters a `ko` aimed at ([`ProtectionSteps`](ProtectionSteps.php), one-piece E5/4.27).
     *
     * @return list<string>
     */
    public function designatedBy(string $verb): array
    {
        $cards = [];
        foreach ($this->designated as $node => $ids) {
            if ($verb === ($this->verbs[substr($node, 0, (int) strrpos($node, '.'))] ?? null)) {
                $cards = [...$cards, ...$ids];
            }
        }

        return array_values(array_unique($cards));
    }

    /**
     * [Above](#verbe) — which of `$verbs` moved `$card`: the verb of the instruction that designated it, else the only
     * one of them the effects of the rank carry; null when neither decides.
     *
     * @param list<string> $verbs
     */
    public function which(string $card, array $verbs): ?string
    {
        $node = $this->designator($card);
        $verb = null === $node ? null : $this->verbs[substr($node, 0, (int) strrpos($node, '.'))] ?? null;
        if (in_array($verb, $verbs, true)) {
            return $verb;
        }
        $carried = array_values(array_filter($verbs, $this->has(...)));

        return 1 === count($carried) ? $carried[0] : null;
    }

    private function designator(string $card): ?string
    {
        foreach ($this->designated as $node => $ids) {
            if (in_array($card, $ids, true)) {
                return $node;
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<array{string|null, string}> every node with a verb: its id (null without one), its verb
     */
    private static function walk(array $data): array
    {
        $verbs = is_string($data['verb'] ?? null)
            ? [[is_string($data['id'] ?? null) ? $data['id'] : null, $data['verb']]] : [];
        foreach ($data as $value) {
            if (is_array($value)) {
                array_push($verbs, ...self::walk($value));
            }
        }

        return $verbs;
    }
}
