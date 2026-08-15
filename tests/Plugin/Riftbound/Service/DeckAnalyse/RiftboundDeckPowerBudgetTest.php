<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Game\Entity\Domain;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Kpi\RiftboundAnalysisWindow;
use App\Plugin\Riftbound\Kpi\RiftboundResourceKpi;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckPowerBudget;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use PHPUnit\Framework\TestCase;

/**
 * Le budget de Power par domaine — **deux colonnes de nombres, et aucun troisième**.
 *
 * Les artefacts sont des fixtures écrites ici plutôt que le corpus : le panneau doit se tenir sur
 * une carte bi-domaine, un montant non constant et un domaine non écrit, et le corpus n'offre pas
 * les trois dans une même liste courte. Le contrôle contre le corpus réel est ailleurs, et il est
 * celui qui compte — l'[invariant KPI 17](#invariant) ci-dessous, qui vaut sur n'importe quelle
 * composition.
 */
final class RiftboundDeckPowerBudgetTest extends TestCase
{
    private string $astDir;

    protected function setUp(): void
    {
        $this->astDir = sys_get_temp_dir() . '/rb-power-budget-' . bin2hex(random_bytes(6));
        mkdir($this->astDir, 0o777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->astDir . '/*.json') ?: [] as $file) {
            unlink($file);
        }

