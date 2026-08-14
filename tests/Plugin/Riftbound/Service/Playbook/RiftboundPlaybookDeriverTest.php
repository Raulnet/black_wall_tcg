<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlan;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Kpi\RiftboundComboKpi;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\Playbook\ChainSelectionNotNamedException;
use App\Plugin\Riftbound\Service\Playbook\RiftboundChainCandidates;
use App\Plugin\Riftbound\Service\Playbook\RiftboundPlaybookDeriver;
use App\Plugin\Riftbound\Service\Playbook\RiftboundPlaybookWriter;
use PHPUnit\Framework\TestCase;

/**
 * Le dériveur de playbook : **ce qu'il écrit, et surtout ce qu'il refuse d'écrire.**
 *
 * <a id="refus"></a>
 * **Le refus est le sujet, pas le cas de bord.** Vingt-six des trente-quatre decks du corpus
 * portent plusieurs chaînes, donc « choisir laquelle » est le chemin réel — et c'est précisément la
 * décision qui doit se mesurer plutôt que se prendre. Un dériveur qui trancherait en attendant
 * écrirait un plan que personne n'a choisi, suivi dans git, que la confrontation mesurerait comme
 * s'il voulait dire quelque chose.
 *
 * <a id="tracabilite"></a>
 * **La traçabilité est vérifiée sur la STRUCTURE, jamais sur un exemple.** Le test ne compare pas
 * le fichier à un modèle attendu : il énumère les chemins de valeur que le payload porte
 * réellement et exige que **chacun** soit cité dans `derivedFrom.values`. Un champ ajouté demain
 * sans sa mesure fait rougir ce test sans que personne ait à y penser — c'est la différence
 * contractuelle entre une hypothèse et un verdict, tenue par une forme et pas par une promesse.
 */
final class RiftboundPlaybookDeriverTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private string $dir = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/playbook-derive-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /** Une seule chaîne : le plan se dérive, et il nomme cette chaîne-là. */
    public function test_a_deck_with_one_chain_yields_that_chain_as_its_plan(): void
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());

        self::assertIsArray($payload);
        self::assertSame(['event:move'], $payload['entries'][0]['chains']);
        self::assertSame('chain_distance:event:move:d0', $payload['entries'][0]['criterion']);
    }

    /**
     * Plusieurs chaînes : **refus bruyant**, et le refus nomme ce qu'il faut trancher.
     *
     * Aucun repli, aucune préférence — la même règle que `ChainCriteriaFactory` tient de l'autre
     * côté, et pour la même raison : « la chaîne au plus haut plafond » serait un verdict.
     */
    public function test_several_chains_are_refused_rather_than_arbitrated(): void
    {
        $deriver = $this->deriver([
            'event:move' => ['provides' => ['p1'], 'requires' => ['c1']],
            'event:kill' => ['provides' => ['c1'], 'requires' => ['p2']],
        ]);

        try {
            $deriver->derive($this->deck());
            self::fail('un deck à plusieurs chaînes doit être refusé, jamais arbitré');
        } catch (ChainSelectionNotNamedException $refusal) {
            self::assertCount(2, $refusal->candidates);
            self::assertStringContainsString('event:move', $refusal->getMessage());
            self::assertStringContainsString('event:kill', $refusal->getMessage());
        }
    }

    /** Aucune chaîne : rien à dériver, et rien n'est écrit — un plan vide se lirait comme un plan. */
    public function test_a_deck_with_no_chain_yields_no_playbook(): void
    {
        self::assertNull($this->deriver([])->derive($this->deck()));
    }

    /**
     * Une chaîne dont une extrémité n'est **jamais tirable** ne peut pas fonder un plan.
     *
     * Le critère la chercherait en main à chaque fois sans jamais l'y trouver, donc la politique du
     * plan mulliganerait toutes les mains jusqu'à la limite. Ici le consommateur n'est qu'au
     * Champion Zone : le KPI le tient pour toujours disponible, la main ne le voit jamais.
     */
    public function test_a_chain_no_hand_can_reach_is_not_a_plan(): void
    {
        $deriver = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['champ']]]);

        self::assertNull($deriver->derive($this->deck()), 'une extrémité hors main ne fonde aucun plan');
    }

    /**
     * **Chaque valeur du fichier cite sa mesure** — vérifié en énumérant les chemins que le payload
     * porte, pas en le comparant à un modèle.
     */
    public function test_every_value_of_the_playbook_names_the_measure_it_rests_on(): void
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());

        self::assertIsArray($payload);
        $cited = array_keys($payload['derivedFrom']['values']);

        $paths = self::valuePathsOf($payload);
        self::assertNotSame([], $paths, 'un payload sans chemin de valeur ne prouverait rien');

        foreach ($paths as $path) {
            self::assertContains(
                $path,
                $cited,
                sprintf('la valeur "%s" n\'est adossée à aucune mesure — une hypothèse cite ce qui la fonde', $path),
            );
        }
    }

    /** L'aveu est écrit, et le loader le relit comme une **absence** de plan, jamais comme un plan. */
    public function test_the_archetype_is_an_aveu_the_loader_reads_as_no_plan(): void
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());

        self::assertIsArray($payload);
        self::assertSame(DeckPlan::UNDERIVED, $payload['archetype']);

        $this->writer()->write('a_deck', $payload, '2026-08-15');
        $playbook = (new DeckPlaybookLoader($this->dir))->load('a_deck');

        self::assertNotNull($playbook);
        self::assertNull($playbook->plan, 'un aveu ne doit pas pouvoir se comparer à un archétype réel');
        self::assertSame('chain_distance:event:move:d0', $playbook->entries[0]->criterion);
    }

    /**
     * **Deux passages, aucun diff** — la propriété qui rend le suivi git utile.
     *
     * Le second passage se fait un jour plus tard exprès : c'est le cas qu'une horloge posée à
     * chaque exécution casserait, et il serait invisible en relançant dans la même seconde.
     */
    public function test_deriving_twice_changes_nothing_even_on_another_day(): void
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($payload);

        $writer = $this->writer();
        self::assertTrue($writer->write('a_deck', $payload, '2026-08-15'), 'le premier passage écrit');
        $first = (string) file_get_contents($writer->pathFor('a_deck'));

        self::assertFalse($writer->write('a_deck', $payload, '2026-09-30'), 'le second ne réécrit rien');
        self::assertSame($first, (string) file_get_contents($writer->pathFor('a_deck')));
        self::assertStringContainsString('"derivedAt": "2026-08-15"', $first, 'la date data le CONTENU');
    }

    /** Un contenu qui change renouvelle la date : le fichier ne bouge que quand l'étude bouge. */
    public function test_a_changed_derivation_renews_the_date(): void
    {
        $writer = $this->writer();
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($payload);
        $writer->write('a_deck', $payload, '2026-08-15');

        $other = $this->deriver(['event:kill' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($other);
        self::assertTrue($writer->write('a_deck', $other, '2026-09-30'));
        self::assertStringContainsString(
            '"derivedAt": "2026-09-30"',
            (string) file_get_contents($writer->pathFor('a_deck')),
        );
    }

    /**
     * Les chemins de **valeur** du payload — ce dont la provenance doit rendre compte.
     *
     * `derivedFrom` en est exclu : c'est la provenance elle-même, et exiger qu'elle se cite
     * produirait une récursion sans rien garder. Les champs de forme (`formatVersion`, `deck`) le
     * sont aussi : ils identifient le fichier, ils n'affirment rien sur le deck.
     *
     * @param array<string, mixed> $payload
     *
     * @return list<string>
     */
    private static function valuePathsOf(array $payload): array
    {
        $paths = ['archetype'];
        foreach ($payload['entries'] as $index => $entry) {
            foreach (array_keys($entry) as $field) {
                $paths[] = $field === 'chains'
                    ? sprintf('entries[%d].chains[0]', $index)
                    : sprintf('entries[%d].%s', $index, $field);
            }
        }

        return $paths;
    }

    /**
     * @param array<string, array{provides: list<string>, requires: list<string>}> $chains
     */
    private function deriver(array $chains): RiftboundPlaybookDeriver
    {
        $provides = $requires = [];
        foreach ($chains as $key => $ends) {
            $provides[$key] = $ends['provides'];
            $requires[$key] = $ends['requires'];
        }

        file_put_contents(
            $this->dir . '/index.json',
            json_encode(['provides' => $provides, 'requires' => $requires], \JSON_THROW_ON_ERROR),
        );

        return new RiftboundPlaybookDeriver(
            new RiftboundChainCandidates(
                new RiftboundDeckCompositionBuilder(),
                new RiftboundDeckInteractions(
                    new InteractionIndex($this->dir . '/index.json'),
                    new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json')),
                    new ChainYield(),
                    // Aucun artefact : le plafond vaut alors 0 et le rendement est vide, ce qui
                    // n'entre dans aucune des valeurs éprouvées ici.
                    new RiftboundCardAstReader($this->dir),
                ),
                new RiftboundComboKpi(
                    new Hypergeometric(),
                    new RiftboundRecursionProfiler(new RiftboundCardAstReader($this->dir)),
                ),
            ),
            new RiftboundDeckListParser(),
        );
    }

    private function writer(): RiftboundPlaybookWriter
    {
        return new RiftboundPlaybookWriter($this->dir);
    }

    /**
     * Un deck à trois cartes tirables et un Chosen Champion — de quoi porter une chaîne dont les
     * deux bouts se piochent, et une dont un bout ne se pioche jamais.
     */
    private function deck(): Deck
    {
        $deck = (new Deck())->setName('A Deck');
        foreach ([
            ['p1', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            ['p2', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            ['c1', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            ['champ', RiftboundDeckListParser::SECTIONS['champion'], 1],
        ] as [$originId, $section, $quantity]) {
            $card = new CardRiftbound();
            $card->setOriginId($originId)->setName($originId);
            $deck->addDeckCard(
                (new DeckCard())->setCard($card)->setSection($section)->setQuantity($quantity),
            );
        }

        return $deck;
    }
}
