<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Ast\Index\CardCosts;
use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\ReplayChain;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;
use PHPUnit\Framework\TestCase;

/**
 * La dérivation des appariements d'un deck (étape 12), sur une **fixture** et non sur
 * le corpus : ce qui est éprouvé ici est la règle de dérivation, pas l'état du pool.
 *
 * Trois exigences de l'étape, chacune tenue par un test :
 *
 *  1. **par lookup**, jamais en croisant les cartes deux à deux ;
 *  2. une carte qui alimente sa propre demande n'est pas un appariement **entre** deux cartes ;
 *  3. les cinq natures restent **cinq colonnes** — aucun total, aucune moyenne.
 */
final class RiftboundDeckInteractionsTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private string $indexPath;

    /**
     * Un dossier d'artefacts **vide**, et c'est délibéré : ces tests portent sur la règle de
     * dérivation, pas sur le plafond. Une carte sans artefact ne contribue rien au plafond, ce
     * qui laisse `ceiling` à 0 sur la fixture — l'invariant « tout fournisseur d'événement a un
     * plafond ≥ 1 » est vérifié sur le corpus réel par `InteractionIndexTest`, où il a du sens.
     */
    private string $emptyArtifactDir;

    protected function setUp(): void
    {
        $this->indexPath = sys_get_temp_dir() . '/interaction-index-' . uniqid() . '.json';
        $this->emptyArtifactDir = sys_get_temp_dir() . '/cardast-empty-' . uniqid();
        mkdir($this->emptyArtifactDir);
    }

    protected function tearDown(): void
    {
        if (is_file($this->indexPath)) {
            unlink($this->indexPath);
        }

        if (is_dir($this->emptyArtifactDir)) {
            rmdir($this->emptyArtifactDir);
        }
    }

    /**
     * Le cas de référence de l'étape, réduit à sa forme minimale : une carte produit un
     * mouvement achevé (455), une autre s'y déclenche, et rien ne les a comparées.
     */
    public function test_two_cards_meet_on_a_key_they_never_name_to_each_other(): void
    {
        $result = $this->derive(
            ['event:move_completed' => ['mover']],
            ['event:move_completed' => ['watcher']],
            ['mover', 'watcher'],
        );

        self::assertCount(1, $result['pairings']);
        self::assertSame(['mover'], $result['pairings'][0]['providers']);
        self::assertSame(['watcher'], $result['pairings'][0]['consumers']);
        self::assertSame(InteractionIndex::TRIGGER_ENABLING, $result['pairings'][0]['nature']);
    }

    /** Le fournisseur hors du deck ne compte pas : un appariement de corpus n'est pas celui-ci. */
    public function test_a_provider_outside_the_deck_is_not_a_pairing(): void
    {
        $result = $this->derive(
            ['event:move_completed' => ['mover']],
            ['event:move_completed' => ['watcher']],
            ['watcher'],
        );

        self::assertSame([], $result['pairings']);
        self::assertSame(0, $result['byNature'][InteractionIndex::TRIGGER_ENABLING]);
    }

    /**
     * **Une carte qui se répond à elle-même est rendue à part.** `Ride the Wind` bouge une
     * unité puis la redresse : c'est un fait réel, mais le compter avec les appariements
     * gonflerait le plafond d'un deck sans qu'une interaction de plus soit possible.
     */
    public function test_a_card_feeding_its_own_demand_is_counted_apart(): void
    {
        $result = $this->derive(
            ['event:move_completed' => ['loner']],
            ['event:move_completed' => ['loner']],
            ['loner'],
        );

        self::assertSame([], $result['pairings']);
        self::assertSame(0, $result['byNature'][InteractionIndex::TRIGGER_ENABLING]);
        self::assertSame(['loner'], $result['selfPairings'][0]['cards']);
    }

    /**
     * Les six colonnes de §5.2 sont toujours là, y compris celles que rien n'alimente : une
     * colonne vide est un chantier nommé, une colonne absente est un oubli invisible. La
     * sixième — le rejeu, task-233 (⚖️ n°1 A) — est une colonne de plus, jamais une somme.
     */
    public function test_the_six_natures_are_six_columns_and_never_a_score(): void
    {
        $result = $this->derive(
            ['zone:self:trash' => ['filler']],
            ['zone:self:trash' => ['payer']],
            ['filler', 'payer'],
        );

        self::assertSame(
            [
                InteractionIndex::TRIGGER_ENABLING => 0,
                InteractionIndex::COST_ENABLING => 1,
                InteractionIndex::TARGET_ENABLING => 0,
                InteractionIndex::CONDITION_ENABLING => 0,
                InteractionIndex::KEYWORD_COMPOSITION => 0,
                InteractionIndex::REPLAY => 0,
            ],
            $result['byNature'],
        );
    }

    /**
     * Un préfixe de clef qu'aucune nature ne réclame doit se voir. Sans ce relevé, ajouter une
     * clef à l'index sans la rattacher à une des cinq colonnes la ferait disparaître du compte
     * en silence — la forme d'erreur que tout ce dossier cherche à rendre bruyante.
     */
    public function test_a_key_belonging_to_no_nature_is_reported(): void
    {
        $result = $this->derive(
            ['mystery:thing' => ['a']],
            ['mystery:thing' => ['b']],
            ['a', 'b'],
        );

        self::assertSame(['mystery:thing'], $result['unindexed']);
        self::assertSame(0, array_sum($result['byNature']));
    }

    /**
     * @param array<string, list<string>> $provides
     * @param array<string, list<string>> $requires
     * @param list<string>                $deck
     *
     * @return array{pairings: list<array<string, mixed>>, selfPairings: list<array<string, mixed>>,
     *               byNature: array<string, int>, unindexed: list<string>}
     */
    private function derive(array $provides, array $requires, array $deck): array
    {
        file_put_contents($this->indexPath, (string) json_encode([
            'provides' => $provides,
            'requires' => $requires,
        ]));

        return (new RiftboundDeckInteractions(
            new InteractionIndex($this->indexPath),
            new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()),
            new ChainYield(),
            new RiftboundCardAstReader($this->emptyArtifactDir),
            new ChainLink(new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()), new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json')),
            new ReplayChain(new ReplayRoute(new NodeEffect()), new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json'), new CardCosts(self::KNOWLEDGE . '/../Cards/cards.normalized.json'), new ChainYield()),
        ))->derive($deck);
    }
}
