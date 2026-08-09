<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\GuideArchetypeClassifier;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use PHPUnit\Framework\TestCase;

/**
 * Le classifieur des **seuils déclarés** (étape 4), tenu sur les trois façons dont il pourrait
 * mentir en ayant l'air de répondre.
 *
 * Il n'existe pas pour avoir raison — ses nombres viennent de guides de jeu, décrivent une méta, et
 * le corpus est un échantillon de construction. Il existe pour **être en désaccord** avec le
 * classifieur de corpus, et un désaccord ne vaut que si chaque moitié mesure bien ce qu'elle
 * annonce.
 */
final class GuideArchetypeClassifierTest extends TestCase
{
    /**
     * **Le coût des guides est BRUT — `energy + power` — et c'est la troisième définition en
     * circulation.**
     *
     * Une carte à `energy 1, power 5` vaut 5 en coût converti (`max`), 1 en Energy seule, et
     * **6** en coût brut. Les trois nombres classent le même deck dans trois bandes différentes,
     * ce qui est le rappel le plus net de ce que vaut un seuil déclaré : il ne vaut que ce que
     * vaut sa définition.
     *
     * Ici le deck sort donc `control` — au-dessus de 3,2 — alors que la lecture en Energy seule
     * l'aurait donné `aggro`.
     */
    public function test_the_mean_cost_is_energy_plus_power_and_neither_alone(): void
    {
        $classified = (new GuideArchetypeClassifier())->classify($this->composition([
            ['energy' => 1, 'power' => 5, 'might' => 2, 'quantity' => 30],
        ]));

        self::assertSame(6.0, $this->measure($classified, 'meanRawCost')['value']);
        self::assertSame(['control'], $this->measure($classified, 'meanRawCost')['votes']);
    }

    /**
     * **Les trous entre bandes sont conservés, et ils produisent une abstention.**
     *
     * Les guides définissent `< 2,2`, `2,3 – 3,1`, `> 3,2` : un deck à 2,25 n'entre nulle part.
     * Combler le trou demanderait de choisir un bord, ce que ce dossier refuse ailleurs — la
     * mesure ne vote donc pas, et ne vote pas pour la bande voisine.
     */
    public function test_a_deck_in_a_gap_between_bands_casts_no_vote(): void
    {
        $classified = (new GuideArchetypeClassifier())->classify($this->composition([
            ['energy' => 2, 'power' => null, 'might' => 1, 'quantity' => 3],
            ['energy' => 3, 'power' => null, 'might' => 1, 'quantity' => 1],
        ]));

        self::assertSame(2.25, $this->measure($classified, 'meanRawCost')['value']);
        self::assertSame([], $this->measure($classified, 'meanRawCost')['votes']);
    }

    /**
     * **Une unité est une carte qui porte un Might**, la convention que le reste du plugin utilise
     * déjà — il n'existe pas de colonne de type de carte. Six unités sur huit cartes font 75 %,
     * au-dessus des 65 % que les guides demandent d'un aggro.
     */
    public function test_a_unit_is_a_card_that_carries_a_might(): void
    {
        $classified = (new GuideArchetypeClassifier())->classify($this->composition([
            ['energy' => 1, 'power' => null, 'might' => 2, 'quantity' => 6],
            ['energy' => 1, 'power' => null, 'might' => null, 'quantity' => 2],
        ]));

        self::assertSame(0.75, $this->measure($classified, 'unitShare')['value']);
        self::assertSame(['aggro'], $this->measure($classified, 'unitShare')['votes']);
    }

    /**
     * **Des mesures qui se contredisent rendent `null`, et le disent.** Un coût moyen d'aggro avec
     * une densité de Power de contrôle : l'intersection est vide, et la départager demanderait de
     * pondérer trois mesures que les guides ne pondèrent pas.
     */
    public function test_contradicting_measures_abstain_rather_than_pick_a_winner(): void
    {
        $classified = (new GuideArchetypeClassifier())->classify($this->composition([
            ['energy' => 1, 'power' => 2, 'might' => 1, 'quantity' => 10],
        ]));

        self::assertNull($classified['archetype']);
        self::assertSame('les mesures se contredisent', $classified['why']);
    }

    /**
     * **Une mesure muette n'est pas une mesure qui dit non.** Un deck dont seul le coût brut
     * moyen se prononce reçoit son verdict — les deux autres tombent dans leurs trous de bande
     * et sont exclues de l'intersection, pas comptées comme refus.
     *
     * Ce n'est pas un cas de laboratoire : mesuré sur le corpus, **11 decks sur 34** n'ont qu'une
     * seule mesure qui se prononce, 17 en ont deux, et 6 seulement en ont trois.
     */
    public function test_a_silent_measure_is_not_a_measure_saying_no(): void
    {
        $classified = (new GuideArchetypeClassifier())->classify($this->composition([
            ['energy' => 4, 'power' => 1, 'might' => 1, 'quantity' => 5],
            ['energy' => 4, 'power' => null, 'might' => null, 'quantity' => 5],
        ]));

        self::assertSame('control', $classified['archetype']);
        self::assertSame([], $this->measure($classified, 'unitShare')['votes'], 'la bande médiane est un midrange');
    }

    /** Un deck vide ne répond pas « aggro » par défaut. */
    public function test_an_empty_deck_answers_nothing(): void
    {
        $classified = (new GuideArchetypeClassifier())->classify($this->composition([]));

        self::assertNull($classified['archetype']);
        self::assertSame([], $classified['measures']);
    }

    /**
     * @param array{measures: list<array{name: string, value: float, threshold: string, votes: list<string>}>} $classified
     *
     * @return array{name: string, value: float, threshold: string, votes: list<string>}
     */
    private function measure(array $classified, string $name): array
    {
        foreach ($classified['measures'] as $measure) {
            if ($measure['name'] === $name) {
                return $measure;
            }
        }

        self::fail(sprintf('Aucune mesure "%s".', $name));
    }

    /**
     * @param list<array{energy: int, power: ?int, might: ?int, quantity: int}> $cards
     */
    private function composition(array $cards): RiftboundDeckComposition
    {
        $main = [];
        $size = 0;
        foreach ($cards as $index => $card) {
            $entity = new CardRiftbound();
            $entity->setName('card-' . $index)->setOriginId('card-' . $index);
            $entity->setEnergy($card['energy'])->setPower($card['power'])->setMight($card['might']);

            $main['card-' . $index] = ['card' => $entity, 'quantity' => $card['quantity']];
            $size += $card['quantity'];
        }

        return new RiftboundDeckComposition($main, $size, [], 12);
    }
}
