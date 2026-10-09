<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckBuild;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Où va une carte, et qui décide.
 *
 * Le point que ces tests verrouillent est **que l'utilisateur ne décide pas** : les règles
 * `103.2` à `103.5` répondent déjà, et laisser le client choisir donnerait deux sources de
 * vérité pour un même fait. Ne restent négociables que les deux cas où les règles laissent
 * réellement le choix — le Chosen Champion et le sideboard.
 */
final class RiftboundGroupResolverTest extends TestCase
{
    private RiftboundGroupResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new RiftboundGroupResolver();
    }

    #[DataProvider('deducibleTypes')]
    public function test_the_group_is_deduced_from_the_card_type(string $type, string $expected): void
    {
        self::assertSame($expected, $this->resolver->deduce($this->card([$type])));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function deducibleTypes(): iterable
    {
        yield 'legend' => ['legend', RiftboundGroupResolver::LEGEND];
        yield 'battlefield' => ['battlefield', RiftboundGroupResolver::BATTLEFIELD];
        yield 'rune' => ['rune', RiftboundGroupResolver::RUNE];
        yield 'unit' => ['unit', RiftboundGroupResolver::MAIN];
        yield 'spell' => ['spell', RiftboundGroupResolver::MAIN];
        yield 'gear' => ['gear', RiftboundGroupResolver::MAIN];
    }

    /**
     * Un type qu'aucun deck ne contient — un jeton — ne tombe pas dans un groupe par
     * défaut : il n'a pas de place, et le dire est plus utile que de le ranger au hasard.
     */
    public function test_a_type_no_deck_is_built_from_has_no_group(): void
    {
        self::assertNull($this->resolver->deduce($this->card(['token'])));
        self::assertSame([], $this->resolver->eligibleGroups($this->card(['token'])));
    }

    /** Un seul groupe possible = rien à demander au client. */
    public function test_a_rune_has_exactly_one_eligible_group(): void
    {
        self::assertSame([RiftboundGroupResolver::RUNE], $this->resolver->eligibleGroups($this->card(['rune'])));
    }

    public function test_a_main_deck_card_is_also_sideboard_eligible(): void
    {
        self::assertSame(
            [RiftboundGroupResolver::MAIN, RiftboundGroupResolver::SIDEBOARD],
            $this->resolver->eligibleGroups($this->card(['spell'])),
        );
    }

    /**
     * `103.3.a.2` — seul un **champion unit** peut être Chosen Champion. Une unité ordinaire
     * ne doit donc jamais se voir proposer ce groupe, sinon le choix apparaîtrait sur les
     * 700 unités du corpus au lieu des quelques dizaines concernées.
     */
    public function test_only_a_champion_unit_may_be_the_chosen_champion(): void
    {
        $champion = $this->card(['unit'], ['champion']);
        $ordinary = $this->card(['unit']);

        self::assertTrue($this->resolver->isChampionUnit($champion));
        self::assertFalse($this->resolver->isChampionUnit($ordinary));
        self::assertContains(RiftboundGroupResolver::CHAMPION, $this->resolver->eligibleGroups($champion));
        self::assertNotContains(RiftboundGroupResolver::CHAMPION, $this->resolver->eligibleGroups($ordinary));
    }

    /** Un signature unit porte un tag de champion sans être un champion unit (103.3.a.2). */
    public function test_a_signature_unit_is_not_a_champion_unit(): void
    {
        self::assertFalse($this->resolver->isChampionUnit($this->card(['unit'], ['signature'])));
    }

    public function test_it_reads_the_champion_tags(): void
    {
        $card = $this->card(['unit'], ['champion'], ['jinx', 'zaun']);

        self::assertSame(['jinx', 'zaun'], $this->resolver->tags($card));
    }

    /** L'ordre d'affichage est celui de la mise en place d'une partie (rule 110). */
    public function test_the_group_order_is_the_setup_order(): void
    {
        self::assertSame(
            ['legend', 'champion', 'battlefield', 'rune', 'main', 'sideboard'],
            RiftboundGroupResolver::ORDER,
        );
    }

    /**
     * @param list<string> $types
     * @param list<string> $superTypes
     * @param list<string> $tags
     */
    private function card(array $types, array $superTypes = [], array $tags = []): CardRiftbound
    {
        $card = new CardRiftbound();

        foreach ($types as $slug) {
            $card->addClassification($this->classification($slug, Classification::CATEGORY_CARD_TYPE));
        }

        foreach ($superTypes as $slug) {
            $card->addClassification($this->classification($slug, Classification::CATEGORY_SUPER_TYPE));
        }

        foreach ($tags as $slug) {
            $card->addClassification($this->classification($slug, Classification::CATEGORY_TAG));
        }

        return $card;
    }

    private function classification(string $slug, string $category): Classification
    {
        $classification = new Classification();
        $classification->setOriginId($slug);
        $classification->setName(ucfirst($slug));
        $classification->setCategory($category);

        return $classification;
    }
}