        if (is_dir($this->astDir)) {
            rmdir($this->astDir);
        }
    }

    /** La lecture principale : chaque domaine, ce qu'il consomme et ce qu'il offre. */
    public function test_it_counts_printed_demand_and_rune_supply_by_domain(): void
    {
        $composition = $this->composition(
            main: [
                // 3 copies x 2 Power Chaos = 6
                'chaos-spell' => [$this->card('chaos-spell', power: 2, domains: ['chaos']), 3],
                // 2 copies x 1 Power Fury = 2
                'fury-unit' => [$this->card('fury-unit', power: 1, domains: ['fury']), 2],
                // Aucun Power : elle ne pèse sur aucune ligne, ce qui est la lecture du KPI 15.
                'energy-only' => [$this->card('energy-only', power: 0, domains: ['chaos']), 3],
            ],
            runes: ['chaos' => 7, 'fury' => 5],
        );

        $budget = $this->budget()->measure($composition, $this->window($composition));

        self::assertSame(
            [
                ['domain' => 'chaos', 'demand' => ['printed' => 6, 'text' => 0], 'supply' => ['runes' => 7, 'providers' => 0]],
                ['domain' => 'fury', 'demand' => ['printed' => 2, 'text' => 0], 'supply' => ['runes' => 5, 'providers' => 0]],
            ],
            $budget['byDomain'],
        );
    }

    /**
     * Le `Seal of Discord` de la demande de Raulnet : un `add_resource` de domaine nommé s'ajoute
     * à l'offre du domaine, **avec ses exemplaires**.
     */
    public function test_a_named_power_provider_adds_to_the_supply_of_its_domain(): void
    {
        $this->artifact('seal', [
            'kind' => 'action',
            'effectId' => 'add_resource',
            'resource' => 'power',
            'domain' => 'chaos',
            'amount' => ['kind' => 'constant', 'amount' => 1],
        ]);

        $composition = $this->composition(
            main: [
                'seal' => [$this->card('seal', power: 0, domains: ['chaos']), 3],
                'chaos-spell' => [$this->card('chaos-spell', power: 2, domains: ['chaos']), 2],
            ],
            runes: ['chaos' => 6],
        );

        $budget = $this->budget()->measure($composition, $this->window($composition));

        self::assertSame(
            [['domain' => 'chaos', 'demand' => ['printed' => 4, 'text' => 0], 'supply' => ['runes' => 6, 'providers' => 3]]],
            $budget['byDomain'],
        );
    }

    /** Un coût que le TEXTE demande est une seconde source de demande, jamais mêlée à l'imprimé. */
    public function test_a_text_cost_is_counted_apart_from_the_printed_one(): void
    {
        $this->artifact('equip', [
            'kind' => 'resource',
            'resource' => 'power',
            'domain' => 'order',
            'amount' => 2,
        ]);

        $composition = $this->composition(
            main: ['equip' => [$this->card('equip', power: 1, domains: ['order']), 2]],
            runes: ['order' => 12],
        );

        $budget = $this->budget()->measure($composition, $this->window($composition));

        self::assertSame(
            [['domain' => 'order', 'demand' => ['printed' => 2, 'text' => 4], 'supply' => ['runes' => 12, 'providers' => 0]]],
            $budget['byDomain'],
        );
    }

    /**
     * **La ligne ambiguë, et le fait qu'elle ne se répartit sur rien.** Une carte bi-domaine à
     * Power non nul ne dit pas si son coût est « l'un ou l'autre » ou « un de chaque ».
     */
    public function test_a_multi_domain_printed_cost_is_admitted_and_never_split(): void
    {
        $composition = $this->composition(
            main: [
                'hybrid' => [$this->card('hybrid', power: 2, domains: ['mind', 'body']), 3],
                'mono' => [$this->card('mono', power: 1, domains: ['mind']), 1],
            ],
            runes: ['mind' => 6, 'body' => 6],
        );

        $budget = $this->budget()->measure($composition, $this->window($composition));

        // Ni sous `mind`, ni sous `body`, ni sous les deux.
        self::assertSame(
            [
                ['domain' => 'body', 'demand' => ['printed' => 0, 'text' => 0], 'supply' => ['runes' => 6, 'providers' => 0]],
                ['domain' => 'mind', 'demand' => ['printed' => 1, 'text' => 0], 'supply' => ['runes' => 6, 'providers' => 0]],
            ],
            $budget['byDomain'],
        );

        self::assertSame(
            [['reason' => 'multi_domain', 'cards' => 1, 'copies' => 3, 'power' => 6]],
            $budget['ambiguous']['demand'],
        );
    }

    /**
     * Un `add_resource` sans domaine écrit **n'est pas** attribué : la 163.2.b (Power Universal) et
     * un domaine non dit sont indistinguables dans l'artefact.
     */
    public function test_a_provider_without_a_written_domain_is_admitted_rather_than_attributed(): void
    {
        $this->artifact('nameless', [
            'kind' => 'action',
            'effectId' => 'add_resource',
            'resource' => 'power',
            'domain' => null,
            'amount' => ['kind' => 'constant', 'amount' => 1],
        ]);

        $composition = $this->composition(
            main: ['nameless' => [$this->card('nameless', power: 0, domains: ['calm']), 2]],
            runes: ['calm' => 12],
        );

        $budget = $this->budget()->measure($composition, $this->window($composition));

        self::assertSame(0, $budget['byDomain'][0]['supply']['providers']);
        self::assertSame(
            [['reason' => 'undeclared_domain', 'cards' => 1, 'copies' => 2, 'power' => 2]],
            $budget['ambiguous']['supply'],
        );
    }

    /** Un montant que l'artefact ne rend pas constant n'a aucun nombre à sommer. */
    public function test_an_uncountable_amount_is_admitted_with_no_power(): void
    {
        $this->artifact('henge', [
            'kind' => 'action',
            'effectId' => 'add_resource',
            'resource' => 'power',
            'domain' => 'fury',
            'amount' => ['kind' => 'chosen_amount'],
        ]);

        $composition = $this->composition(
            main: ['henge' => [$this->card('henge', power: 0, domains: ['fury']), 1]],
            runes: ['fury' => 12],
        );

        $budget = $this->budget()->measure($composition, $this->window($composition));

        self::assertSame(0, $budget['byDomain'][0]['supply']['providers']);
        self::assertSame(
            [['reason' => 'uncountable_amount', 'cards' => 1, 'copies' => 1, 'power' => 0]],
            $budget['ambiguous']['supply'],
        );
    }

    /** Un deck sans fournisseur n'a pas de ligne ambiguë : une section vide, pas une section nulle. */
    public function test_a_deck_without_any_provider_admits_nothing(): void
    {
        $composition = $this->composition(
            main: ['mono' => [$this->card('mono', power: 1, domains: ['calm']), 3]],
            runes: ['calm' => 12],
        );

        $budget = $this->budget()->measure($composition, $this->window($composition));

        self::assertSame([], $budget['ambiguous']['supply']);
        self::assertSame([], $budget['ambiguous']['demand']);
        self::assertSame(
            [['domain' => 'calm', 'demand' => ['printed' => 3, 'text' => 0], 'supply' => ['runes' => 12, 'providers' => 0]]],
            $budget['byDomain'],
        );
    }

    /**
     * <a id="invariant"></a>
     * **L'invariant qui rattache ce panneau aux KPI sans qu'il les relise.** Le
     * [KPI 17](../../../../../src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md#kpi-17)
     * compte chaque carte **une fois**, donc la somme de toutes les lignes `demand.printed` plus la
     * ligne ambiguë lui est exactement égale.
     *
     * C'est ce qui prouve qu'aucune carte n'est perdue ni comptée deux fois — et c'est aussi ce qui
     * **distingue** ce panneau du KPI 15, qui compte le Power d'une bi-domaine sous chacun de ses
     * domaines et dépasse donc ce total.
     */
    public function test_printed_demand_plus_the_ambiguous_line_equals_the_kpi_17_total(): void
    {
        $composition = $this->composition(
            main: [
                'hybrid' => [$this->card('hybrid', power: 2, domains: ['mind', 'body']), 3],
                'mono' => [$this->card('mono', power: 1, domains: ['mind']), 2],
                'other' => [$this->card('other', power: 3, domains: ['fury']), 1],
                'free' => [$this->card('free', power: 0, domains: ['calm']), 4],
            ],
            runes: ['mind' => 6, 'body' => 6],
        );
        $window = $this->window($composition);

        $budget = $this->budget()->measure($composition, $window);

        $printed = array_sum(array_column(array_column($budget['byDomain'], 'demand'), 'printed'));
        $admitted = array_sum(array_column($budget['ambiguous']['demand'], 'power'));

        $kpi17 = $this->resourceKpi()->powerBalance($composition, $window);

        self::assertSame($kpi17['powerDemanded'], $printed + $admitted);

        // Et la divergence avec le KPI 15 est réelle, pas théorique : il compte la bi-domaine
        // sous ses DEUX domaines, donc il dépasse le total que le KPI 17 tient.
        $kpi15 = $this->resourceKpi()->domainBalance($composition, $window);
        $spread = array_sum(array_column($kpi15['byDomain'], 'powerDemanded'));

        self::assertGreaterThan($kpi17['powerDemanded'], $spread);
    }

    /** Ce que la population écarte est **compté**, jamais tu (#population). */
    public function test_power_carrying_cards_outside_the_main_deck_are_counted_and_named(): void
    {
        $composition = new RiftboundDeckComposition(
            mainCards: ['mono' => ['card' => $this->card('mono', power: 1, domains: ['fury']), 'quantity' => 3]],
            mainDeckSize: 3,
            runeSplit: ['fury' => 12],
            runeDeckSize: 12,
            championLegend: $this->card('legend', power: 2, domains: ['fury']),
            battlefields: ['bf' => ['card' => $this->card('bf', power: 0, domains: []), 'quantity' => 1]],
        );

        $budget = $this->budget()->measure($composition, $this->window($composition));

        // Le Legend porte un Power et n'est dans aucune colonne ; le battlefield n'en porte pas.
        self::assertSame(['cards' => 1, 'copies' => 1], $budget['outside']);
    }

    /** Aucun verdict : ni écart, ni ratio, ni note, ni couleur nulle part dans la charge utile. */
    public function test_the_payload_carries_no_verdict(): void
    {
        $composition = $this->composition(
            main: ['mono' => [$this->card('mono', power: 1, domains: ['calm']), 3]],
            runes: ['calm' => 12],
        );

        $budget = $this->budget()->measure($composition, $this->window($composition));
        $flat = json_encode($budget, \JSON_THROW_ON_ERROR);

        foreach (['gap', 'ratio', 'score', 'severity', 'colour', 'color', 'status', 'grade'] as $forbidden) {
            self::assertStringNotContainsString('"' . $forbidden . '"', $flat);
        }
    }

    /** Le KPI voisin, monté ici pour être **confronté** au budget et jamais recopié. */
    private function resourceKpi(): RiftboundResourceKpi
    {
        return new RiftboundResourceKpi(
            new Hypergeometric(),
            new RiftboundRecursionProfiler(new RiftboundCardAstReader($this->astDir)),
        );
    }

    private function budget(): RiftboundDeckPowerBudget
    {
        return new RiftboundDeckPowerBudget(
            new RiftboundDeckCompositionBuilder(),
            new RiftboundCardAstReader($this->astDir),
        );
    }

    /** @param array<string, mixed> $node */
    private function artifact(string $originId, array $node): void
    {
        file_put_contents(
            $this->astDir . '/' . $originId . '.json',
            json_encode(['cardId' => $originId, 'abilities' => [$node]], \JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @param array<string, array{0: CardRiftbound, 1: int}> $main
     * @param array<string, int>                             $runes
     */
    private function composition(array $main, array $runes): RiftboundDeckComposition
    {
        $cards = [];
        $size = 0;
        foreach ($main as $originId => [$card, $quantity]) {
            $cards[$originId] = ['card' => $card, 'quantity' => $quantity];
            $size += $quantity;
        }

        return new RiftboundDeckComposition(
            mainCards: $cards,
            mainDeckSize: $size,
            runeSplit: $runes,
            runeDeckSize: array_sum($runes),
        );
    }

    private function window(RiftboundDeckComposition $composition): RiftboundAnalysisWindow
    {
        return RiftboundAnalysisWindow::fromParameters(array_replace(
            RiftboundDeckAnalyse::DEFAULT_PARAMETERS,
            [
                'mainDeckSize' => $composition->mainDeckSize,
                'runeDeckSize' => $composition->runeDeckSize,
                'runeSplit' => $composition->runeSplit,
            ],
        ));
    }

    /** @param list<string> $domains */
    private function card(string $originId, int $power, array $domains): CardRiftbound
    {
        $card = new CardRiftbound();
        $card->setName($originId)->setOriginId($originId);
        $card->setPower($power > 0 ? $power : null);

        foreach ($domains as $domain) {
            $card->addDomain((new Domain())->setOriginId($domain)->setName($domain));
        }

        return $card;
    }
}
