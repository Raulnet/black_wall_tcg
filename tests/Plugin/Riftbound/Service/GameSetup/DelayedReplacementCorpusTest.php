<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Replacement\ReplacementObject;
use App\Plugin\Riftbound\Game\Replacement\ReplacementVerb;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\DelayedAbilityShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\TestCase;

/**
 * **391.3 — la somme close des QUATRE Replacements retardés du corpus**, lue sur les artefacts
 * RÉELS (la stance de {@see DeathReplacementShapeTest}).
 *
 * | Carte | `cardId` | Verdict |
 * |---|---|---|
 * | `Highlander` | ogs-020-024 | **lu** — `[recall exhausted]` |
 * | `Tactical Retreat` | unl-175-219 | **lu** — `[heal, exhaust, recall]` |
 * | `Unlicensed Armory` | ogn-023-298 | **lu** — `[recall exhausted]`, OPTIONNEL avec son coût `[Fury]` (task-160) |
 * | `Smite` | unl-007-219 | **lu** — `[banish]` (task-144, ⚖️ n°1 option A) |
 *
 * Depuis la task-160, le « *you may pay [Fury]* » de la troisième est une question posée au point
 * d'interception, avant le pas rejoué ({@see DelayedAbilityShape} `#loptionnel-descend`).
 */
final class DelayedReplacementCorpusTest extends TestCase
{
    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** « *Choose a friendly unit. The next time it dies this turn, recall it exhausted instead.* » */
    private const HIGHLANDER = 'ogs-020-024';

    /** « *… The next time it would die this turn, heal it, exhaust it, and recall it instead.* » */
    private const TACTICAL_RETREAT = 'unl-175-219';

    /** « *… you may pay [Fury] to recall it exhausted instead.* » */
    private const ARMORY = 'ogn-023-298';

    /** « *Deal 3 to a unit at a battlefield. If it would die this turn, banish it instead.* » */
    private const SMITE = 'unl-007-219';

    /**
     * **428 — `Smite` est un Replacement RETARDÉ, et sa grammaire l'écrit ainsi** (task-144, ⚖️ n°1).
     *
     * Elle arrivait jusque-là en existence NIÉE, byte pour byte celle de `Disintegrate` (« *If this
     * kills it* ») : deux textes que la règle sépare — un Replacement (391.3) et une lecture à
     * l'exécution (323.4) — sous un même nœud.
     */
    public function test_smite_reads_a_single_banish_bound_to_the_struck_unit(): void
    {
        $node = $this->delayedNodeOf(self::SMITE);
        self::assertSame('this_turn', $node['scope'], 'rule 391.3 : « *this turn* »');
        self::assertSame('permanent_killed', $node['eventId']);

        $instruction = DelayedAbilityShape::read($node);

        self::assertTrue($instruction->bound, 'rule 359.3.e.14 : « *it* » est la cible du Deal');
        self::assertCount(1, $instruction->replacement);
        self::assertSame(ReplacementVerb::Banish, $instruction->replacement[0]->verb, 'rule 428');
        self::assertSame(ReplacementObject::DyingObject, $instruction->replacement[0]->on);
    }

    /** **457 + 415 — un seul verbe, et l'état d'arrivée voyage avec lui.** */
    public function test_highlander_reads_a_single_recall(): void
    {
        $instruction = DelayedAbilityShape::read($this->delayedNodeOf(self::HIGHLANDER));

        self::assertNull($instruction->applies, '359.3.e.14 — l’objet est NOMMÉ, jamais décrit');
        self::assertTrue($instruction->bound);
        self::assertCount(1, $instruction->replacement);
        self::assertSame(ReplacementVerb::Recall, $instruction->replacement[0]->verb);
        self::assertSame(ReplacementObject::DyingObject, $instruction->replacement[0]->on);
        self::assertTrue($instruction->replacement[0]->exhausted, 'rule 415');
    }

    /** **359.3.d — trois verbes, dans l'ordre du texte**, et la `sequence` nichée est aplatie. */
    public function test_tactical_retreat_reads_three_verbs_in_order(): void
    {
        $instruction = DelayedAbilityShape::read($this->delayedNodeOf(self::TACTICAL_RETREAT));

        self::assertSame(
            [ReplacementVerb::Heal, ReplacementVerb::Exhaust, ReplacementVerb::Recall],
            array_map(static fn (object $step): mixed => $step->verb, $instruction->replacement),
            'rule 359.3.d',
        );
        self::assertFalse($instruction->replacement[2]->exhausted, '« *recall it* », sans état');
    }

    /**
     * **371.2 — la troisième se lit avec son COÛT** (task-160) : « *you may pay [Fury] to recall it
     * exhausted instead* », la question posée au point d'interception.
     */
    public function test_the_armory_reads_its_optional_cost(): void
    {
        $instruction = DelayedAbilityShape::read($this->delayedNodeOf(self::ARMORY));

        self::assertNotNull($instruction->replacementCost, 'rule 371.2');
        self::assertSame(1, $instruction->replacementCost->resources->power);
        self::assertSame(['fury'], $instruction->replacementCost->resources->domains);
        self::assertFalse($instruction->replacementCost->exhaustsSource, 'rule 393 : aucune source');
        self::assertTrue($this->compiler()->compile(self::ARMORY)->isExecutable);
    }

    /** **Les trois autres COMPILENT**, et c'est ce que la couverture mesure. */
    public function test_the_three_others_compile(): void
    {
        foreach ([self::HIGHLANDER, self::TACTICAL_RETREAT, self::SMITE] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);

            self::assertTrue($compiled->isExecutable, sprintf('%s : %s', $cardId, (string) $compiled->detail));
        }
    }

    /**
     * Le nœud `delayed` de la carte, lu sur son artefact RÉEL.
     *
     * @return array<string, mixed>
     */
    private function delayedNodeOf(string $cardId): array
    {
        $artifact = (new RiftboundCardAstReader(self::CORPUS))->read($cardId) ?? [];
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            $effect = is_array($ability) ? ($ability['effect'] ?? null) : null;
            $steps = is_array($effect) ? ($effect['steps'] ?? []) : [];

            foreach (is_array($steps) ? $steps : [] as $step) {
                if (is_array($step) && ($step['kind'] ?? null) === 'delayed') {
                    return $step;
                }
            }
        }

        self::fail(sprintf('%s ne porte aucun nœud `delayed` — l’artefact a bougé.', $cardId));
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader(self::CORPUS),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            new DeclaredCharacteristics(),
        );
    }
}
