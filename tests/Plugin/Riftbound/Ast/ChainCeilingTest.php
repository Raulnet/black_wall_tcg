<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use PHPUnit\Framework\TestCase;

/**
 * Le multiplicateur de chaîne (étape 12), et **le chiffre que le cadrage annonçait**.
 *
 * `Ride the Wind` bouge une unité puis ready celle qu'il vient de bouger : le binding le dit,
 * et cela autorise un troisième mouvement — 1 (le Standard Move que l'unité avait déjà, 420.3)
 * + 1 (le mouvement du sort) + 1 (le Standard Move rendu par le ready, 415.1). Trois, écrit
 * dans la roadmap avant qu'une ligne de code existe, et c'est ce que ce test tient.
 *
 * Ce qui est vérifié ensuite est la **retenue** du calcul, qui compte autant : un mouvement
 * sans ready ne gagne pas de terme gratuit, et un événement non remboursable non plus.
 */
final class ChainCeilingTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private static ChainCeiling $ceiling;

    public static function setUpBeforeClass(): void
    {
        if ((glob(self::KNOWLEDGE . '/CardAst/*.json') ?: []) === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        self::$ceiling = new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect());
    }

    /** Le chiffre du cadrage, décomposé pour qu'un écart dise lequel des trois termes a bougé. */
    public function test_ride_the_wind_allows_a_third_move(): void
    {
        self::assertSame(
            ['ceiling' => 3, 'direct' => 1, 'inherent' => 1, 'refunded' => 1],
            $this->forCard('ogn-173-298', 'move_completed'),
        );
    }

    /**
     * `Rogue Assassin` fait la même chose sous condition (« if I'm [Empowered] »), donc dans un
     * autre nœud que le mouvement. Un plafond compte cette branche — elle est atteignable — et
     * c'est ce qui a obligé à rapprocher les bindings au niveau de la **capacité** et non de la
     * seule séquence : mesuré au niveau de la séquence, cette carte était invisible et le motif
     * semblait n'exister qu'une fois dans tout le corpus.
     */
    public function test_a_conditional_ready_still_counts_towards_the_ceiling(): void
    {
        foreach (['ven-139-166', 'ven-189-166'] as $cardId) {
            self::assertSame(3, $this->forCard($cardId, 'move_completed')['ceiling'], $cardId);
        }
    }

    /**
     * **Le terme `inherent` ne s'accorde pas tout seul.** Une carte qui bouge deux fois sans
     * rien redresser vaut 2, pas 3 : le Standard Move d'une unité existe qu'une carte
     * intervienne ou non, et l'attribuer à tout déplacement gonflerait le plafond de chaque
     * carte du corpus qui bouge quoi que ce soit.
     */
    public function test_a_move_without_a_ready_gains_no_free_term(): void
    {
        self::assertSame(
            ['ceiling' => 2, 'direct' => 2, 'inherent' => 0, 'refunded' => 0],
            $this->forCard('ogn-199-298', 'move_completed'),
        );
    }

    /**
     * Redresser une unité ne rend pas une pioche : seul le Standard Move est payé par un
     * `exhaust` (420.3), donc seul lui est remboursable. `Ride the Wind` ne pioche pas, et son
     * plafond sur un autre événement doit rester nul plutôt que d'hériter de son multiplicateur.
     */
    public function test_the_refund_applies_to_the_move_and_to_nothing_else(): void
    {
        self::assertSame(0, $this->forCard('ogn-173-298', 'draw')['ceiling']);
    }

    /**
     * @return array{ceiling: int, direct: int, inherent: int, refunded: int}
     */
    private function forCard(string $cardId, string $eventId): array
    {
        $raw = json_decode((string) file_get_contents(self::KNOWLEDGE . '/CardAst/' . $cardId . '.json'), true);
        self::assertIsArray($raw);

        /** @var array<string, mixed> $raw */
        return self::$ceiling->forEvent($raw, $eventId);
    }
}
