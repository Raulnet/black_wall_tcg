<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\ActivationPermission;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use PHPUnit\Framework\TestCase;

/**
 * **338.1.a / 347.1 — une capacité activée est offerte dans les DEUX fenêtres** (task-29, tranche 3).
 *
 * Les deux règles écrivent la même phrase, et c'est le fondement de cette tranche :
 *
 * ```
 * 338.1.a.   Play a Card or Activated Ability that is legally timed.
 * 347.1.     Play a Card or Activated Ability that is legally timed.
 * 806.1.c.2. On Activated Abilities: "This can be activated during showdowns on any player's turn."
 * 813.1.c.2. On Activated Abilities: "This can be activated during Closed States on any player's turn."
 * ```
 *
 * Les deux dernières sont les **clauses écrites pour les capacités**, distinctes de celles des
 * cartes (806.1.c.1, 813.1.c.1) : rien n'a été extrapolé d'une règle rédigée pour un carton.
 *
 * <a id="pourquoi-pas-une-partie"></a>
 * ## Pourquoi ce fichier ne monte AUCUNE partie, et c'est mesuré
 *
 * **Ce jour est arrivé — task-51, tranche 1 (2026-08-31).** Dix-sept des 56 cartes que
 * `#tranche-3-sans-carte` recensait sont devenues exécutables : leur capacité activée n'**ajoute
 * que des ressources** (429.1), et la 337.2/429.2 la font résoudre **immédiatement** à sa
 * finalisation, comme un Unit ou un Gear — sans ouvrir la fenêtre que ce fichier éprouve.
 * `ChainProcess::finalize()` `#ability-resolvesimmediately` porte le mécanisme, et
 * `RiftboundActivateAction::immediateEffectOf()` est le seul endroit qui lit le corpus pour le
 * décider (`CompiledEffect::onlyAddsResources()`).
 *
 * **Ce que ça NE change PAS à ce fichier** : les 39 cartes restantes n'atteignent toujours ni
 * l'une ni l'autre fenêtre, donc l'offre qu'il éprouve reste sans occupant réel — les deux
 * émetteurs, leur règle citée, et le fait que la liste d'une fenêtre grandisse, ce que le Smart
 * Pass lit, restent vérifiés sur des activations synthétiques. Le chemin d'exécution, lui, est
 * celui de la Main Phase et il n'a pas changé d'une ligne (`RiftboundApplySessionAction`
 * `#une-seule-porte`) — une capacité qui Add des ressources n'a d'ailleurs jamais eu besoin
 * d'aucune des deux fenêtres pour résoudre, exactement comme la 429.2 le dit d'une carte.
 */
final class RiftboundActivationWindowsTest extends TestCase
{
    private const CORPUS = __DIR__.'/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /**
     * **338.1.a — la fenêtre de Reactions offre la capacité, avec SA règle et pas la 377.**
     *
     * Le parallèle est celui de `play:`, qui cite `338.1.a` et jamais `353` dans cette fenêtre : la
     * puce `.rb-ruleref` de l'écran dit ce qui autorise le clic **ici**, et « 377 » y laisserait
     * croire que la 381 suffit — c'est-à-dire exactement le contraire de ce qui se passe.
     */
    public function test_the_reaction_window_offers_an_activation_under_its_own_rule(): void
    {
        $actions = (new RiftboundTurnActions())->forReactionWindow([], [$this->activation(reaction: true)]);

        self::assertCount(2, $actions, 'rule 338.1 : la passe, et la capacité');
        self::assertSame('chain:pass_priority', $actions[0]['id'], 'rule 338.1.b');

        self::assertSame('activate:p0:card:0:1', $actions[1]['id'], 'rule 377.1 : la source ET le rang');
        self::assertSame('338.1.a', $actions[1]['rule']);
        self::assertSame(AwaitingKind::Reaction->value, $actions[1]['type']);
        self::assertSame(1, $actions[1]['abilityIndex'] ?? null, 'rule 377.1 : laquelle de ses capacités');
    }

