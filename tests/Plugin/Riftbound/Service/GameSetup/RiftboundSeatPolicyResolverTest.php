<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\Simulation\ChainCriteriaFactory;
use PHPUnit\Framework\TestCase;

/**
 * Ce qu'un siège CPU décide quand personne ne le lui a dit.
 *
 * **Le repli est le sujet, pas le cas de bord.** Aucun deck du corpus ne déclare de plan (0 sur
 * 34), donc `deck_plan` se comporte aujourd'hui comme `unplayable_first_turn` sur tout le corpus.
 * Un test qui n'éprouverait que la branche du plan éprouverait du code que rien n'exécute, et
 * laisserait le chemin réel sans garde.
 *
 * Ce qui est gardé ici :
 *
 * - un comportement **nommé** traverse le catalogue et n'est jamais réinterprété — une seule
 *   classe décide de ce qu'un nom veut dire ;
 * - `deck_plan` **ne devine jamais un plan**. Sans playbook, sans deck, ou avec un plan dont ce
 *   résolveur ne sait pas construire le critère, il se replie. Choisir une chaîne à la place du
 *   deck serait un verdict, ce que `ChainCriteriaFactory` interdit explicitement ;
 * - et le repli **est visible**, parce que la politique rendue porte son propre nom : la trace de
 *   la partie dira `unplayable_first_turn`, jamais `keeps_for:…`.
 */
final class RiftboundSeatPolicyResolverTest extends TestCase
{
    private const KNOWLEDGE = __DIR__.'/../../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private string $playbookDir = '';

    protected function setUp(): void
    {
        $this->playbookDir = sys_get_temp_dir().'/playbooks-'.bin2hex(random_bytes(6));
        mkdir($this->playbookDir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->playbookDir.'/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->playbookDir);
    }

    /** Un nom traverse le catalogue : le résolveur n'a pas sa propre table de correspondance. */
    public function test_a_named_behaviour_is_resolved_by_the_catalogue(): void
    {
        $policy = $this->resolver()->resolve(KeepHandPolicy::NAME, $this->deck('Whatever'), 0, onThePlay: true);

        self::assertSame(KeepHandPolicy::NAME, $policy->name());
    }

    /**
     * Le chemin réel : `deck_plan` sur un deck sans plan déclaré.
     *
     * Le repli est `unplayable_first_turn`, mesurée optimale a posteriori sur 100 % des mains d'un
     * deck du corpus — adossé à une mesure, pas à un goût.
     */
    public function test_deck_plan_without_a_playbook_falls_back_to_a_named_policy(): void
    {
        $policy = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::DEFAULT,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );

        self::assertSame(UnplayableFirstTurnPolicy::NAME, $policy->name());
    }

    /** Un siège dont la liste a été supprimée depuis n'a plus de plan à lire — et décide quand même. */
    public function test_deck_plan_without_a_deck_still_produces_a_policy(): void
    {
        $policy = $this->resolver()->resolve(RiftboundSeatPolicyResolver::DEFAULT, null, 1, onThePlay: false);

        self::assertSame(UnplayableFirstTurnPolicy::NAME, $policy->name());
    }

    /**
     * Un plan déclaré dont le critère n'est câblé nulle part se replie — il n'invente rien.
     *
     * C'est le troisième `null` de `fromPlan()`, et il est nommé dans `.agent/roadmap.md` : seul
     * le critère de chaîne est construit, parce que `DerivedChain` est le seul endroit qui produise
     * le critère **et** la politique depuis une dérivation unique.
     */
    public function test_a_plan_naming_an_unsupported_criterion_falls_back(): void
    {
        file_put_contents($this->playbookDir.'/zed_champion_deck.playbook.json', json_encode([
            'archetype' => ['aggro'],
            'entries' => [[
                'name' => 'default',
                'criterion' => 'combo:something_this_resolver_cannot_build',
            ]],
        ], \JSON_THROW_ON_ERROR));

        $policy = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::DEFAULT,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );

        self::assertSame(UnplayableFirstTurnPolicy::NAME, $policy->name(), 'un plan illisible ne se devine pas');
    }

    /** Le slug se redérive du nom, et c'est le pont vers le fichier de playbook. */
    public function test_the_playbook_is_looked_up_under_the_decks_own_slug(): void
    {
        self::assertSame(
            'zed_champion_deck',
            (new RiftboundDeckListParser())->deckSlugFromName('Zed Champion Deck'),
        );
    }

    private function deck(string $name): Deck
    {
        return (new Deck())->setName($name);
    }

    private function resolver(): RiftboundSeatPolicyResolver
    {
        return new RiftboundSeatPolicyResolver(
            new DeckPlaybookLoader($this->playbookDir),
            // Un index vide : ce test n'éprouve pas la dérivation des chaînes, il éprouve que
            // le résolveur ne se rabat sur aucune quand le plan n'en nomme pas une qu'il sait lire.
            new ChainCriteriaFactory(new RiftboundDeckInteractions(
                new InteractionIndex($this->playbookDir.'/absent-index.json'),
                new ChainCeiling(new EffectEventMap(self::KNOWLEDGE.'/EffectEventMap.json')),
                new ChainYield(),
                new RiftboundCardAstReader($this->playbookDir),
            )),
            new MulliganPolicyCatalog(),
            new RiftboundDeckListParser(),
        );
    }
}
