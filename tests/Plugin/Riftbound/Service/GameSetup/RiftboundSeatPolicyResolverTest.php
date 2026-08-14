<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepsForPlanPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlan;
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
 * **Le repli reste le chemin majoritaire, et il a cessé d'être le seul.** Depuis que le dériveur
 * existe (task-14), six decks du corpus sur trente-quatre portent un playbook — ceux qui ne
 * portent **qu'une** chaîne, les vingt-six autres étant refusés tant que le critère qui nomme LA
 * chaîne n'est pas mesuré. Les deux branches sont donc exercées ici, et il le faut : celle du
 * repli parce qu'elle reste le chemin de la majorité du corpus, celle du plan parce qu'elle est
 * enfin atteinte par de vraies données.
 *
 * Ce qui est gardé ici :
 *
 * - un comportement **nommé** traverse le catalogue et n'est jamais réinterprété — une seule
 *   classe décide de ce qu'un nom veut dire ;
 * - `deck_plan` **ne devine jamais un plan**. Sans playbook, sans deck, ou avec un plan dont ce
 *   résolveur ne sait pas construire le critère, il se replie. Choisir une chaîne à la place du
 *   deck serait un verdict, ce que `ChainCriteriaFactory` interdit explicitement ;
 * - **avec un plan lisible, il ne se replie plus** — et la différence se lit dans le nom de la
 *   politique rendue, donc dans la partie : `keeps_for:{critère}` au lieu d'`unplayable_first_turn`.
 *   C'est le critère d'acceptation de la task-14, et le premier moment où « le repli se lit dans la
 *   partie » (`.agent/database.md`) montre un plan **suivi** plutôt qu'un plan absent.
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

    /**
     * **Le critère d'acceptation de la task-14 : un plan dérivé joue, et la partie le dit.**
     *
     * Le deck porte une chaîne, le playbook la nomme au point `d0`, et le résolveur rend la
     * politique du plan — dont le nom cite le critère. `RiftboundCpuMulligan` consigne
     * `$policy->name()` dans `decidedBy`, donc c'est ce nom-là qui distingue après coup un plan
     * suivi d'un repli, ce que la colonne `behaviour` (qui dit `deck_plan` dans les deux cas) ne
     * peut pas faire.
     */
    public function test_a_deck_whose_plan_is_readable_no_longer_falls_back(): void
    {
        file_put_contents($this->playbookDir.'/a_deck.playbook.json', json_encode([
            'archetype' => DeckPlan::UNDERIVED,
            'entries' => [[
                'name' => 'event:move',
                'criterion' => 'chain_distance:event:move:d0',
                'chains' => ['event:move'],
            ]],
        ], \JSON_THROW_ON_ERROR));

        file_put_contents($this->playbookDir.'/index.json', json_encode([
            'provides' => ['event:move' => ['p1']],
            'requires' => ['event:move' => ['c1']],
        ], \JSON_THROW_ON_ERROR));

        $policy = $this->resolver($this->playbookDir.'/index.json')
            ->resolve(RiftboundSeatPolicyResolver::DEFAULT, $this->deckWithChain(), 0, onThePlay: true);

        self::assertSame(
            KeepsForPlanPolicy::PREFIX.':chain_distance:event:move:d0',
            $policy->name(),
            'un plan lisible doit être suivi, et son nom doit le prouver dans la partie',
        );
        self::assertNotSame(UnplayableFirstTurnPolicy::NAME, $policy->name());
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

    /** Un deck dont les deux extrémités de la chaîne sont réellement en main deck. */
    private function deckWithChain(): Deck
    {
        $deck = $this->deck('A Deck');
        foreach (['p1', 'c1'] as $originId) {
            $card = (new CardRiftbound())->setOriginId($originId);
            $card->setName($originId);
            $deck->addDeckCard(
                (new DeckCard())->setCard($card)
                    ->setSection(RiftboundDeckListParser::SECTIONS['maindeck'])
                    ->setQuantity(3),
            );
        }

        return $deck;
    }

    private function resolver(?string $indexPath = null): RiftboundSeatPolicyResolver
    {
        return new RiftboundSeatPolicyResolver(
            new DeckPlaybookLoader($this->playbookDir),
            // Un index vide par défaut : la plupart de ces cas n'éprouvent pas la dérivation des
            // chaînes mais le fait que le résolveur ne se rabatte sur aucune. Le cas du plan
            // lisible, lui, en passe un vrai.
            new ChainCriteriaFactory(new RiftboundDeckInteractions(
                new InteractionIndex($indexPath ?? $this->playbookDir.'/absent-index.json'),
                new ChainCeiling(new EffectEventMap(self::KNOWLEDGE.'/EffectEventMap.json')),
                new ChainYield(),
                new RiftboundCardAstReader($this->playbookDir),
            )),
            new MulliganPolicyCatalog(),
            new RiftboundDeckListParser(),
        );
    }
}
