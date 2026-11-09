<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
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
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Decision\MainPhase\FirstPlayThenFirstMovePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OrderedMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepsForPlanPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlan;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Scoring\DeclaredSeatWeights;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicyCatalog;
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
        $resolved = $this->resolver()->resolve(KeepHandPolicy::NAME, $this->deck('Whatever'), 0, onThePlay: true);

        self::assertSame(KeepHandPolicy::NAME, $resolved->mulligan->name());
    }

    /**
     * Le chemin réel : `deck_plan` sur un deck sans plan déclaré.
     *
     * Le repli est `unplayable_first_turn`, mesurée optimale a posteriori sur 100 % des mains d'un
     * deck du corpus — adossé à une mesure, pas à un goût.
     */
    public function test_deck_plan_without_a_playbook_falls_back_to_a_named_policy(): void
    {
        $resolved = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::DEFAULT,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );

        self::assertSame(UnplayableFirstTurnPolicy::NAME, $resolved->mulligan->name());
    }

    /** Un siège dont la liste a été supprimée depuis n'a plus de plan à lire — et décide quand même. */
    public function test_deck_plan_without_a_deck_still_produces_a_policy(): void
    {
        $resolved = $this->resolver()->resolve(RiftboundSeatPolicyResolver::DEFAULT, null, 1, onThePlay: false);

        self::assertSame(UnplayableFirstTurnPolicy::NAME, $resolved->mulligan->name());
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
            'formatVersion' => 1,
            'archetype' => ['aggro'],
            'entries' => [[
                'name' => 'default',
                'criterion' => 'combo:something_this_resolver_cannot_build',
            ]],
        ], \JSON_THROW_ON_ERROR));

        $resolved = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::DEFAULT,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );

        self::assertSame(UnplayableFirstTurnPolicy::NAME, $resolved->mulligan->name(), 'un plan illisible ne se devine pas');
    }

    /**
     * **Le critère d'acceptation de la task-14 : un plan dérivé joue, et la partie le dit.**
     *
     * Le deck porte une chaîne, le playbook la nomme au point `d0`, et le résolveur rend la
     * politique du plan — dont le nom cite le critère. `RiftboundCpuMulligan` consigne
     * `$resolved->mulligan->name()` dans `decidedBy`, donc c'est ce nom-là qui distingue après coup un plan
     * suivi d'un repli, ce que la colonne `behaviour` (qui dit `deck_plan` dans les deux cas) ne
     * peut pas faire.
     */
    public function test_a_deck_whose_plan_is_readable_no_longer_falls_back(): void
    {
        file_put_contents($this->playbookDir.'/a_deck.playbook.json', json_encode([
            'formatVersion' => 1,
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

        $resolved = $this->resolver($this->playbookDir.'/index.json')
            ->resolve(RiftboundSeatPolicyResolver::DEFAULT, $this->deckWithChain(), 0, onThePlay: true);

        self::assertSame(
            KeepsForPlanPolicy::PREFIX.':chain_distance:event:move:d0',
            $resolved->mulligan->name(),
            'un plan lisible doit être suivi, et son nom doit le prouver dans la partie',
        );
        self::assertNotSame(UnplayableFirstTurnPolicy::NAME, $resolved->mulligan->name());
    }

    /**
     * **Le critère d'acceptation de la task-15 : la partie peut nommer la VERSION du plan.**
     *
     * `decidedBy` cite le critère, jamais le fichier ni sa version — or un plan dérivé bouge quand
     * l'étude bouge (le bornage du ⚖️ n°1 a déplacé quatre plans sous des listes inchangées), donc
     * comparer un critère consigné au playbook courant cesse d'être juste à la première
     * re-dérivation.
     */
    public function test_a_followed_plan_carries_its_slug_and_its_version(): void
    {
        $this->writeReadablePlan(['contentFingerprint' => 'sha256:abc123']);

        $resolved = $this->resolver($this->playbookDir.'/index.json')
            ->resolve(RiftboundSeatPolicyResolver::DEFAULT, $this->deckWithChain(), 0, onThePlay: true);

        self::assertSame('a_deck', $resolved->planSlug);
        self::assertSame('sha256:abc123', $resolved->planVersion);
        self::assertSame(
            ['plan' => ['slug' => 'a_deck', 'version' => 'sha256:abc123']],
            $resolved->planDetail(),
            'le détail du journal porte le fichier et sa version, et pas le critère que decidedBy porte déjà',
        );
    }

    /**
     * **Lecture arrière** : un playbook écrit avant que l'empreinte n'existe reste jouable, et sa
     * version est `null` — « inconnue », jamais « sans version ».
     */
    public function test_a_playbook_without_a_fingerprint_still_plays_with_an_unknown_version(): void
    {
        $this->writeReadablePlan([]);

        $resolved = $this->resolver($this->playbookDir.'/index.json')
            ->resolve(RiftboundSeatPolicyResolver::DEFAULT, $this->deckWithChain(), 0, onThePlay: true);

        self::assertSame('a_deck', $resolved->planSlug);
        self::assertNull($resolved->planVersion);
        self::assertSame(['plan' => ['slug' => 'a_deck', 'version' => null]], $resolved->planDetail());
    }

    /**
     * **L'absence EST l'information** : un repli n'écrit aucun champ de plan, plutôt qu'un plan
     * anonyme qui se lirait comme un plan sans nom.
     */
    public function test_a_fallback_names_no_plan_at_all(): void
    {
        $resolved = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::DEFAULT,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );

        self::assertNull($resolved->planSlug);
        self::assertNull($resolved->planVersion);
        self::assertSame([], $resolved->planDetail());
    }

    /**
     * **`deck_plan:{politique}` change UNE chose et une seule** — la 411.1 (task-69, ⚖️ n°2).
     *
     * C'est ce qui rend l'écart mesuré imputable à l'ordre : le mulligan, le repli et les neuf
     * autres genres sont ceux de `deck_plan` nu ({@see RiftboundSeatPolicyResolver}
     * `#pourquoi-un-prefixe`).
     */
    public function test_the_deck_plan_prefix_names_the_main_phase_policy_and_nothing_else(): void
    {
        $bare = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::DEFAULT,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );
        $prefixed = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::PLAN.OrderedMainPhasePolicy::ACTIVATE_BEFORE_MOVE,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );

        self::assertSame('first_play_activate_move', $prefixed->mainPhase->name());
        self::assertSame($bare->mulligan->name(), $prefixed->mulligan->name(), 'le mulligan ne bouge pas');
        self::assertSame($bare->payment->name(), $prefixed->payment->name());
        self::assertSame($bare->target->name(), $prefixed->target->name());
        self::assertSame($bare->orderTriggers->name(), $prefixed->orderTriggers->name());
    }

    /** L'autre ordre, sous le même profil — deux noms, deux politiques, un seul profil. */
    public function test_the_other_order_is_reachable_under_the_same_profile(): void
    {
        $resolved = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::PLAN.OrderedMainPhasePolicy::MOVE_BEFORE_ACTIVATE,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );

        self::assertSame('first_play_move_activate', $resolved->mainPhase->name());
    }

    /**
     * **Le défaut écrit en toutes lettres rend EXACTEMENT le défaut** — sans quoi les trois relevés
     * de la mesure ne seraient pas comparables entre eux.
     *
     * **Depuis le ⚖️ n°3 (task-69) le défaut est `first_play_activate_move`**, donc c'est LUI que
     * la forme préfixée doit retrouver. Un `deck_plan` nu et un `deck_plan:{ce nom}` sont le même
     * profil ; le jour où le défaut rebouge, c'est ici que ça se voit.
     */
    public function test_the_default_spelled_out_resolves_to_the_default(): void
    {
        $spelled = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::PLAN.OrderedMainPhasePolicy::ACTIVATE_BEFORE_MOVE,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );
        $bare = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::DEFAULT,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );

        self::assertSame($bare->mainPhase->name(), $spelled->mainPhase->name());
        self::assertSame(OrderedMainPhasePolicy::ACTIVATE_BEFORE_MOVE, $spelled->mainPhase->name());
    }

    /**
     * **L'ancien défaut reste ATTEIGNABLE sous son nom**, et c'est ce qui rend la mesure du ⚖️ n°3
     * rejouable : `deck_plan:first_play_then_first_move` est l'aveu qui n'active jamais, gardé
     * comme `keep` l'est pour le mulligan — une référence, jamais un chemin mort.
     */
    public function test_the_previous_default_stays_reachable_by_name(): void
    {
        $resolved = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::PLAN.FirstPlayThenFirstMovePolicy::NAME,
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );

        self::assertSame(FirstPlayThenFirstMovePolicy::NAME, $resolved->mainPhase->name());
    }

    /**
     * **Un suffixe inconnu est un refus bruyant, jamais un repli sur le défaut** : une partie ne
     * doit pas pouvoir prétendre avoir joué un ordre qu'elle n'a pas joué.
     */
    public function test_an_unknown_suffix_is_refused_rather_than_falling_back(): void
    {
        $this->expectException(MulliganPolicyViolationException::class);

        $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::PLAN.'first_play_then_first_activate',
            $this->deck('Zed Champion Deck'),
            0,
            onThePlay: true,
        );
    }

    /** @param array<string, mixed> $derivedFrom */
    private function writeReadablePlan(array $derivedFrom): void
    {
        $payload = [
            'formatVersion' => 1,
            'archetype' => DeckPlan::UNDERIVED,
            'entries' => [[
                'name' => 'event:move',
                'criterion' => 'chain_distance:event:move:d0',
                'chains' => ['event:move'],
            ]],
        ];

        if ($derivedFrom !== []) {
            $payload['derivedFrom'] = $derivedFrom;
        }

        file_put_contents($this->playbookDir.'/a_deck.playbook.json', json_encode($payload, \JSON_THROW_ON_ERROR));

        file_put_contents($this->playbookDir.'/index.json', json_encode([
            'provides' => ['event:move' => ['p1']],
            'requires' => ['event:move' => ['c1']],
        ], \JSON_THROW_ON_ERROR));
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
                new ChainCeiling(new EffectEventMap(self::KNOWLEDGE.'/EffectEventMap.json'), new NodeEffect()),
                new ChainYield(),
                new RiftboundCardAstReader($this->playbookDir),
                new ChainLink(new ChainCeiling(new EffectEventMap(self::KNOWLEDGE.'/EffectEventMap.json'), new NodeEffect()), new CardTypes(self::KNOWLEDGE.'/../Cards/cards.normalized.json')),
                new ReplayChain(new ReplayRoute(new NodeEffect()), new CardTypes(self::KNOWLEDGE.'/../Cards/cards.normalized.json'), new CardCosts(self::KNOWLEDGE.'/../Cards/cards.normalized.json'), new ChainYield()),
            )),
            new MulliganPolicyCatalog(),
            new RiftboundDeckListParser(),
            // Aucun profil qui note : ces cas éprouvent le repli d'un `behaviour`, pas la notation
            // (`SeatWeightsCatalog` `#le-precedent`). Un catalogue vide est aussi la réponse exacte
            // d'une base dont `riftbound:ai:profiles:import` n'a pas tourné.
            new DeclaredSeatWeights(),
            // task-69 — le vrai catalogue et jamais un double : sa liste EST celle que
            // `seatBehaviours()` déclare, donc un test qui la simulerait vérifierait une seconde
            // liste (`MainPhasePolicyCatalog` `#jamais-deux-listes`).
            new MainPhasePolicyCatalog(),
            // task-74 — le vrai catalogue, pour la raison de la ligne au-dessus : le préfixe
            // `deck_plan:` désigne désormais trois genres, et un double ferait vérifier une seconde
            // liste ({@see ReactionPolicyCatalog} `#jamais-deux-listes`).
            new ReactionPolicyCatalog(),
            // task-115 — le troisième, même raison.
            new ShowdownPolicyCatalog(),
        );
    }
}
