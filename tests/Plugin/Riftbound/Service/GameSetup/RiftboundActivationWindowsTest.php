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
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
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
 * que des ressources** (430.1), et la 337.2/430.2 la font résoudre **immédiatement** à sa
 * finalisation, comme un Unit ou un Gear — sans ouvrir la fenêtre que ce fichier éprouve.
 * `ChainProcess::finalize()` `#ability-resolvesimmediately` porte le mécanisme, et
 * `RiftboundActivateAction::immediateEffectOf()` est le seul endroit qui lit le corpus pour le
 * décider (`CompiledEffect::onlyAddsResources()`).
 *
 * **Ce que ça NE changeait PAS à ce fichier** : ces dix-sept n'atteignent ni l'une ni l'autre
 * fenêtre — une capacité qui Add des ressources n'a jamais eu besoin d'aucune des deux pour
 * résoudre, exactement comme la 430.2 le dit d'une carte.
 *
 * <a id="loffre-a-enfin-un-occupant"></a>
 * **⚠️ ET « SANS OCCUPANT RÉEL » A CESSÉ D'ÊTRE VRAI LE 2026-08-31 (task-54).** Ce paragraphe
 * écrivait que « *l'offre qu'il éprouve reste sans occupant réel* » et que tout y était « *vérifié
 * sur des activations synthétiques* ». Les deux `Eye of Twilight` (ven-147-166, ven-193-166)
 * compilent depuis que `[Tank]` (815) est appliqué, et elles portent `[Action]` seul sur un effet
 * qui n'est **pas** un Add : leur item Pending attend donc la fenêtre ordinaire (407.4), et la
 * 347.1 a enfin de quoi offrir. Ce sont des **Legends** (107.4.d) — le montage les pose, donc un
 * Showdown réel les rencontre.
 *
 * **Ce qui n'a PAS bougé pour autant, et c'est ce qui garde ce fichier tel quel** : les deux
 * émetteurs, leur règle citée et le fait que la liste d'une fenêtre grandisse restent éprouvés sur
 * des activations **synthétiques**, parce que ce sont des propriétés de l'offre et non de ces deux
 * cartes-là. Le chemin d'exécution est celui de la Main Phase et n'a pas changé d'une ligne
 * (`RiftboundApplySessionAction` `#une-seule-porte`). Le compte à jour se lit dans
 * `#tranche-3-sans-carte`, qui partitionne désormais les dix-neuf exécutables.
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
     * **⚠️ DEUX CARTES DU CORPUS ATTEIGNENT ENFIN CES FENÊTRES — et c'est le jour que ce test
     * annonçait (task-54, 2026-08-31).**
     *
     * La task-51 écrivait de ce test qu'il « *reste DATÉ : il rougira le jour où une capacité de
     * la 338.1.a/347.1 ELLE-MÊME (hors du chemin `add_resource`) deviendra exécutable* ». Ce jour
     * est arrivé, et il n'est pas venu d'un chantier d'activation : `[Tank]` (815) devient un
     * `GrantableKeyword` appliqué, donc `Eye of Twilight` (ven-147-166 et son second tirage
     * ven-193-166) compile — « *[Action] : Exhaust me — Give a friendly unit [Tank] this turn* ».
     *
     * **Un garde se REPREND pour la réalité d'après, jamais ne s'affaiblit** : la liste des
     * dix-sept n'est pas allongée de deux lignes, elle est SCINDÉE en deux populations que la
     * production distingue elle-même. Les ajouter à la première aurait affirmé de deux `[Action]`
     * ce que la 430.2 ne dit que d'un `[Add]`, c'est-à-dire exactement la carte « *qui atteint
     * réellement l'une des deux fenêtres* » que le commentaire de la task-51 interdisait d'y
     * mettre.
     *
     * **LE CRITÈRE EST CELUI DE LA PRODUCTION, jamais une classification écrite ici** :
     * `CompiledEffect::onlyAddsResources()` `#only-adds-resources` est le prédicat que
     * `RiftboundActivateAction::immediateEffectOf()` consulte pour décider d'une résolution
     * immédiate (337.2 / 430.2). Le lire d'ici garantit que ce test et le moteur ne peuvent pas
     * diverger — une seconde lecture du corpus aurait été une seconde vérité à tenir d'accord.
     *
     * **56 cartes** portent toujours une capacité activée à permission — le compte de la task-29
     * ne bouge pas, ce test mesure une **fenêtre** et pas un effet. **Dix-neuf** sont désormais
     * exécutables, et la partition est nette :
     *
     * - **17 n'ADDent QUE des ressources** (430.1), donc la 337.2/430.2 les fait résoudre
     *   **immédiatement** à leur finalisation, comme un Unit ou un Gear — elles n'ouvrent ni la
     *   338.1.a ni la 347.1, et c'est la liste que la task-51 avait mesurée, inchangée ;
     *   toutes portent `[Reaction]` ;
     * - **2 les ATTEIGNENT pour de bon** — les deux `Eye of Twilight`, `[Action]` seul (806.1.c.2),
     *   dont l'effet est un `modifier: grant_keyword` : rien n'y est un Add, donc leur item
     *   Pending attend la fenêtre ordinaire (407.4). Ce sont des **Legends** (107.4.d), donc le
     *   montage les pose et un Showdown réel peut les offrir.
     *
     * Les **trente-sept** cartes restantes n'atteignent toujours ni l'une ni l'autre fenêtre :
     * `activated:use_restriction` (377.2.b) et les motifs de un à trois, inchangés.
     *
     * **Ce test reste DATÉ dans les DEUX sens depuis cette reprise** : une carte de plus dans la
     * première liste doit n'ADDer que des ressources, et une carte de plus dans la seconde est une
     * fenêtre de plus réellement ouverte — donc une raison de relire ce que ce fichier éprouve sur
     * des activations synthétiques.
     */
    public function test_exactly_two_corpus_cards_reach_these_windows_today(): void
    {
        if (!is_dir(self::CORPUS)) {
            self::markTestSkipped('Les artefacts CardAst ne sont pas générés.');
        }

        $compiler = new RiftboundEffectCompiler(new RiftboundCardAstReader(self::CORPUS), new AmbushPermission(), new LayersResolver(new DeclaredCharacteristics()), new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'), new DeclaredCharacteristics());
        $carriers = [];
        $resolveImmediately = [];
        $reachTheWindows = [];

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
            }

            if (!isset($carriers[$cardId]) || !$compiler->compile($cardId)->isExecutable) {
                continue;
            }

            foreach ($compiler->activations($cardId, 'p0:'.$cardId.':0') as $activation) {
                if ($activation->permission() === null) {
                    continue;
                }

                // 337.2 / 430.2 — le MÊME prédicat que `RiftboundActivateAction::immediateEffectOf()`.
                if ($activation->effect?->onlyAddsResources() === true) {
                    $resolveImmediately[$cardId] = true;

                    continue;
                }

                $reachTheWindows[$cardId] = true;
            }
        }

        // **66 le 2026-10-08 : deux des 29 cartes Radiance révélées après la 188 portent une activée à permission.**
        // **67 le 2026-10-14 : `rad-177-167` (Ekko, « [Action][>] Discard 1, … : Banish me, then play me to your base »),
        // parmi les 27 cartes qui complètent la galerie de Radiance.**
        self::assertCount(67, $carriers, 'les cartes du corpus dont une capacité activée porte une permission');

        // task-51 tranche 1 — 430.2 : celles-ci n'ADDent que des ressources et résolvent
        // IMMÉDIATEMENT à leur finalisation (337.2), donc elles n'ouvrent ni la 338.1.a ni la
        // 347.1 même en étant exécutables.
        //
        // **SEPT de plus depuis la task-104** (`ogs-014-024`, `unl-197-219`, `unl-234-219`,
        // `unl-234-star-219`, `ven-141-166`, `ven-190-166`, `ven-sp6-006`) : leur `[Add]` est
        // FLÉCHÉ (377.2.b) et la borne d'usage ne change rien à la 430.2 — ce qu'elles ajoutent
        // reste une ressource, donc elles résolvent au même moment que les dix-sept autres.
        //
        // **TROIS de MOINS depuis la task-111** — les trois `Hand of Noxus` (`ogn-253-298`,
        // `ogn-302-298`, `ogn-302-star-298`) impriment « *:exhaust:: [Reaction], **[Legion]** —
        // [Add] [1]* ». La 812.1 fait de `[Legion]` un Dependent **Keyword** et non une permission,
        // donc la grammaire le rangeait dans `permissiveKeywordIds` où les deux lecteurs
        // n'entendaient que `[Reaction]` : la capacité était offerte **sans** la 812.1.c, c'est-à-dire
        // PLUS que la carte. Elles sont désormais refusées par leur nom
        // (`activated:dependent_keyword:legion`, {@see RiftboundEffectCompiler}
        // `#un-legion-nest-pas-permissif`) et le moteur offre MOINS que la carte.
        //
        // **SEPT de plus depuis la task-112** — les trois `Daughter of the Void` (`ogn-247-298`,
        // `ogn-299-298`, `ogn-299-star-298`), les deux `Fire Below the Mountain` (`sfd-189-221`,
        // `sfd-244-221`) et les deux tokens `Gold` (`sfd-t03`, `unl-t05`) impriment « *[Add] [A]* »,
        // un Power **UNIVERSEL** (163.2.b) que le pool porte depuis le schéma 1.47. Elles arrivent
        // ICI et non dans la seconde liste pour la raison des vingt-quatre autres : ce qu'elles
        // ajoutent est une ressource, donc la 430.2 les fait résoudre à leur finalisation sans
        // ouvrir ni la 338.1.a ni la 347.1 — et cinq d'entre elles flèchent ce Power (377.2.b), ce
        // qui ne change rien au MOMENT de la résolution.
        //
        // **TROIS de plus depuis la task-144** — les trois `Hand of Noxus` (`ogn-253-298`,
        // `ogn-302-298`, `ogn-302-star-298`) : leur `[Legion]` est LU comme la condition d'usage de
        // la 377.2.b ({@see \App\Plugin\Riftbound\Game\Play\ActivationRestriction::Legion}),
        // donc la capacité compile, et ce qu'elle ajoute est une Energy — la 430.2 la fait résoudre
        // hors des deux fenêtres comme les vingt-quatre autres.
        //
        // Une carte de plus ICI doit n'ADDer que des ressources,
        // jamais une carte qui atteint réellement l'une des deux fenêtres — celle-là appartient à
        // la seconde liste.
        self::assertSame(
            [
                'ogn-040-298',
                'ogn-081-298',
                'ogn-098-298',
                // 429.1.a (task-149) — `Malzahar, Fanatic` : « *Kill a friendly unit or gear,
                // [Exhaust]: [Add] [A][A]* », un coût qui DÉSIGNE puis un `[Add]` (430.2).
                'ogn-113-298',
                'ogn-120-298',
                'ogn-163-298',
                'ogn-204-298',
                'ogn-245-298',
                'ogn-247-298',
                'ogn-253-298',
                'ogn-299-298',
                'ogn-299-star-298',
                'ogn-302-298',
                'ogn-302-star-298',
                'ogs-014-024',
                // 428 / 430.2 (task-213) — `Iron Revenant` ×2 : « *Banish a unit or gear from your trash, [Exhaust]: [Add]
                // [A]* », un coût qui DÉSIGNE au Trash puis un `[Add]`.
                'rad-143-167',
                'rad-170-167',
                'sfd-189-221',
                'sfd-222-221',
                'sfd-226-221',
                'sfd-229-221',
                'sfd-231-221',
                'sfd-234-221',
                'sfd-238-221',
                'sfd-244-221',
                'sfd-t03',
                // 824.1.b.1 (task-180) — `Honeyfruit` : « *[Reaction][>] [E]: [Add] [A]* », sa capacité de
                // BASE ; celle de son `[Level 6]` est un static servi par le geste `add:` et n'est pas
                // une activée de la liste.
                'unl-049-219',
                'unl-093-219',
                'unl-197-219',
                'unl-234-219',
                'unl-234-star-219',
                'unl-t05',
                // 430.2 / 828.1.c (task-196) — `Platewyrm Egg` : « *[Add] [1]. If this is [Empowered], [Add] [2]
                // instead* », une ressource — résolue hors des deux fenêtres comme les autres.
                'ven-075-166',
                'ven-141-166',
                'ven-190-166',
                'ven-190-star-166', // task-188 — l'impression étoilée de Butcher of the Sands, entrée avec le Set
                'ven-sp6-006',
            ],
            array_keys($resolveImmediately),
            'rule 430.2 : exécutables, mais elles résolvent hors des deux fenêtres — aucune ne les ouvre',
        );

        // task-54 (2026-08-31) — les DEUX PREMIÈRES du corpus à atteindre ces fenêtres, et c'est
        // `[Tank]` qui les y amène : `Eye of Twilight` accorde le mot-clef à une unité amie, donc
        // son effet n'est pas un Add et son item Pending attend la 347.1 (806.1.c.2).
        //
        // **Une TROISIÈME depuis la task-61 T3** : `unl-161-219` porte une capacité à permission
        // dont l'effet est un `predict` (437.1), qui compile désormais. Le compte est daté, et il
        // monte pour la raison qu'il existe — un effet de plus exécutable est une capacité de plus
        // qui atteint réellement une fenêtre.
        //
        // **QUATRIÈME et CINQUIÈME depuis la task-101** : les deux faces d'`Ezreal, Dashing`
        // (sfd-082) compilent une fois leur « *deal damage equal to my Might* » lu (359.3.f.4),
        // et leur `move` à `[Action]` (806) atteint alors les deux fenêtres. C'est le même
        // mouvement que la troisième — la carte entière entre, pas seulement le pas qui a débloqué.
        //
        // **SEPTIÈME et HUITIÈME depuis la task-135** : les deux faces de `Heart of the Tempest`
        // (ven-155-166, ven-197-166) entrent parce que leur déclenchée écoute « *when you play a
        // card from anywhere other than your hand* » (420.1.a,
        // {@see \App\Plugin\Riftbound\Game\Trigger\TriggerOrigin} `#not-hand-nest-pas-une-union`).
        // La carte ENTIÈRE entre, donc sa capacité à permission avec elle — le même mouvement que
        // la troisième.
        //
        // **SIXIÈME depuis la task-116** : `Shadow` (unl-194-219) entre parce que `is_attacker`
        // devient un état lisible ({@see \App\Plugin\Riftbound\Game\Play\TargetState}
        // `#attaquant-est-une-designation`) — le même lecteur qui sert la condition d'un
        // « *… instead* » sert un filtre de cible, donc sa capacité à permission compile et
        // atteint les deux fenêtres.
        //
        // **NEUVIÈME depuis la task-158** : `Hextech Anomaly` (sfd-083-221) — « *[Reaction] — Pay
        // any amount of [A] to [Add] that much Energy* », l'autre exemple de la 204.3.a — entre avec
        // la porte au montant choisi de `Bullet Time` (`CostGatedInstruction` `#un-montant-choisi`) :
        // son effet est une porte et non un Add, donc son item attend la fenêtre comme les autres.
        self::assertSame(
            [
                // 377.2.b (task-165) — `Azir, Ascendant` ×2, `[Action]` et un échange : une fenêtre ouverte.
                'rad-021-167', // task-210 — Ekko, Revolutionary : « [Action][>] … Banish me, then play me to your base »
                'rad-021a-167', // task-210 — sa réimpression
                'rad-177-167', // corpus 2026-10-14 — Ekko (la galerie complète de Radiance) : la même « [Action][>] … Banish me, then play me to your base » que rad-021
                'rad-180-167', // task-188 — Ezreal, Dashing (Radiance), réimpression qui atteint les fenêtres
                'sfd-050-221',
                'sfd-050a-221',
                'sfd-082-221',
                'sfd-082a-221',
                'sfd-083-221',
                // 377.2.b / 420.4.b (task-170) — `Prodigal Explorer` ×2, `[Reaction]` et une condition
                // sur le registre du tour (`ActivationRestriction` `#un-fait-du-tour`).
                'sfd-199-221',
                'sfd-248-221',
                // 377.1 / 357.2 (task-191) — `Forgotten Signpost` : « *[Action][>] Exhaust a unit you control, [E]* ».
                'unl-045-219',
                'unl-161-219',
                'unl-194-219',
                // 421.1 (task-198) — `Zed, Without a Sound` ×2, une activée `[Action]` qui échange deux Locations.
                'ven-112-166',
                'ven-112a-166',
                // 806 (task-200) — `Rogue Assassin` ×3 et `Master of Shadows` ×3, deux activées `[Action]`.
                'ven-139-166',
                'ven-143-166',
                'ven-147-166',
                'ven-155-166',
                'ven-189-166',
                'ven-189-star-166',
                'ven-191-166',
                'ven-191-star-166',
                'ven-193-166',
                'ven-193-star-166', // task-188 — impression étoilée entrée avec le Set
                'ven-197-166',
                'ven-197-star-166', // task-188 — impression étoilée entrée avec le Set
            ],
            array_keys($reachTheWindows),
            'rules 338.1.a / 347.1 : les capacités à permission dont l’effet n’est PAS un Add',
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
