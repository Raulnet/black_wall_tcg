<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Query\Kpi;

use App\Core\Deck\Entity\DeckAnalyse;
use App\Plugin\Riftbound\Query\Kpi\KpiCard;
use App\Plugin\Riftbound\Query\Kpi\KpiFamily;
use App\Plugin\Riftbound\Query\Kpi\RiftboundKpiPage;
use PHPUnit\Framework\TestCase;

/**
 * Ce que la page d'analyse doit garantir, et qui n'est pas vérifiable à l'œil.
 *
 * Pas de base : la page ne calcule rien, elle relit une ligne `DeckAnalyse`. Un `DeckAnalyse`
 * monté à la main est donc l'entrée exacte du code testé, et il permet de fabriquer les cas
 * qu'un deck réel ne produit pas — une charge utile vide, une borne `null`, une série qui
 * dépasse l'horizon.
 *
 * Les invariants tenus ici sont ceux de `getdesign.md` §12.7, et chacun protège contre une
 * façon précise de mentir au lecteur.
 */
final class RiftboundKpiPageTest extends TestCase
{
    /**
     * **Les vingt-sept sont là, y compris ceux qui n'ont rien à mesurer.**
     *
     * C'est l'invariant central. Une carte supprimée parce que sa charge utile est vide
     * ferait croire que le KPI n'existe pas, alors qu'il existe et n'a pas d'entrée — et le
     * compte annoncé en tête de page (« 27 KPI ») deviendrait faux sans prévenir.
     */
    public function test_the_page_shows_all_twenty_seven_kpi_even_with_empty_payloads(): void
    {
        $page = (new RiftboundKpiPage())->build($this->minimalAnalysis());

        $methods = [];
        foreach ($page['families'] as $family) {
            foreach ($family->cards as $card) {
                $methods[] = $card->method;
            }
        }

        self::assertContains('comboProbabilities', $methods, 'Un KPI sans entrée garde sa carte.');
        self::assertContains('deckExhaustion', $methods);
        self::assertSame(27, $page['total']);
    }

    /**
     * **Le groupement est celui du code, pas un thème.**
     *
     * Les sept familles sont les sept populations tirées, et chacune porte la sienne. Un
     * regroupement par « consistance / vitesse / pression » effacerait exactement la couture
     * que le découpage sert à rendre visible.
     */
    public function test_families_carry_the_population_they_draw_from(): void
    {
        $page = (new RiftboundKpiPage())->build($this->minimalAnalysis());

        $populations = [];
        foreach ($page['families'] as $family) {
            self::assertInstanceOf(KpiFamily::class, $family);
            $populations[$family->key] = $family->population;
        }

        self::assertSame('main deck seul', $populations['draw']);
        self::assertSame('main deck × rune deck', $populations['resources']);
        self::assertSame('aucune pile tirée', $populations['permission']);
        self::assertCount(7, $page['families']);
    }

    /**
     * **Le KPI 12 est du chrome, et il ouvre sa famille.**
     *
     * Un KPI qui borne la validité de tous les autres ne peut pas être une carte parmi les
     * autres : il est épinglé en tête de Pioche — sa population — et se distingue.
     */
    public function test_the_meta_kpi_opens_its_family_and_is_marked(): void
    {
        $page = (new RiftboundKpiPage())->build($this->minimalAnalysis());
        $draw = $this->family($page['families'], 'draw');

        self::assertSame('deckExhaustion', $draw->cards[0]->method);
        self::assertTrue($draw->cards[0]->meta);
        self::assertSame(6, $page['horizon']['validThrough']);
    }

    /**
     * **Une valeur absente n'est pas zéro.**
     *
     * `parameters.combos` vide veut dire « rien à réunir », pas « aucune combo ne se réunit
     * jamais ». Afficher 0 % serait un résultat là où il n'y a pas d'entrée.
     */
    public function test_a_kpi_without_input_has_a_null_value_and_says_why(): void
    {
        $page = (new RiftboundKpiPage())->build($this->minimalAnalysis());
        $combo = $this->family($page['families'], 'combo')->cards[0];

        self::assertNull($combo->value);
        self::assertStringContainsString('combos', (string) $combo->note);
    }

    /**
     * **`null` s'affiche « non bornée », jamais « — » ni « 0 ».**
     *
     * La distinction est sémantique dans la charge utile : `null` signifie qu'aucune borne
     * n'existe, pas qu'on n'a pas calculé. Les non bornées passent en tête, parce que ce sont
     * elles qui se remarquent.
     */
    public function test_an_unbounded_card_reads_unbounded_and_comes_first(): void
    {
        $analysis = $this->minimalAnalysis();
        $analysis->setMaxUses([
            'ogn-001' => ['name' => 'Bornée', 'copies' => 1, 'maxUses' => 3, 'enablers' => []],
            'ogn-002' => ['name' => 'Boucle', 'copies' => 1, 'maxUses' => null, 'selfLooping' => true,
                'enablers' => []],
        ]);

        $rows = (new RiftboundKpiPage())->build($analysis)['bound'];

        self::assertSame('Boucle', $rows[0]['name']);
        self::assertSame('non bornée', $rows[0]['bound']);
        self::assertTrue($rows[0]['unbounded']);
        self::assertSame('3', $rows[1]['bound']);
        // L'accord se fait : « 1 copies » revient une fois par carte du deck et finit par
        // faire douter du reste de la page.
        self::assertStringStartsWith('1 copie ·', $rows[1]['note']);
    }

