<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Baseline;

use App\Core\Deck\Baseline\CorpusValueWalker;
use PHPUnit\Framework\TestCase;

/**
 * Les quatre règles qui décident ce qu'une ligne de base a le droit de distribuer.
 *
 * Chacune retire quelque chose qui **n'est pas un champ** : un paramètre d'entrée, une carte,
 * une position dans une liste, une valeur sans quantile. Se tromper sur l'une d'elles ne
 * produit pas une erreur mais une distribution plausible et fausse — vingt observations d'une
 * carte que dix-neuf decks ne jouent pas, ou le quartile d'un seuil qu'on a soi-même fixé.
 */
final class CorpusValueWalkerTest extends TestCase
{
    public function testParametersAndCardsAreNotDistributed(): void
    {
        $values = $this->walk(
            [
                'parameters' => ['consistencyThreshold' => 0.5, 'mainDeckSize' => 39],
                'floodRisk' => ['share' => 0.25],
            ],
            ['main' => ['ogn-001' => 3]],
        );

        self::assertSame(['floodRisk.share' => 0.25], $values);
    }

    /**
     * La règle qui retire l'essentiel : 30 947 des 31 627 chemins numériques du corpus
     * Riftbound sont des clefs de carte.
     */
    public function testAKeyNamingACardOfThisDeckIsNotAField(): void
    {
        $values = $this->walk(
            [
                'maxUses' => ['ogn-001' => 4, 'ogn-002' => 2, 'ceiling' => 6],
                'floodRisk' => ['byCard' => ['ogn-001' => 0.5], 'share' => 0.1],
            ],
            ['main' => ['ogn-001' => 3], 'rune' => ['ogn-002' => 12]],
        );

        self::assertSame(['floodRisk.share' => 0.1, 'maxUses.ceiling' => 6.0], $values);
    }

    /**
     * Les clefs de carte viennent de l'instantané du deck analysé, pas d'une forme devinée :
     * le même identifiant reste un champ pour un deck qui ne joue pas cette carte. C'est ce
     * qui garde le Core ignorant de ce à quoi ressemble un identifiant de carte dans un jeu
     * donné.
     */
    public function testACardKeyIsResolvedAgainstTheDeckAndNotAgainstAPattern(): void
    {
        $values = $this->walk(['maxUses' => ['ogn-001' => 4]], ['main' => ['ogn-999' => 3]]);

        self::assertSame(['maxUses.ogn-001' => 4.0], $values);
    }

    public function testAPositionInAListIsNotAName(): void
    {
        $values = $this->walk([
            'legality' => [
                'bannedCopies' => 0,
                // `checks` est une liste : son quatrième élément n'est pas la même contrainte
                // d'un deck à l'autre dès qu'une ligne est insérée.
                'checks' => [
                    ['actual' => 39, 'expected' => 40],
                    ['actual' => 12, 'expected' => 12],
                ],
            ],
        ]);

        self::assertSame(['legality.bannedCopies' => 0.0], $values);
    }

    /**
     * Le pendant de la règle précédente : une clef numérique de **carte** nomme un tour, un
     * coût ou une exigence de Power, et veut dire la même chose dans tous les decks.
     */
    public function testNumericKeysOfAMapSurvive(): void
    {
        $values = $this->walk([
            'costCurve' => ['byCost' => [1 => 8, 2 => 12]],
            'screwRisk' => [1 => ['probability' => 0.3], 2 => ['probability' => 0.1]],
        ]);

        self::assertSame([
            'costCurve.byCost.1' => 8.0,
            'costCurve.byCost.2' => 12.0,
            'screwRisk.1.probability' => 0.3,
            'screwRisk.2.probability' => 0.1,
        ], $values);
    }

    public function testNullIsKeptAndOtherNonNumericValuesAreDropped(): void
    {
        $values = $this->walk([
            'legality' => ['format' => null, 'deckLegal' => true, 'label' => 'standard', 'bannedCopies' => 2],
        ]);

        self::assertSame(['legality.bannedCopies' => 2.0, 'legality.format' => null], $values);
    }

    public function testTheOutputIsSortedSoTwoRunsAgreeOnOrder(): void
    {
        $values = $this->walk([
            'tokenPressure' => ['zeta' => 1, 'alpha' => 2],
            'floodRisk' => ['share' => 3],
        ]);

        self::assertSame(
            ['floodRisk.share', 'tokenPressure.alpha', 'tokenPressure.zeta'],
            array_keys($values),
        );
    }

    /**
     * Le champ opaque d'un second jeu (ADR 0205) : chaque entrée de `payloads` est un KPI distribué sous son propre
     * identifiant — jamais sous un préfixe `payloads.` —, par les mêmes quatre règles : la clef d'une carte du deck,
     * une liste et une chaîne en sortent, une entrée `parameters` aussi.
     */
    public function testAnEntryOfPayloadsIsDistributedUnderItsOwnIdentifier(): void
    {
        $values = $this->walk(
            [
                'payloads' => [
                    'opening_hand' => ['OP01-001' => 0.4, 'byGroup' => ['cost.2' => 0.5], 'size' => 5],
                    'don_by_turn' => ['first' => [1 => 1, 2 => 3], 'order' => [1, 2], 'label' => 'x'],
                    'parameters' => ['handSize' => 5],
                ],
            ],
            ['main' => ['OP01-001' => 4]],
        );

        self::assertSame([
            'don_by_turn.first.1' => 1.0,
            'don_by_turn.first.2' => 3.0,
            'opening_hand.byGroup.cost.2' => 0.5,
            'opening_hand.size' => 5.0,
        ], $values);
    }

    /**
     * Riftbound inchangé : ses champs nommés rendent les mêmes chemins, et un `payloads` vide n'en ajoute aucun.
     */
    public function testEmptyPayloadsAddNoPathToTheNamedFields(): void
    {
        $named = ['floodRisk' => ['share' => 0.25], 'maxUses' => ['ceiling' => 6]];

        self::assertSame($this->walk($named), $this->walk($named + ['payloads' => []]));
        self::assertSame(['floodRisk.share' => 0.25, 'maxUses.ceiling' => 6.0], $this->walk($named));
    }

    /**
     * @param array<string, array<string, mixed>> $payloads
     * @param array<string, array<string, int>>   $cards
     *
     * @return array<string, float|null>
     */
    private function walk(array $payloads, array $cards = []): array
    {
        return (new CorpusValueWalker())->values(AnalysisFactory::of($payloads, $cards));
    }
}