    /**
     * **347.1 — le Showdown offre la même chose sous la sienne**, et la 347.1.a l'écrit encore :
     * « *The card **or activated ability** will start a Chain as normal* ».
     */
    public function test_the_showdown_offers_an_activation_under_its_own_rule(): void
    {
        $actions = (new RiftboundTurnActions())->forShowdown([], [$this->activation(action: true)]);

        self::assertCount(2, $actions, 'rule 347 : la passe du Focus, et la capacité');
        self::assertSame('showdown:pass_focus', $actions[0]['id'], 'rule 347.2');

        self::assertSame('activate:p0:card:0:1', $actions[1]['id']);
        self::assertSame('347.1', $actions[1]['rule']);
        self::assertSame(AwaitingKind::Showdown->value, $actions[1]['type']);
    }

    /**
     * **Le Smart Pass lit la liste ENTIÈRE, et c'est ce qui le rend juste sans une ligne de plus.**
     *
     * `RiftboundSeatOffer::smartPasses()` comparait deux listes de **cartes** à `[]` ; il compte
     * désormais les actions de la fenêtre et passe quand il n'en reste qu'une, la passe
     * (`#la-liste-entiere`). Ce test est le contrat qui rend cette lecture vraie : une fenêtre sans
     * réponse rend **une** action, une fenêtre avec une capacité en rend **deux** — donc le Smart
     * Pass voit une réponse qu'aucune carte n'aurait portée.
     */
    public function test_a_window_with_nothing_to_answer_offers_only_its_pass(): void
    {
        $actions = new RiftboundTurnActions();

        self::assertCount(1, $actions->forReactionWindow(), 'rule 338.1.b seule');
        self::assertCount(1, $actions->forShowdown(), 'rule 347.2 seule');

        self::assertCount(2, $actions->forReactionWindow([], [$this->activation(reaction: true)]));
        self::assertCount(2, $actions->forShowdown([], [$this->activation(action: true)]));
    }

    /**
     * **L'appartenance est vérifiée dans les deux fenêtres**, et le refus garde son code fermé.
     *
     * C'est la moitié « une liste peut être contournée » de `RiftboundDiscretionaryAction`
     * `#deux-controles` : l'identifiant d'une capacité que la fenêtre n'offre pas est refusé ici,
     * et `PlayCard::activate()` le redirait avec la règle du moment pour qui contournerait celle-ci.
     */
    public function test_an_activation_the_window_does_not_offer_is_refused(): void
    {
        $actions = new RiftboundTurnActions();
        $offered = [$this->activation(reaction: true)];

        $actions->assertLegalInReactionWindow('activate:p0:card:0:1', [], $offered);

        try {
            $actions->assertLegalInReactionWindow('activate:p0:other:0:1', [], $offered);
            self::fail('Rule 338.1: an activation that was not offered must be refused.');
        } catch (SessionActionRefusedException $refusal) {
            self::assertSame(RefusalCode::ActionNotOffered->value, $refusal->refusalCode);
            self::assertSame('338.1', $refusal->rule);
        }
    }

    /**
     * **813.1.b — une `[Reaction]` porte tout ce qu'une `[Action]` permet**, et l'inverse est faux.
     *
     * C'est ce qui distingue les deux fenêtres : une Reaction entre dans les deux, une Action seule
     * n'entre pas dans un Closed State (338.1.a.2). `permission()` rend la plus large des deux,
     * parce que l'invoquer sous le nom d'Action ferait refuser sur une Chain ce que la 813.1.c.2
     * autorise.
     */
    public function test_reaction_carries_action_and_action_does_not_carry_reaction(): void
    {
        $reaction = $this->activation(reaction: true);
        $action = $this->activation(action: true);
        $bare = $this->activation();

        self::assertTrue($reaction->carries(ActivationPermission::Reaction));
        self::assertTrue($reaction->carries(ActivationPermission::Action), 'rule 813.1.b');
        self::assertSame(ActivationPermission::Reaction, $reaction->permission());

        self::assertFalse($action->carries(ActivationPermission::Reaction), 'rule 338.1.a.2');
        self::assertTrue($action->carries(ActivationPermission::Action));
        self::assertSame(ActivationPermission::Action, $action->permission());

        self::assertNull($bare->permission(), 'rule 381 : le seul chemin qui lui reste');
    }

