<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Decision\Chain\CardLookup;

/**
 * **Ce que l'offre brute dit des cartes, et que `MainPhaseView` abandonne** (task E3/3.6, laissé par la 2.12) — le
 * {@see CardLookup} de l'arbitre, lu sur `RiftboundSeatOffer::legalActions()` du plateau de la décision.
 *
 * <a id="les-trois-lectures"></a>
 * ## Les trois lectures
 *
 * | Méthode | Lu dans l'offre brute |
 * |---|---|
 * | `printedCardOf()` | le `cardId` qu'une action porte à côté de son `instanceId` (jeu, Move, Hide, activation) |
 * | `targetOf()` | le **verbe** d'un `add` ou d'une annulation, sinon `ability-{N}` (`abilityIndex` d'un `activate`) |
 * | `paidRunesOf()` | **toujours `[]` en E3** : le paiement n'est pas lu (`CardLookup#ce-qu-il-demande`) |
 *
 * Une instance que l'offre ne nomme pas rend `null` ; une action sans verbe ni capacité aussi. La forme `ability-{N}`
 * est celle que la 2.12 a figée dans sa fixture (`PlayedMainPhaseOffer`), pour qu'un même geste ait la même clef dans
 * les deux chemins.
 */
final readonly class OfferCardLookup implements CardLookup
{
    private const ABILITY = 'ability-';

    /**
     * @param array<string, string> $cards   l'instance → sa carte imprimée
     * @param array<string, string> $targets l'action → son verbe ou sa capacité
     */
    private function __construct(
        private array $cards,
        private array $targets,
    ) {
    }

    /**
     * @param array<array<string, mixed>> $actions l'offre brute de `RiftboundSeatOffer::legalActions()`
     */
    public static function fromOffer(array $actions): self
    {
        $cards = [];
        $targets = [];
        foreach ($actions as $action) {
            $id = $action['id'] ?? null;
            if (!\is_string($id)) {
                continue;
            }
            if (\is_string($action['instanceId'] ?? null) && \is_string($action['cardId'] ?? null)) {
                $cards[$action['instanceId']] = $action['cardId'];
            }
            $verb = RiftboundTurnActions::parse($id)['verb'] ?? null;
            $ability = $action['abilityIndex'] ?? null;
            if (\is_string($verb)) {
                $targets[$id] = $verb;
            } elseif (\is_int($ability)) {
                $targets[$id] = self::ABILITY . $ability;
            }
        }

        return new self($cards, $targets);
    }

    public function printedCardOf(string $instanceId): ?string
    {
        return $this->cards[$instanceId] ?? null;
    }

    /** `#les-trois-lectures` — le paiement n'est pas lu en E3. */
    public function paidRunesOf(string $actionId): array
    {
        return [];
    }

    public function targetOf(string $actionId): ?string
    {
        return $this->targets[$actionId] ?? null;
    }
}
