<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Support;

use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustReader;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStatePayload;
use PHPUnit\Framework\Assert;

/**
 * The cards ONE seat does not see in a stored state, computed by the test from the areas and the faces of the rulebook
 * and never from the mask it checks (cyberpunk E8/4.3, E12/5.3):
 *
 * - a card of a hidden area (5.3.2.1: hand, deck) is seen by nobody but its own hand's player (5.4.2, 5.5.4);
 * - a card of a public area is seen by both seats face up, by neither face down (5.3.1.1, 5.3.1.2, 5.7.4.1, 5.8.3.1);
 * - a card an effect resolving shows (B12) is seen by the seats `effects.sights` names. **That one is read from the
 *   engine's own unmasked view**: what an instruction showed is written nowhere in the state.
 */
final readonly class SeatSight
{
    private const array HIDDEN_AREAS = ['hand', 'deck'];

    /**
     * @param array<string, string>    $names  by identity, the name by place of each card the seat does not see
     * @param array<string, string>    $cards  by identity, the corpus card of every card in an area
     * @param array<string, list<int>> $sights by identity, the seats an effect shows it to
     */
    private function __construct(private array $names, public array $cards, public array $sights)
    {
    }

    /**
     * @param array<string, mixed>     $state
     * @param array<string, list<int>> $sights
     */
    public static function of(array $state, int $viewer, array $sights = []): self
    {
        $names = [];
        $cards = [];
        foreach ($state['seats'] as $seat) {
            foreach ($seat['zones'] as $zone => $pieces) {
                foreach ($pieces as $rank => $piece) {
                    if (!isset($piece['card'])) {
                        continue; // a die
                    }
                    $cards[$piece['id']] = $piece['card'];
                    $sees = \in_array($zone, self::HIDDEN_AREAS, true)
                        ? 'hand' === $zone && $viewer === $seat['seat']
                        : $piece['faceUp'];
                    if (!$sees && !\in_array($viewer, $sights[$piece['id']] ?? [], true)) {
                        $names[$piece['id']] = sprintf('s%d-%s-%02d', $seat['seat'], $zone, $rank);
                    }
                }
            }
        }

        return new self($names, $cards, $sights);
    }

    public static function in(GameSnapshot $snapshot, int $viewer, CyberpunkRustReader $reader): self
    {
        $state = $snapshot->getState();
        $sights = null === $state['effects']['resolving'] ? [] : array_column(
            $reader->view(CyberpunkStatePayload::of($snapshot), null)['effects']['sights'],
            'seats',
            'card',
        );

        return self::of($state, $viewer, $sights);
    }

    public function hides(string $id): bool
    {
        return isset($this->names[$id]);
    }

    /** The name by place of a hidden card, the identity of a card the seat sees. */
    public function name(string $id): string
    {
        return $this->names[$id] ?? $id;
    }

    /** An action of the engine as the seat is offered it: each card it does not see by its place. */
    public function action(string $actionId): string
    {
        return (string) preg_replace_callback(
            '/(?<![\w-])s[01]-[lm]\d+(?![\w-])/',
            fn (array $match): string => $this->name($match[0]),
            $actionId,
        );
    }

    /**
     * No identity hidden to the seat is in what it is served.
     *
     * @param array<mixed> $served
     */
    public function assertNoneServed(array $served, string $where): void
    {
        $json = (string) json_encode($served);
        foreach (array_keys($this->names) as $id) {
            Assert::assertDoesNotMatchRegularExpression(
                '/(?<![\w-])' . preg_quote((string) $id, '/') . '(?![\w-])/',
                $json,
                sprintf('%s: %s is hidden to the seat', $where, $id),
            );
        }
    }
}