    /**
     * <a id="tranche-3-sans-carte"></a>
     * **⚠️ DIX-SEPT CARTES DU CORPUS ATTEIGNENT DÉSORMAIS CES FENÊTRES SANS LES OUVRIR, et c'est
     * mesuré plutôt que supposé (task-51, tranche 1, 2026-08-31).**
     *
     * **56 cartes** portent toujours une capacité activée à permission — le compte de la task-29
     * ne bouge pas, `#tranche-3-sans-carte` mesurait une **fenêtre**, pas un effet. Ce qui a changé
     * est le motif de refus de la plus grosse famille : `unsupported_effect: add_resource`
     * comptait 23 cartes et en compte **zéro** — chacune n'ADD que des ressources (429.1), donc la
     * 337.2/429.2 la font résoudre **immédiatement** à sa finalisation, comme un Unit ou un Gear,
     * sans jamais atteindre ni la 338.1.a ni la 347.1. Dix-sept d'entre elles sont exécutables ;
     * les six autres restent refusées par un second obstacle (`use_restriction`, un mot-clef, un
     * autre nœud) — un refus se pose sur la première chose qui bloque, jamais sur la plus profonde.
     *
     * Les **trente-neuf** cartes restantes n'atteignent toujours ni l'une ni l'autre fenêtre :
     * `activated:use_restriction` (12, la 377.2.b) et neuf motifs de un à trois, inchangés.
     *
     * **Aucune des dix-sept exécutables ne prouve que CE fichier soit atteignable** — c'est le
     * point qui distingue ce test-ci de la mesure de coverage : une capacité qui n'ADD que des
     * ressources ne pose **jamais** de Pending Item en attente d'une fenêtre (429.2), donc les 17
     * cartes ci-dessous n'ouvrent ni `338.1.a` ni `347.1` plus qu'avant. Ce test reste **daté** : il
     * rougira le jour où une capacité de la 338.1.a/347.1 ELLE-MÊME (hors du chemin `add_resource`)
     * deviendra exécutable.
     */
    public function test_no_corpus_card_reaches_these_windows_today(): void
    {
        if (!is_dir(self::CORPUS)) {
            self::markTestSkipped('Les artefacts CardAst ne sont pas générés.');
        }

        $compiler = new RiftboundEffectCompiler(new RiftboundCardAstReader(self::CORPUS), new AmbushPermission(), new LayersResolver(new DeclaredCharacteristics()));
        $carriers = [];
        $executable = [];

        foreach (glob(self::CORPUS.'/*.json') ?: [] as $file) {
            /** @var array<string, mixed> $artifact */
            $artifact = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
            $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];
            $cardId = basename($file, '.json');

            foreach ($abilities as $ability) {
                if (!is_array($ability) || ($ability['kind'] ?? null) !== 'activated') {
                    continue;
                }

                if (($ability['permissiveKeywordIds'] ?? []) === []) {
                    continue;
                }

                $carriers[$cardId] = true;

                if ($compiler->compile($cardId)->isExecutable) {
                    $executable[$cardId] = true;
                }
            }
        }

        self::assertCount(56, $carriers, 'les cartes du corpus dont une capacité activée porte une permission');

        // task-51 tranche 1 — 429.2 : ces dix-sept n'ADDent que des ressources et résolvent
        // IMMÉDIATEMENT à leur finalisation (337.2), donc elles n'ouvrent ni la 338.1.a ni la
        // 347.1 même en devenant exécutables. Une carte de plus ici doit être une carte de plus
        // dans cette liste, jamais une carte qui atteint réellement l'une des deux fenêtres.
        self::assertSame(
            [
                'ogn-040-298',
                'ogn-081-298',
                'ogn-098-298',
                'ogn-120-298',
                'ogn-163-298',
                'ogn-204-298',
                'ogn-245-298',
                'ogn-253-298',
                'ogn-302-298',
                'ogn-302-star-298',
                'sfd-222-221',
                'sfd-226-221',
                'sfd-229-221',
                'sfd-231-221',
                'sfd-234-221',
                'sfd-238-221',
                'unl-093-219',
            ],
            array_keys($executable),
            'rule 429.2 : exécutables, mais elles résolvent hors des deux fenêtres — aucune ne les ouvre',
        );
    }

    private function activation(bool $reaction = false, bool $action = false): RiftboundActivation
    {
        return new RiftboundActivation(
            'p0:card:0',
            'card',
            1,
            new ActivationCosts(new CardCost(1, 0)),
            isReaction: $reaction,
            // 813.1.b — une Reaction porte l'Action, comme `RiftboundEffectCompiler::activations()`
            // l'écrit depuis la tranche 1.
            isAction: $action || $reaction,
        );
    }
}