    /**
     * **Au-delà de l'horizon, la courbe est atténuée — jamais coupée.**
     *
     * Masquer mentirait par omission sur ce que le calcul continue de produire ; le tracé
     * atténué dit « ceci sature par épuisement de la pile, pas par le deck ». Le point
     * terminal se pose sur la dernière valeur **encore valide**, pas sur la dernière tout
     * court.
     */
    public function test_a_series_past_the_horizon_keeps_a_dimmed_tail(): void
    {
        $analysis = $this->minimalAnalysis();
        $analysis->setDeckExhaustion([
            'mainDeckSize' => 39,
            'exhaustionTurn' => 3,
            'validThroughTurn' => 3,
            'byTurn' => [1 => ['cardsSeen' => 5, 'remaining' => 34, 'exhausted' => false]],
        ]);
        $analysis->setCumulativeDrawProbabilityByTurn([
            'ogn-001' => [
                'name' => 'Suivie', 'copies' => 3, 'medianTurn' => 2, 'thresholdTurn' => 2,
                'byTurn' => [1 => 0.3, 2 => 0.5, 3 => 0.7, 4 => 0.9, 5 => 1.0],
            ],
        ]);

        $card = $this->card((new RiftboundKpiPage())->build($analysis)['families'], 'cumulativeDraw');

        self::assertNotNull($card->sparkline);
        self::assertNotNull($card->sparkline->beyondPoints, 'Les tours 4 et 5 restent tracés.');
        self::assertNotNull($card->sparkline->beyondX, 'La zone hachurée commence à la borne.');
        // Cinq points, la borne au troisième : le point terminal est au milieu du viseur.
        self::assertSame(100.0, $card->sparkline->dotX);
    }

    /**
     * **Les contradictions assumées sont appariées.**
     *
     * Un lecteur qui voit deux Might différents pour le même deck conclut à un bug. Les deux
     * valeurs sont donc côte à côte avec la phrase qui dit pourquoi l'écart est l'information.
     */
    public function test_the_two_might_readings_are_shown_as_one_pair(): void
    {
        $analysis = $this->minimalAnalysis();
        $analysis->setBoardPressure(['unitCopies' => 10, 'meanMight' => 3.1, 'byTurn' => []]);
        $analysis->setCombatModifiers(['printedMight' => 31, 'attackMight' => 44, 'defenceMight' => 31]);

        $tensions = (new RiftboundKpiPage())->build($analysis)['tensions'];

        self::assertStringContainsString('#18 boardPressure', $tensions[0]['left']);
        self::assertStringContainsString('#21 combatModifiers', $tensions[0]['right']);
        self::assertStringContainsString("l'écart est l'information", $tensions[0]['explanation']);
    }

    /**
     * **`consistencyThreshold` est la seule hypothèse marquée.**
     *
     * C'est la seule dont §12.7 autorise qu'une valeur dépende, à condition que le seuil soit
     * affiché à côté. Les autres sont des faits du calcul, pas des seuils d'appréciation :
     * en marquer une seconde rouvrirait la porte à colorer sans seuil.
     */
    public function test_only_the_caller_threshold_is_marked_live(): void
    {
        $page = (new RiftboundKpiPage())->build($this->minimalAnalysis());

        $live = array_values(array_filter($page['parameters'], static fn (array $p): bool => $p['live']));

        self::assertCount(1, $live);
        self::assertSame('consistencyThreshold', $live[0]['key']);
        self::assertSame('true', $this->parameter($page['parameters'], 'onThePlay'));
        self::assertSame('[]', $this->parameter($page['parameters'], 'extraDrawsByTurn'));
    }

    /**
     * Une analyse réduite au strict nécessaire : l'horizon, les paramètres, et rien d'autre.
     *
     * Volontairement pauvre — c'est le cas qui casse. Un deck fraîchement créé et analysé une
     * fois ressemble à ceci bien plus qu'au deck préconstruit sur lequel on regarde la page.
     */
    private function minimalAnalysis(): DeckAnalyse
    {
        $analysis = new DeckAnalyse();
        $analysis->setComputedAt(new \DateTimeImmutable('2026-08-04 10:00:00'));
        $analysis->setAlgorithmVersion('3.0');
        $analysis->setParameters([
            'onThePlay' => true,
            'consistencyThreshold' => 0.5,
            'extraDrawsByTurn' => [],
            'extraRunesByTurn' => [],
            'openingHandSize' => 4,
            'mainDeckSize' => 39,
        ]);
        $analysis->setDeckExhaustion([
            'mainDeckSize' => 39,
            'exhaustionTurn' => null,
            'validThroughTurn' => 6,
            'byTurn' => [
                1 => ['cardsSeen' => 5, 'remaining' => 34, 'exhausted' => false],
                2 => ['cardsSeen' => 6, 'remaining' => 33, 'exhausted' => false],
            ],
        ]);

        return $analysis;
    }

    /**
     * @param list<KpiFamily> $families
     */
    private function family(array $families, string $key): KpiFamily
    {
        foreach ($families as $family) {
            if ($family->key === $key) {
                return $family;
            }
        }

        self::fail(sprintf('Famille « %s » absente.', $key));
    }

    /**
     * @param list<KpiFamily> $families
     */
    private function card(array $families, string $method): KpiCard
    {
        foreach ($families as $family) {
            foreach ($family->cards as $card) {
                if ($card->method === $method) {
                    return $card;
                }
            }
        }

        self::fail(sprintf('KPI « %s » absent.', $method));
    }

    /**
     * @param list<array{key: string, value: string, live: bool}> $parameters
     */
    private function parameter(array $parameters, string $key): ?string
    {
        foreach ($parameters as $parameter) {
            if ($parameter['key'] === $key) {
                return $parameter['value'];
            }
        }

        return null;
    }
}
