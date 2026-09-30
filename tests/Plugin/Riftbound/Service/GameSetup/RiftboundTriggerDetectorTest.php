<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHandView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **Ce qui part, ce qui ne part pas, et dans quel ordre** (§50, 383.3).
 *
 * <a id="pourquoi-invente"></a>
 * Les artefacts sont écrits à la main dans un répertoire temporaire, comme dans
 * `RiftboundEffectCompilerTest` et pour la même raison : chaque forme de sujet doit avoir un cas,
 * y compris celles qu'aucune carte d'aujourd'hui ne produit. Le corpus réel est éprouvé ailleurs —
 * `GameSessionTriggerTest` joue `Cloud Drake`, `Grove of the God-Willow` et
 * `Lady of Luminosity - Starter` sur le chemin HTTP, avec leurs vrais artefacts.
 *
 * <a id="anti-defaut"></a>
 * **Le test qui compte est `test_a_self_trigger_does_not_fire_when_another_card_is_played`.** C'est
 * le défaut que toute la tranche 2 existe pour empêcher : avant que le CardAst porte le sujet d'un
 * déclenchement, « *when you play **me*** » et « *when you play a card* » étaient le même nœud, et
 * un moteur qui les croyait faisait piocher `Cloud Drake` à chaque carte jouée par son contrôleur.
 */
final class RiftboundTriggerDetectorTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rb-trigger-detector-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /**
     * **321 (task-175) — ce qui part pendant qu'une résolution est arrêtée ATTEND** dans
     * `pendingTriggers` (`#pas-pendant-une-resolution`) : posé sur la Chain, il deviendrait l'item que
     * la reprise croirait résoudre. Il est posé une fois la résolution finie, sans être perdu.
     */
    public function test_a_trigger_during_a_suspended_resolution_waits_for_it(): void
    {
        $this->artifact('broker', $this->trigger('card_played', $this->subject('any', 'any', null, [])));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:broker', 'broker'));
        $board->suspendResolution(new \App\Plugin\Riftbound\Game\Play\SuspendedResolution('p0:spell', 0, 1, 1, \App\Plugin\Riftbound\Game\Play\SuspensionStage::Location));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:other', playedFrom: ZoneId::Hand));

        self::assertSame([], $this->detector()->detect($board), 'rule 321 : rien sur la Chain pendant une résolution');
        self::assertCount(1, $board->pendingTriggers()->triggers, 'la capacité attend, sérialisée');
        self::assertTrue($board->chainIsEmpty());

        $board->clearSuspendedResolution();

        self::assertCount(1, $this->detector()->place($board, $board->pendingTriggers()), 'la résolution finie : posée');
        self::assertTrue($board->pendingTriggers()->isEmpty());
    }

    /**
     * **419.1.a / 811 — « *when you play a card from face down* »** part quand le fait le dit, et
     * jamais autrement ({@see \App\Plugin\Riftbound\Game\Trigger\TriggerOrigin}).
     *
     * Ce qui répond n'est ni le plateau ni le registre du tour mais l'ÉVÉNEMENT lui-même : l'item
     * qui portait l'origine a quitté la Chain dans le pas qui a crié, donc le fait la transporte
     * ({@see \App\Plugin\Riftbound\Game\Trigger\EmittedEvent} `#lorigine-ne-se-stocke-pas`).
     */
    public function test_a_facedown_origin_restriction_is_confronted_to_the_event(): void
    {
        $this->artifact('broker', $this->trigger(
            'card_played',
            $this->subject('any', 'any', null, [['kind' => 'origin', 'origin' => 'facedown']]),
        ));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:broker', 'broker'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:other', playedFrom: ZoneId::Hand));

        self::assertSame([], $this->detector()->detect($board), 'depuis la MAIN : ça ne part pas');

        $board->emit(new EmittedEvent(
            GameEvent::CardPlayed,
            0,
            'p0:other',
            playedFrom: ZoneId::FacedownZone,
        ));

        self::assertCount(1, $this->detector()->detect($board), 'rule 811.1.b');
    }

    /**
     * **811 — `facedown` et `hidden` sont DEUX IMPRESSIONS DU MÊME FAIT**, et la grammaire les garde
     * séparées exprès ({@see \App\Plugin\Riftbound\Game\Trigger\TriggerOrigin}
     * `#deux-mots-un-fait`). Le moteur, lui, répond à la RÈGLE : les deux admettent la même zone.
     */
    public function test_the_hidden_wording_reads_the_same_zone(): void
    {
        $this->artifact('monk', $this->trigger(
            'card_played',
            $this->subject('any', 'any', null, [['kind' => 'origin', 'origin' => 'hidden']]),
        ));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:monk', 'monk'));
        $board->emit(new EmittedEvent(
            GameEvent::CardPlayed,
            0,
            'p0:other',
            playedFrom: ZoneId::FacedownZone,
        ));

        self::assertCount(1, $this->detector()->detect($board), 'rule 811');
    }

    /**
     * **419.1.a — `not_hand` n'est PAS l'union des deux autres** : le Trash (829), la Champion Zone
     * (108.3.d) et le Bannissement (427) y répondent aussi.
     */
    public function test_the_not_hand_restriction_admits_every_origin_but_the_hand(): void
    {
        $this->artifact('tempest', $this->trigger(
            'card_played',
            $this->subject('any', 'any', null, [['kind' => 'origin', 'origin' => 'not_hand']]),
        ));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:tempest', 'tempest'));

        foreach ([ZoneId::Trash, ZoneId::ChampionZone, ZoneId::Banishment, ZoneId::FacedownZone] as $origin) {
            $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:other', playedFrom: $origin));

            self::assertCount(1, $this->detector()->detect($board), $origin->value);
        }

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:other', playedFrom: ZoneId::Hand));

        self::assertSame([], $this->detector()->detect($board), 'la main, et elle seule');
    }

    /** 383.4.a — « when you play me » part quand c'est bien **elle** qui a été jouée. */
    public function test_a_self_trigger_fires_when_its_own_source_is_the_event_object(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:drake', 'drake'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:drake'));

        $triggered = $this->detector()->detect($board);

        self::assertCount(1, $triggered);
        self::assertSame('p0:drake', $triggered[0]['instanceId']);
        self::assertSame(0, $triggered[0]['abilityIndex']);
        self::assertCount(1, $board->chain()->items(), 'rule 383.3 : un Pending de plein droit');
        self::assertSame(ChainItemKind::Ability, $board->chain()->items()[0]->kind);
        self::assertSame(0, $board->chain()->items()[0]->sourceAbilityIndex);
    }

    /**
     * **141.1.a.1 — « *to a battlefield* » part quand l'objet Y EST, et pas autrement** (task-71).
     *
     * `Noxian Drummer` (« *When I move to a battlefield…* ») est la forme la plus fréquente de la
     * famille : 16 cartes. Le lieu se lit APRÈS COUP sur le plateau parce que `move_completed`
     * (453) est crié une fois l'unité déplacée — il n'a fallu **aucun** champ de plus sur
     * l'événement, seulement `Boardgame::locationOf()`, que le ciblage interroge déjà.
     *
     * Les deux moitiés sont asserties, et la seconde est celle qui compte : une unité qui bouge
     * vers sa BASE émet le même événement, et rien d'autre que le lieu ne l'en distingue.
     */
    public function test_a_battlefield_trigger_fires_only_when_the_object_is_at_a_battlefield(): void
    {
        $this->artifact('drummer', $this->trigger('move_completed', $this->subject('self', 'battlefield', 'to')));

        $board = $this->board();
        $board->setBattlefields([
            new Battlefield($this->instance('bf:0', 'lieu', ZoneId::Battlefield)),
            new Battlefield($this->instance('bf:1', 'lieu', ZoneId::Battlefield)),
        ]);
        $board->battlefieldAt(0)->units->add($this->instance('p0:drummer', 'drummer', ZoneId::Battlefield));
        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:drummer'));

        self::assertCount(1, $this->detector()->detect($board));

        // La contre-épreuve : la MÊME carte, le MÊME événement, à la Base. La 141.1.a.1 en fait
        // l'autre Location d'une unité, et « a battlefield » n'en est pas une.
        $atBase = $this->board();
        $atBase->player(0)->base->add($this->instance('p0:drummer', 'drummer'));
        $atBase->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:drummer'));

        self::assertSame([], $this->detector()->detect($atBase));
    }

    /**
     * **420.1 — « *When a unit moves FROM here* »** (task-154, `Back-Alley Bar` / `Stealthy
     * Pursuer`) : la Location QUITTÉE, portée par le cri (`EventFact` `#dou-part-le-move`), comparée
     * à celle de la source — et jamais à l'objet du fait, qui n'est plus là.
     */
    public function test_a_departure_trigger_compares_the_location_left_to_the_sources(): void
    {
        $this->artifact('pursuer', $this->trigger('move_completed', $this->subject('any', 'here', 'from')));

        $left = function (string $from): Boardgame {
            $board = $this->board();
            $board->setBattlefields([
                new Battlefield($this->instance('bf:0', 'lieu', ZoneId::Battlefield)),
                new Battlefield($this->instance('bf:1', 'lieu', ZoneId::Battlefield)),
            ]);
            $board->battlefieldAt(0)->units->add($this->instance('p0:pursuer', 'pursuer', ZoneId::Battlefield));
            $board->player(0)->base->add($this->instance('p0:u', 'u'));
            $board->emit(new EmittedEvent(
                GameEvent::MoveCompleted,
                0,
                'p0:u',
                facts: EventFacts::none()->with(EventFact::MovedFrom, $from),
            ));

            return $board;
        };

        self::assertCount(1, $this->detector()->detect($left('battlefield:0')), 'parti de CHEZ MOI : ça part');
        self::assertSame([], $this->detector()->detect($left('battlefield:1')), 'parti d’ailleurs : non');

        $silent = $this->board();
        $silent->player(0)->base->add($this->instance('p0:pursuer', 'pursuer'));
        $silent->player(0)->base->add($this->instance('p0:u', 'u'));
        $silent->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:u'));
        self::assertSame([], $this->detector()->detect($silent), 'aucune origine portée : aucun référent');
    }

    /**
     * **740.1.a — « *other than mine* » exige que la source AIT un « mien »** (task-71).
     *
     * `Volibear, Imposing` (« *When an opponent moves to a battlefield OTHER THAN MINE, draw 1* »,
     * dont la parenthèse imprimée ajoute « *Bases are not battlefield.* »). Trois plateaux, trois
     * réponses, et la troisième est celle qu'un raccourci aurait ratée : une source qui n'est à
     * AUCUN Battlefield n'a pas de Battlefield à exclure, donc la restriction n'a aucun référent
     * et l'instruction est ignorée (359.3.f.2.a) — jamais « tous les autres ».
     */
    public function test_another_battlefield_is_read_relatively_to_the_source(): void
    {
        $this->artifact('voli', $this->trigger('move_completed', $this->subject('any', 'other_battlefield', 'to')));

        $elsewhere = $this->onTwoBattlefields('bf:0', 'bf:1');
        self::assertCount(1, $this->detector()->detect($elsewhere), 'un AUTRE battlefield : ça part');

        $sameOne = $this->onTwoBattlefields('bf:0', 'bf:0');
        self::assertSame([], $this->detector()->detect($sameOne), 'le SIEN : ça ne part pas');

        $sourceInBase = $this->board();
        $sourceInBase->setBattlefields([new Battlefield($this->instance('bf:0', 'lieu', ZoneId::Battlefield))]);
        $sourceInBase->player(0)->base->add($this->instance('p0:voli', 'voli'));
        $sourceInBase->battlefieldAt(0)->units->add($this->instance('p1:qui', 'qui', ZoneId::Battlefield));
        $sourceInBase->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p1:qui'));

        self::assertSame([], $this->detector()->detect($sourceInBase), 'aucun « mien » : aucun référent');
    }

    /**
     * **190.2.b / 740.1.a / 464.2.c.3 — « *When an enemy unit attacks a battlefield YOU CONTROL* »**
     * (`Nine-Tailed Fox`, task-160, CardAst 2.165 `controlled_battlefield`). Le contrôle du
     * Battlefield où l'unité gagne la désignation Attacker est comparé au contrôleur de la SOURCE :
     * contrôlé par lui, ça part ; par l'adversaire ou par personne, non.
     */
    public function test_a_controlled_battlefield_is_read_relatively_to_the_source(): void
    {
        $this->artifact('fox', $this->trigger('gains_attacker_designation', $this->subject('any', 'controlled_battlefield'), null, 'any_player'));

        foreach ([[0, 1], [1, 0], [null, 0]] as [$controller, $expected]) {
            $board = $this->board();
            $board->setBattlefields([new Battlefield($this->instance('bf:0', 'lieu', ZoneId::Battlefield))]);
            $board->battlefieldAt(0)->setController($controller);
            $board->player(0)->legendZone->add($this->instance('p0:fox', 'fox', ZoneId::LegendZone));
            $board->battlefieldAt(0)->units->add(new CardInstance('p1:atk', 'qui', 1, 1, ZoneId::Battlefield));
            $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 1, 'p1:atk'));

            self::assertCount($expected, $this->detector()->detect($board), sprintf(
                'rule 190.2.b : Battlefield contrôlé par %s',
                $controller === null ? 'personne' : 'le siège ' . $controller,
            ));
        }
    }

    /**
     * **304 — de qui est le tour** (task-71, schéma 2.156, genre `turn_owner`).
     *
     * `Ionian Nightblade` (« *When you play a card ON AN OPPONENT'S TURN…* »). La circonstance est
     * lue **relativement au contrôleur** (740.1.a) et pas à un siège écrit, ce qui est la raison
     * pour laquelle la grammaire dit `opponent` et non `1` : le détecteur résout le siège, la
     * source sous la main.
     */
    public function test_a_turn_owner_restriction_is_confronted_to_the_turn_player(): void
    {
        $this->artifact('nightblade', $this->trigger(
            'card_played',
            $this->subject('any', 'any', null, [['kind' => 'turn_owner', 'player' => 'opponent']]),
        ));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:nb', 'nightblade'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:autre'));

        self::assertSame([], $this->detector()->detect($board), 'le tour du contrôleur : ça ne part pas');

        $opponentsTurn = $this->board();
        $opponentsTurn->player(0)->base->add($this->instance('p0:nb', 'nightblade'));
        $opponentsTurn->advanceToNextTurn();
        $opponentsTurn->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:autre'));

        self::assertCount(1, $this->detector()->detect($opponentsTurn), 'le tour d’en face : ça part');
    }

    /**
     * **Le test anti-défaut** — voir `#anti-defaut`.
     */
    public function test_a_self_trigger_does_not_fire_when_another_card_is_played(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:drake', 'drake'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:autre-chose'));

        self::assertSame([], $this->detector()->detect($board));
        self::assertTrue($board->chainIsEmpty());
    }

    /**
     * 359.3.f.1 — « here » désigne **ce** battlefield, et le Hold en émet un par battlefield tenu.
     *
     * Le défaut historique : `Grove of the God-Willow` partait deux fois, une par battlefield tenu.
     *
     * <a id="deux-du-meme-siege-attendent-un-ordre"></a>
     * **⚠️ CE TEST A CHANGÉ DE RÉSULTAT LE 2026-08-26, et c'est TOUTE la tranche 2b de la task-40.**
     * Il affirmait que les deux capacités arrivaient **sur la Chain** dans la foulée ; elles sont
     * désormais **mises en attente**, parce que ce sont deux capacités d'un MÊME siège et que la
     * 383.3.d en confie l'ordre au joueur.
     *
     * C'est le premier cas mesurable de la règle, et il n'a pas été fabriqué pour l'occasion : il
     * était déjà écrit, il décrivait déjà un siège qui tient deux battlefields, et il attendait
     * simplement que quelqu'un lise la 383.3.d. **Ce que le détecteur rend est donc vide, et la
     * Chain aussi** — ce qui est le contraire d'une perte : la file porte les deux, `awaitedSeat()`
     * nomme le siège, et `resume()` les placera dans l'ordre qu'il aura donné.
     *
     * La contre-épreuve du bas est ce qui reste **inchangé**, et elle est la moitié qui compte
     * autant : à **une** capacité, il n'y a pas d'ordre à choisir (383.3.d dit « *multiple* »),
     * donc rien n'attend personne et la pose est immédiate.
     */
    public function test_two_here_triggers_of_one_seat_wait_for_their_order(): void
    {
        $this->artifact('grove', $this->trigger('held', $this->subject('any', 'here')));

        $board = $this->board();
        $board->setBattlefields([
            new Battlefield($this->instance('bf:grove', 'grove', ZoneId::Battlefield), controllerIndex: 0),
            new Battlefield($this->instance('bf:autre', 'grove', ZoneId::Battlefield), controllerIndex: 0),
        ]);
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:grove'));
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:autre'));

        self::assertSame([], $this->detector()->detect($board), 'rien n’est placé : 383.3.d demande');
        self::assertTrue($board->chainIsEmpty(), 'la Chain n’a rien reçu');

        $pending = $board->pendingTriggers();
        self::assertSame(0, $pending->awaitedSeat(), 'le siège qui contrôle les deux capacités');
        self::assertSame(
            ['bf:grove', 'bf:autre'],
            array_map(static fn ($t): ?string => $t->instanceId, $pending->leadingBatch()),
            '359.3.f.1 — chacune sur SA localité, et les deux dans la file',
        );

        // 383.3.d — le siège répond, et les deux gagnent la Chain dans l'ordre qu'il a donné.
        $placed = $this->detector()->resume($board, [1, 0]);

        self::assertSame(['bf:autre', 'bf:grove'], array_column($placed, 'instanceId'));
        self::assertTrue($board->pendingTriggers()->isEmpty(), 'la file est vidée par la pose');
        self::assertCount(2, $board->chain()->items());
    }

    /** 383.3.d — à UNE capacité, il n'y a pas d'ordre à choisir : la pose est immédiate. */
    public function test_a_single_here_trigger_fires_without_asking(): void
    {
        $this->artifact('grove', $this->trigger('held', $this->subject('any', 'here')));

        $board = $this->board();
        $board->setBattlefields([
            new Battlefield($this->instance('bf:grove', 'grove', ZoneId::Battlefield), controllerIndex: 0),
            new Battlefield($this->instance('bf:autre', 'grove', ZoneId::Battlefield), controllerIndex: 0),
        ]);
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:grove'));

        $triggered = $this->detector()->detect($board);

        self::assertSame(['bf:grove'], array_column($triggered, 'instanceId'));
        self::assertTrue($board->pendingTriggers()->isEmpty(), 'aucune question n’a été posée');
        self::assertCount(1, $board->chain()->items());
    }

    /**
     * **466.3.c — UN événement, DEUX lecteurs, et c'est tout le ⚖️ n°1 de la task-40.**
     *
     * Un Conquer (469.1) est un fait de **joueur** que deux familles de cartes écoutent avec deux
     * « à quoi » différents : le Battlefield dit « *When you conquer **here*** » (`any/here`, il
     * compare la **source**) et l'unité qui y reste dit « *When **I** conquer* » (`self/any`, elle
     * compare un **participant**). Le même événement les sert toutes les deux, et c'est ce que
     * `EmittedEvent::concerns()` rend possible.
     *
     * <a id="jamais-deux-cris"></a>
     * **Émettre deux événements aurait été FAUX et pas seulement redondant** — c'est l'option B que
     * le ⚖️ écarte : une troisième forme du corpus (`any/any`, « *When you conquer* ») ne compare
     * aucun identifiant, donc elle les aurait entendus tous les deux et serait partie **deux fois**
     * pour un seul Conquer. Ce test la monte à côté des deux autres pour que le compte le dise.
     */
    public function test_one_conquer_serves_the_battlefield_the_unit_and_the_seat(): void
    {
        $this->artifact('lieu', $this->trigger('conquered', $this->subject('any', 'here')));
        $this->artifact('unite', $this->trigger('conquered', $this->subject('self', 'any')));
        $this->artifact('siege', $this->trigger('conquered', $this->subject('any', 'any')));

        $board = $this->board();
        $battlefield = new Battlefield(
            $this->instance('bf:lieu', 'lieu', ZoneId::Battlefield),
            controllerIndex: 0,
        );
        $battlefield->units->add($this->instance('p0:unite', 'unite', ZoneId::Battlefield));
        $board->setBattlefields([$battlefield]);
        $board->player(0)->base->add($this->instance('p0:siege', 'siege'));

        // 469.1 — la localité en source, les unités qui héritent du fait à côté (466.3.c).
        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf:lieu', ['p0:unite']));

        // 383.3.d — les trois sont du MÊME siège, donc elles attendent leur ordre plutôt que
        // d'être posées (`#deux-du-meme-siege-attendent-un-ordre`). Ce que ce test mesure est
        // *lesquelles partent*, pas *quand elles atterrissent* : la file les porte toutes les trois.
        self::assertSame([], $this->detector()->detect($board));

        self::assertSame(
            ['p0:siege', 'bf:lieu', 'p0:unite'],
            array_map(
                static fn ($trigger): ?string => $trigger->instanceId,
                $board->pendingTriggers()->leadingBatch(),
            ),
            'les trois formes partent, chacune UNE fois (`#jamais-deux-cris`)',
        );
    }

    /**
     * **Le contre-épreuve du précédent** : ce qui n'est ni la localité ni un participant se tait.
     *
     * C'est la garde qui empêche `participantInstanceIds` de devenir « tout le monde entend » :
     * l'unité du camp qui a **perdu** est encore quelque part sur le Board, et son « *When I
     * conquer* » ne doit pas partir parce que son adversaire a conquis.
     */
    public function test_a_unit_that_did_not_inherit_the_fact_stays_silent(): void
    {
        $this->artifact('unite', $this->trigger('conquered', $this->subject('self', 'any')));

        $board = $this->board();
        // Le carton du lieu n'a PAS d'artefact : il n'écoute rien, donc la seule oreille du
        // plateau est l'unité — et c'est elle qu'on veut voir se taire.
        $battlefield = new Battlefield(
            $this->instance('bf:lieu', 'un-lieu-muet', ZoneId::Battlefield),
            controllerIndex: 0,
        );
        $battlefield->units->add($this->instance('p0:absente', 'unite', ZoneId::Battlefield));
        $board->setBattlefields([$battlefield]);

        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf:lieu', ['p0:une-autre']));

        self::assertSame([], $this->detector()->detect($board));
        self::assertTrue($board->chainIsEmpty());
    }

    /** 383 — `reference.role: controller` : le fait doit être arrivé au contrôleur de la capacité. */
    public function test_a_controller_trigger_ignores_what_happened_to_the_opponent(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('any', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:drake', 'drake'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 1, 'p1:autre'));

        self::assertSame([], $this->detector()->detect($board));
    }

    /**
     * **383.3.d.1 — l'ordre entre joueurs part du joueur du tour**, et il est dérivé de l'ordre du
     * tour plutôt que stocké.
     *
     * Le siège 1 est le joueur du tour ici : sa capacité entre sur la Chain avant celle du siège 0,
     * alors que l'ordre naïf des index dirait l'inverse.
     */
    public function test_abilities_enter_the_chain_starting_with_the_turn_player(): void
    {
        $this->artifact('any', $this->trigger('held', $this->subject('any', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:any', 'any'));
        $board->player(1)->base->add($this->instance('p1:any', 'any'));
        // 317.3 — le tour passe au siège 1 ; `held` est émis pour les deux sièges.
        $board->advanceToNextTurn();
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf'));
        $board->emit(new EmittedEvent(GameEvent::Held, 1, 'bf'));

        $triggered = $this->detector()->detect($board);

        self::assertSame(['p1:any', 'p0:any'], array_column($triggered, 'instanceId'), 'rule 383.3.d.1');
        self::assertSame(
            ['p1:any', 'p0:any'],
            array_map(static fn (object $i): ?string => $i->instanceId, $board->chain()->items()),
        );
    }

    /**
     * **Un sujet filtré est évalué sur ce qui a déclenché** — le cas de
     * `Lady of Luminosity - Starter` : « a spell with Energy cost 5 or more ».
     */
    public function test_a_filtered_subject_compares_the_printed_cost_of_what_triggered(): void
    {
        $this->artifact('lady', $this->trigger('card_played', $this->filtered(['spell'], 5)));

        foreach ([['gros', 6, true], ['petit', 4, false]] as [$id, $energy, $expected]) {
            $board = $this->board();
            $board->player(0)->legendZone->add($this->instance('p0:lady', 'lady', ZoneId::LegendZone));
            $board->player(0)->base->add($this->instance('p0:' . $id, $id));
            $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:' . $id));

            $detector = $this->detector([$id => ['spell', $energy]]);

            self::assertSame($expected, $detector->detect($board) !== [], $id);
        }
    }

    /** Une classification hors du filtre ne déclenche pas, même à coût suffisant. */
    public function test_a_filtered_subject_refuses_a_card_of_the_wrong_type(): void
    {
        $this->artifact('lady', $this->trigger('card_played', $this->filtered(['spell'], 5)));

        $board = $this->board();
        $board->player(0)->legendZone->add($this->instance('p0:lady', 'lady', ZoneId::LegendZone));
        $board->player(0)->base->add($this->instance('p0:unite', 'unite'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:unite'));

        self::assertSame([], $this->detector(['unite' => ['unit', 9]])->detect($board));
    }

    /**
     * **`drainEvents()` lit ET vide** — la propriété qui rend une double détection impossible.
     *
     * Un second passage sur le même plateau ne rend rien, et c'est structurel : ce n'est pas le
     * détecteur qui se souvient d'avoir tourné, c'est la file qui n'a plus rien à donner.
     */
    public function test_draining_the_queue_makes_a_second_detection_impossible(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:drake', 'drake'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:drake'));

        self::assertTrue($board->hasPendingEvents());
        self::assertCount(1, $this->detector()->detect($board));
        self::assertFalse($board->hasPendingEvents());
        self::assertSame([], $this->detector()->detect($board));
        self::assertCount(1, $board->chain()->items(), 'une seule capacité, pas deux');
    }

    /**
     * **La main n'écoute pas** (`RiftboundTriggerDetector` `#ou`) : une capacité n'est active que
     * depuis la zone où elle l'est (383.2.c.1), et aucune ne l'est depuis la main.
     */
    public function test_a_card_in_hand_never_listens(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->hand->add($this->instance('p0:drake', 'drake', ZoneId::Hand));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:drake'));

        self::assertSame([], $this->detector()->detect($board));
    }

    /**
     * 190.2.b — un battlefield que personne ne contrôle ne satisfait aucun `role: controller`.
     *
     * C'est l'état dans lequel `RiftboundGameSetup` pose les deux battlefields d'une partie neuve,
     * donc le cas ordinaire et non un cas limite.
     */
    public function test_an_uncontrolled_battlefield_never_listens(): void
    {
        $this->artifact('grove', $this->trigger('held', $this->subject('any', 'here')));

        $board = $this->board();
        $board->setBattlefields([new Battlefield($this->instance('bf:grove', 'grove', ZoneId::Battlefield))]);
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:grove'));

        self::assertSame([], $this->detector()->detect($board));
    }

    /**
     * **718.3 / 136.2.d — « *me* » désigne le PORTEUR, pas le gear qui porte le texte.**
     *
     * ```
     * 718.3.   While in this state, Abilities in the card's Effect Text are appended to the Rules
     *          Text of the Top-Most Card.
     * 136.2.d. Effect Text may refer to "this" … Doing so refers to the Attached game object and
     *          not the Top-Most Card.
     * ```
     *
     * C'est le test qui distingue les deux lectures, et rien d'autre ne peut le faire : l'événement
     * nomme le **porteur**, donc un détecteur qui comparerait « *me* » au gear ne déclencherait
     * jamais. L'exemple de `Brutalizer` que la 136.2.d donne dit la même chose dans l'autre sens —
     * « *If **this** was attached to **me** this turn* », deux cartes dans une phrase.
     */
    public function test_an_effect_text_trigger_reads_me_as_the_bearer(): void
    {
        $this->effectTextArtifact('gear', $this->trigger('permanent_killed', $this->subject('self', 'any')));

        $board = $this->board();
        $unit = $this->instance('p0:unit', 'unit');
        $gear = $this->instance('p0:gear', 'gear');
        $gear->attachTo('p0:unit');
        $board->player(0)->base->add($unit);
        $board->player(0)->base->add($gear);

        // 718.3 — le fait arrive au PORTEUR, et c'est lui que « me » désigne.
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:unit'));

        $triggered = $this->detector()->detect($board);

        self::assertCount(1, $triggered, 'rule 718.3');
        // 136.2.d — l'item porte le GEAR : c'est son artefact qui contient le texte.
        self::assertSame('p0:gear', $triggered[0]['instanceId']);

        $item = $board->chain()->items()[0];
        self::assertSame(AbilitySection::EffectText, $item->sourceAbilitySection, '`#un-rang-ne-suffit-plus`');
        self::assertSame(0, $item->sourceAbilityIndex);
    }

    /**
     * **Le test anti-défaut du précédent** : le fait arrive au GEAR, et rien ne part.
     *
     * Sans lui, un détecteur qui comparerait « *me* » à la carte qui porte le texte passerait le
     * test ci-dessus par accident dès que les deux `instanceId` se confondraient. Ici ils sont
     * distincts et l'événement vise le mauvais, donc la seule réponse juste est le silence.
     */
    public function test_an_effect_text_trigger_does_not_fire_when_the_gear_itself_is_the_object(): void
    {
        $this->effectTextArtifact('gear', $this->trigger('permanent_killed', $this->subject('self', 'any')));

        $board = $this->board();
        $unit = $this->instance('p0:unit', 'unit');
        $gear = $this->instance('p0:gear', 'gear');
        $gear->attachTo('p0:unit');
        $board->player(0)->base->add($unit);
        $board->player(0)->base->add($gear);

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:gear'));

        self::assertSame([], $this->detector()->detect($board), 'rule 718.3 : « me » est le porteur');
        self::assertTrue($board->chainIsEmpty());
    }

    /**
     * **136.2.b — la section est INACTIVE hors attachement**, donc un gear détaché n'écoute rien.
     *
     * Le même plateau que le premier test, à un `attachTo()` près. C'est la moitié qui rend la
     * condition vraie : une section qui écouterait toujours ferait d'un gear posé à la Base un
     * objet qui répond à des faits que la règle ne lui laisse pas entendre.
     */
    public function test_a_detached_gear_never_listens_by_its_effect_text(): void
    {
        $this->effectTextArtifact('gear', $this->trigger('permanent_killed', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:unit', 'unit'));
        $board->player(0)->base->add($this->instance('p0:gear', 'gear'));

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:unit'));

        self::assertSame([], $this->detector()->detect($board), 'rule 136.2.b');
    }

    /**
     * **135.4 — une carte attachée n'écoute PAS par son Rules Text**, qui devient Inactive.
     *
     * L'attache échange une liste contre l'autre, elle n'en ajoute pas une seconde
     * (`RiftboundTriggerDetector` `#lecoute-dun-attache`). L'artefact de ce test met la capacité
     * dans `abilities` et le gear est attaché : la règle veut le silence.
     */
    public function test_an_attached_gear_stops_listening_by_its_rules_text(): void
    {
        $this->artifact('gear', $this->trigger('permanent_killed', $this->subject('any', 'any')));

        $board = $this->board();
        $unit = $this->instance('p0:unit', 'unit');
        $gear = $this->instance('p0:gear', 'gear');
        $gear->attachTo('p0:unit');
        $board->player(0)->base->add($unit);
        $board->player(0)->base->add($gear);

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:unit'));

        self::assertSame([], $this->detector()->detect($board), 'rule 135.4');
    }

    /**
     * **718.5.e / 383 — un gear ADVERSE attaché à une unité amie écoute pour l'AMI.**
     *
     * La 718.5.e autorise explicitement les deux contrôleurs à différer, et la 718.3 donne la
     * capacité au porteur : c'est donc son contrôleur que la 383 compare au siège de l'événement.
     * Sans ce choix, la capacité écouterait pour le siège d'en face — le seul cas où la question se
     * pose, et celui que la règle prend la peine de nommer.
     */
    public function test_an_enemy_gear_listens_for_the_seat_that_controls_the_bearer(): void
    {
        $this->effectTextArtifact('gear', $this->trigger('permanent_killed', $this->subject('self', 'any')));

        $board = $this->board();
        $unit = $this->instance('p0:unit', 'unit');
        $gear = new CardInstance('p1:gear', 'gear', 1, 1, ZoneId::Base);
        $gear->attachTo('p0:unit');
        $board->player(0)->base->add($unit);
        $board->player(0)->base->add($gear);

        // Le fait arrive au siège 0 — celui qui contrôle le PORTEUR.
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:unit'));

        $triggered = $this->detector()->detect($board);

        self::assertCount(1, $triggered, 'rule 718.5.e');
        self::assertSame(0, $triggered[0]['seatIndex'], 'rule 718.3 : le siège du porteur');
    }

    /**
     * **828.1.c — une Dependent Ability n'a PAS d'oreille tant que le statut n'est pas là.**
     *
     * <a id="loreille-est-conditionnelle"></a>
     * ## Le test qui compte est le premier, et il est NÉGATIF
     *
     * La capacité est écrite sur la carte depuis toujours, le fait se produit, le siège est le bon,
     * et **rien ne part**. C'est la moitié qu'un test positif seul ne prouverait jamais : un
     * écouteur qui partirait sans condition passerait la seconde assertion et échouerait ici.
     *
     * Les neuf `[Empowered] >` déclenchés du corpus sont exactement de cette forme — un `static`
     * dont le `modifier` EST un nœud `triggered`, et dont le rang reste celui de la capacité
     * englobante (`EmpoweredAbility` `#triggeredIn`).
     */
    public function test_a_dependent_ability_does_not_listen_before_the_status(): void
    {
        $this->artifact('corsair', $this->dependent($this->trigger('card_played', $this->subject('self', 'any'))));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:corsair', 'corsair'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:corsair'));

        self::assertSame([], $this->detector()->detect($board), 'rule 828.1.c : elle n’est pas active');
        self::assertTrue($board->chainIsEmpty());
    }

    /** **828.1.c — et elle écoute dès que le statut est posé**, sans rien d'autre à changer. */
    public function test_a_dependent_ability_listens_once_its_source_is_empowered(): void
    {
        $this->artifact('corsair', $this->dependent($this->trigger('card_played', $this->subject('self', 'any'))));

        $board = $this->board();
        $unit = $this->instance('p0:corsair', 'corsair');
        $unit->empower();
        $board->player(0)->base->add($unit);
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:corsair'));

        $triggered = $this->detector()->detect($board);

        self::assertCount(1, $triggered);
        self::assertSame(0, $triggered[0]['abilityIndex'], '828.1.b.1 : le rang est celui du `static`');
        self::assertCount(1, $board->chain()->items());
        self::assertSame(0, $board->chain()->items()[0]->sourceAbilityIndex);
    }

    /**
     * **Le statut d'une unité n'ouvre pas l'oreille d'une AUTRE** (828.1.b.1, « *this card* »).
     *
     * Les deux portent la même carte, donc la même Dependent Ability : seul le statut les sépare.
     * Une lecture qui aurait cherché « un objet Empowered sur le plateau » passerait le test
     * ci-dessus et échouerait ici.
     */
    public function test_a_dependent_ability_reads_its_own_status_and_not_a_neighbours(): void
    {
        $this->artifact('corsair', $this->dependent($this->trigger('card_played', $this->subject('self', 'any'))));

        $board = $this->board();
        $empowered = $this->instance('p0:un', 'corsair');
        $empowered->empower();
        $board->player(0)->base->add($empowered);
        $board->player(0)->base->add($this->instance('p0:deux', 'corsair'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:deux'));

        self::assertSame([], $this->detector()->detect($board));
    }

    /**
     * **828.1.b.1 — un `[Empowered] >` posé sur une capacité déclenchée**, la forme des neuf du
     * corpus : un `static` dont la condition est `is_empowered` sur `self` et dont le `modifier`
     * est le déclenchement lui-même.
     *
     * @param array<string, mixed> $triggered
     *
     * @return array<string, mixed>
     */
    private function dependent(array $triggered): array
    {
        return [
            'kind' => 'static',
            'condition' => [
                'kind' => 'named',
                'conditionId' => 'is_empowered',
                'of' => ['determiner' => 'self', 'reference' => ['role' => 'self']],
            ],
            'modifier' => $triggered,
        ];
    }

    /**
     * **812.1.b.1 — un `[Legion]` posé sur une capacité déclenchée**, la forme des HUIT du corpus :
     * un `static` dont la condition est `has_played_card_this_turn` sur `self` et dont le `modifier`
     * est le déclenchement lui-même.
     *
     * @param array<string, mixed> $triggered
     *
     * @return array<string, mixed>
     */
    private function legion(array $triggered): array
    {
        return [
            'kind' => 'static',
            'condition' => [
                'kind' => 'named',
                'conditionId' => 'has_played_card_this_turn',
                'of' => ['determiner' => 'self', 'reference' => ['role' => 'controller']],
            ],
            'modifier' => $triggered,
        ];
    }

    /**
     * **Le test anti-défaut de la 812 — la PREMIÈRE carte du tour ne satisfait aucune Legion.**
     *
     * ```
     * 812.1.c. As long as a card different than the one with the Legion ability has been Finalized
     *          by you on the same turn then the Dependent Ability is Active on the card with Legion.
     * ```
     *
     * Son propre `card_finalized` précède son `card_played` au registre (la 337.2 fait résoudre un
     * permanent dès sa finalisation), donc une lecture qui ne dirait pas « *a card **different*** »
     * rendrait toute Legion active dès sa première copie — et l'effet partirait toujours.
     */
    public function test_a_legion_trigger_does_not_fire_on_the_first_card_of_the_turn(): void
    {
        $this->artifact('duo', $this->legion($this->trigger('card_played', $this->subject('self', 'any'))));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:duo', 'duo'));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:duo'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:duo'));

        self::assertSame([], $this->detector()->detect($board), 'rule 812.1.c : aucune AUTRE carte');
        self::assertTrue($board->chainIsEmpty());
    }

    /**
     * **812.1.c — une AUTRE carte du même siège, finalisée plus tôt dans le tour : ça part.**
     *
     * Et l'item porte `legion` (812.3) **en plus de son rang** : le `[Text]` est dans l'artefact,
     * donc c'est l'adresse qui le compile
     * ({@see \App\Plugin\Riftbound\Game\Layers\TriggeredKeyword} `#ecrite-sur-la-carte`).
     */
    public function test_a_legion_trigger_fires_after_another_card_was_finalized(): void
    {
        $this->artifact('duo', $this->legion($this->trigger('card_played', $this->subject('self', 'any'))));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:duo', 'duo'));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:avant'));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:duo'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:duo'));

        $placed = $this->detector()->detect($board);

        self::assertCount(1, $placed, 'rule 812.1.c');
        self::assertSame(0, $placed[0]['abilityIndex'], 'le rang de la capacité ENGLOBANTE');
        self::assertSame(
            TriggeredKeyword::Legion,
            $board->chain()->items()[0]->sourceKeyword,
            'rule 812.3',
        );
        self::assertSame(0, $board->chain()->items()[0]->sourceAbilityIndex, 'rule 812.1.b.1');
    }

    /**
     * **812.1.c — « *by you* » : une carte de l'ADVERSAIRE ne satisfait rien.**
     *
     * Le siège lu est celui du CONTRÔLEUR de la source (740.1.a) et jamais celui du fait courant.
     */
    public function test_a_card_finalized_by_the_opponent_does_not_satisfy_legion(): void
    {
        $this->artifact('duo', $this->legion($this->trigger('card_played', $this->subject('self', 'any'))));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:duo', 'duo'));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 1, 'p1:avant'));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:duo'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:duo'));

        self::assertSame([], $this->detector()->detect($board), 'rule 812.1.c : « by you »');
    }

    /**
     * **⚠️ 812.1.c — un sort CONTRÉ compte, parce qu'il a été *Finalized* et non *résolu*.**
     *
     * ```
     * 329.3.    A Finalized Chain Item is one that has completed step 1 of the FEPR loop.
     * 419.4.a.1 If a game effect prevents the resolution of the card … abilities that trigger on
     *           playing cards will not trigger.
     * ```
     *
     * C'est le cas qui a décidé du fait à lire : un sort contré (425.1) crie `card_finalized` et
     * **jamais** `card_played`, donc lire le registre sur le second aurait éteint une Legion que la
     * 812.1.c déclare Active. **Aucun siège CPU n'y mène** — `pass_always` ne contre jamais —, donc
     * le plateau est monté à la main ici et nulle part ailleurs.
     */
    public function test_a_countered_spell_still_satisfies_legion(): void
    {
        $this->artifact('duo', $this->legion($this->trigger('card_played', $this->subject('self', 'any'))));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:duo', 'duo'));
        // Le sort a été finalisé, puis contré : il ne criera jamais son `card_played`.
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:contre'));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:duo'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:duo'));

        self::assertCount(1, $this->detector()->detect($board), 'rule 812.1.c : finalisée, pas résolue');
    }

    /**
     * **1.35 / 812.1.c — « *on the same turn* » : le registre est vidé au tour suivant.**
     *
     * Le fait du tour d'avant ne satisfait plus rien, et rien n'a eu à l'effacer : le registre du
     * tour est vidé là où `scoredThisTurn` l'est
     * ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger} `#pourquoi-stocke`).
     */
    public function test_legion_is_not_satisfied_by_a_card_finalized_on_a_previous_turn(): void
    {
        $this->artifact('duo', $this->legion($this->trigger('card_played', $this->subject('self', 'any'))));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:duo', 'duo'));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:avant'));
        $board->drainEvents();
        $board->advanceToNextTurn();
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:duo'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:duo'));

        self::assertSame([], $this->detector()->detect($board), 'rule 812.1.c : « the same turn »');
    }

    /**
     * **816.1.b — `[Temporary]` part SANS qu'aucun artefact ne porte sa capacité.**
     *
     * ```
     * 816.1.b. It is functionally short for "At the start of this permanent's controller's
     *          Beginning Phase, before scoring, kill this."
     * 816.1.c. The Trigger Condition is the controller of the permanent's Beginning Phase starting.
     * ```
     *
     * L'artefact de la carte est **vide de capacités** dans ce montage, et c'est le point : la
     * capacité est synthétisée depuis la **caractéristique** (816.3) que
     * `KeywordsResolver::has()` lit, jamais depuis une liste d'un artefact
     * (`RiftboundTriggerDetector` `#temporary-synthetise`).
     */
    public function test_a_temporary_permanent_triggers_without_any_ability_in_its_artifact(): void
    {
        $this->artifact('sprite', []);

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:sprite', 'sprite'));
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 0));

        $placed = $this->detector(printed: ['sprite' => ['temporary' => 0]])->detect($board);

        self::assertCount(1, $placed, 'rule 816.1.b');
        self::assertNull($placed[0]['abilityIndex'], 'aucune liste où compter un rang');
        self::assertSame(
            TriggeredKeyword::Temporary,
            $board->chain()->items()[0]->sourceKeyword,
            'rule 816.1.b',
        );
    }

    /**
     * **816.2 — deux instances du mot-clef font UNE capacité, pas deux.**
     *
     * « *Multiple instances of Temporary are redundant* » : `has()` rend un booléen et non un
     * compte, donc la redondance est tenue par le TYPE (`GrantableKeyword` `#pas-de-predicat`) et
     * non par une déduplication qu'il faudrait penser à écrire.
     */
    public function test_a_permanent_that_prints_and_is_granted_temporary_triggers_once(): void
    {
        $this->artifact('sprite', []);

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:sprite', 'sprite'));
        $board->addActiveEffect(new ActiveEffect(
            sourceInstanceId: null,
            targetInstanceId: 'p0:sprite',
            layer: EffectLayer::Ability,
            operation: ModifierOperation::GrantKeyword,
            amount: 0,
            duration: EffectDuration::Permanent,
            keyword: TriggeredKeyword::Temporary,
        ));
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 0));

        self::assertCount(
            1,
            $this->detector(printed: ['sprite' => ['temporary' => 0]])->detect($board),
            'rule 816.2: redundant',
        );
    }

    /**
     * **Un permanent SANS le mot-clef ne part pas**, et c'est la moitié qui rend la précédente
     * lisible : sans elle, « le Temporary déclenche » se lirait aussi bien « le début de phase fait
     * partir tout le monde ».
     */
    public function test_a_permanent_without_the_keyword_is_left_alone(): void
    {
        $this->artifact('unite', []);

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:unite', 'unite'));
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 0));

        self::assertSame([], $this->detector()->detect($board));
    }

    /**
     * **816.1.c — c'est la phase de SON contrôleur, jamais celle d'en face.**
     *
     * Le permanent du siège 1 survit au Beginning Phase du siège 0 : la 315.2 n'ouvre qu'une phase,
     * et la 816.1.c la borne à « *this permanent's controller* ». Sans ce contrôle, un Sprite
     * mourrait au premier début de tour venu, c'est-à-dire deux fois plus vite que la carte.
     */
    public function test_a_temporary_permanent_of_the_other_seat_is_left_alone(): void
    {
        $this->artifact('sprite', []);

        $board = $this->board();
        $board->player(1)->base->add(new CardInstance('p1:sprite', 'sprite', 1, 1, ZoneId::Base));
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 0));

        self::assertSame([], $this->detector(printed: ['sprite' => ['temporary' => 0]])->detect($board));
    }

    /**
     * **La GARNISON compte aussi** (141.1.a.1) — une unité *à* un Battlefield est un permanent de
     * son contrôleur au même titre qu'à sa Base, et la 816.1.a ne distingue pas les deux Locations.
     */
    public function test_a_temporary_unit_at_a_battlefield_triggers_too(): void
    {
        $this->artifact('sprite', []);

        $board = $this->board();
        $battlefield = new Battlefield($this->instance('bf:ionia', 'lieu', ZoneId::Battlefield));
        $battlefield->units->add(new CardInstance('p0:sprite', 'sprite', 0, 0, ZoneId::Battlefield));
        $board->setBattlefields([$battlefield]);
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 0));

        self::assertCount(1, $this->detector(printed: ['sprite' => ['temporary' => 0]])->detect($board), 'rule 141.1.a.1');
    }

    /**
     * **823.1.c.1 — `[Hunt]` écoute un fait dont le sujet est un PARTICIPANT.**
     *
     * ```
     * 823.1.b.   Hunt is both a Conquer and a Hold effect.
     * 823.1.c.1. "When I Conquer or Hold, my controller gains X XP."
     * 466.3.c.   … les objets qui ont participé.
     * ```
     *
     * `EmittedEvent::$sourceInstanceId` porte le **Battlefield** — la localité que le « *here* »
     * des écoutantes compare (359.3.f.1) — et les unités du marqueur sont les participants. Lire
     * la source ferait déclencher un `[Hunt]` porté par un carton de lieu.
     */
    #[DataProvider('scoringEvents')]
    public function test_hunt_fires_for_a_participant_of_a_scoring_event(GameEvent $event): void
    {
        $this->artifact('gromp', []);

        $board = $this->board();
        $battlefield = new Battlefield($this->instance('bf:ionia', 'lieu', ZoneId::Battlefield));
        $battlefield->units->add(new CardInstance('p0:gromp', 'gromp', 0, 0, ZoneId::Battlefield));
        $board->setBattlefields([$battlefield]);
        $board->emit(new EmittedEvent($event, 0, 'bf:ionia', ['p0:gromp']));

        $placed = $this->detector(printed: ['gromp' => ['hunt' => 3]])->detect($board);

        self::assertCount(1, $placed, 'rule 823.1.b');
        self::assertNull($placed[0]['abilityIndex'], 'aucune liste où compter un rang');
        self::assertSame(
            TriggeredKeyword::Hunt,
            $board->chain()->items()[0]->sourceKeyword,
            'rule 823.1.c.1',
        );
    }

    /** @return iterable<string, array{0: GameEvent}> */
    public static function scoringEvents(): iterable
    {
        // 823.1.b — « *both a Conquer and a Hold effect* » : les DEUX, jamais l'un des deux.
        yield 'conquer (469.1)' => [GameEvent::Conquered];
        yield 'hold (469.2)' => [GameEvent::Held];
    }

    /**
     * **Le carton du LIEU ne déclenche pas**, et c'est la moitié qui rend la précédente lisible :
     * il est la source de l'événement, jamais ce à qui le fait arrive. Un `[Hunt]` accordé à un
     * Battlefield resterait donc muet — ce qu'aucune carte du corpus ne demande, et ce que la
     * 823.1.c.1 écrit (« *When **I** Conquer* », dit par une unité).
     */
    public function test_hunt_on_the_event_source_is_left_alone(): void
    {
        $this->artifact('lieu', []);

        $board = $this->board();
        $battlefield = new Battlefield($this->instance('bf:ionia', 'lieu', ZoneId::Battlefield));
        $board->setBattlefields([$battlefield]);
        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf:ionia', []));

        self::assertSame([], $this->detector(printed: ['lieu' => ['hunt' => 1]])->detect($board));
    }

    /**
     * **Un participant SANS le mot-clef ne part pas** — sans cette moitié, « le Hunt déclenche » se
     * lirait « scorer fait partir toute la garnison ».
     */
    public function test_a_participant_without_hunt_is_left_alone(): void
    {
        $this->artifact('unite', []);

        $board = $this->board();
        $battlefield = new Battlefield($this->instance('bf:ionia', 'lieu', ZoneId::Battlefield));
        $battlefield->units->add(new CardInstance('p0:unite', 'unite', 0, 0, ZoneId::Battlefield));
        $board->setBattlefields([$battlefield]);
        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf:ionia', ['p0:unite']));

        self::assertSame([], $this->detector()->detect($board));
    }

    /**
     * **819.1.c — `[Quick-Draw]` écoute la carte ELLE-MÊME**, et le sujet redevient la source.
     *
     * L'inverse exact de `[Hunt]` (`RiftboundTriggerDetector` `#hunt-synthetise`), qui lit un
     * participant : deux sujets, un seul mécanisme. Un `card_played` d'une AUTRE carte ne le fait
     * pas partir — sans quoi tout Gear posé s'attacherait à chaque carte que son contrôleur joue.
     */
    public function test_quick_draw_fires_on_its_own_card_played_and_on_no_other(): void
    {
        $this->artifact('gear', []);
        $this->artifact('autre', []);

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:gear', 'gear'));
        $board->player(0)->base->add($this->instance('p0:autre', 'autre'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:autre'));

        $printed = ['gear' => ['quick_draw' => 0]];

        self::assertSame([], $this->detector(printed: $printed)->detect($board), 'rule 383.4.a');

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:gear'));
        $placed = $this->detector(printed: $printed)->detect($board);

        self::assertCount(1, $placed, 'rule 819.1.c');
        self::assertNull($placed[0]['abilityIndex'], 'aucune liste où compter un rang');
        self::assertSame(
            TriggeredKeyword::QuickDraw,
            $board->chain()->items()[0]->sourceKeyword,
            'rule 819.1.c',
        );
    }

    /**
     * **821.1.b — `[Weaponmaster]` est un Play Effect, à l'oreille sur son PROPRE `card_played`.**
     *
     * Le mécanisme de la 819 mot pour mot, sur une unité au lieu d'un gear : le `card_played`
     * d'une AUTRE carte ne le fait pas partir (383.4.a), sans quoi toute unité posée voudrait
     * s'équiper à chaque carte que son contrôleur joue.
     */
    public function test_weaponmaster_fires_on_its_own_card_played_and_on_no_other(): void
    {
        $this->artifact('unite', []);
        $this->artifact('autre', []);

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:unite', 'unite'));
        $board->player(0)->base->add($this->instance('p0:autre', 'autre'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:autre'));

        $printed = ['unite' => ['weaponmaster' => 0]];

        self::assertSame([], $this->detector(printed: $printed)->detect($board), 'rule 383.4.a');

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:unite'));
        $placed = $this->detector(printed: $printed)->detect($board);

        self::assertCount(1, $placed, 'rule 821.1.c');
        self::assertNull($placed[0]['abilityIndex'], 'aucune liste où compter un rang');
        self::assertSame(
            TriggeredKeyword::Weaponmaster,
            $board->chain()->items()[0]->sourceKeyword,
            'rule 821.1.c',
        );
    }

    /**
     * **817.1.b — `[Vision]` écoute le même fait que `[Quick-Draw]`, et les deux cohabitent.**
     *
     * Ce test vaut surtout pour ce qu'il vérifie EN PLUS : une carte qui porte les deux mot-clefs
     * fait partir DEUX capacités, et `sourceKeyword` les distingue. C'est le seul endroit du
     * moteur où deux capacités synthétisées naissent d'un même événement, et les confondre ferait
     * attacher un gear au lieu de regarder un deck (`RiftboundTriggerDetector`
     * `#vision-synthetise`).
     */
    public function test_vision_and_quick_draw_on_one_card_place_two_distinguishable_abilities(): void
    {
        $this->artifact('gear', []);

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:gear', 'gear'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:gear'));

        $placed = $this->detector(printed: ['gear' => ['quick_draw' => 0, 'vision' => 2]])->detect($board);

        // 383.3.d — DEUX capacités d'un même siège : rien n'est placé, l'ordre est OFFERT. C'est la
        // moitié qui rend ce test intéressant — un mot-clef de plus ne contourne pas la file.
        self::assertSame([], $placed, 'rule 383.3.d');
        self::assertSame(0, $board->pendingTriggers()->awaitedSeat(), 'rule 383.3.d.1');
        self::assertSame(
            [TriggeredKeyword::QuickDraw, TriggeredKeyword::Vision],
            array_map(
                static fn (PendingTrigger $t): ?TriggeredKeyword => $t->keyword,
                $board->pendingTriggers()->leadingBatch(),
            ),
            'schéma 1.29 : le mot-clef source distingue deux capacités du même événement',
        );
    }

    /**
     * <a id="la-nieme-fois"></a>
     * **383.1 — « *the third time I move in a turn* »** (`Yasuo, Windrider`, ogn-205-298) : la
     * capacité ne part qu'au TROISIÈME Move de son unité, et pas aux deux premiers.
     *
     * C'est la moitié détection de la task-75 : le rang vient de l'artefact, le COMPTE vient du
     * registre du tour, et il porte sur ce qui s'est produit **avant** l'événement interrogé.
     */
    public function test_the_third_time_i_move_fires_only_on_the_third(): void
    {
        $this->artifact('yasuo', $this->trigger('move_completed', $this->subject('self', 'any'), 3));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:yasuo', 'yasuo'));

        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:yasuo'));
        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:yasuo'));

        self::assertSame([], $this->detector()->detect($board), 'deux Moves : ce n’est pas encore le troisième');

        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:yasuo'));

        $triggered = $this->detector()->detect($board);

        self::assertCount(1, $triggered);
        self::assertSame('p0:yasuo', $triggered[0]['instanceId']);
    }

    /**
     * **Le Move d'une AUTRE unité ne compte pas** (383.4.a) — la portée du compte est celle du
     * sujet, et `object: self` la pose sur l'objet.
     */
    public function test_another_units_move_does_not_advance_the_rank(): void
    {
        $this->artifact('mf', $this->trigger('move_completed', $this->subject('self', 'any'), 1));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:mf', 'mf'));

        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:autre'));
        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:mf'));

        self::assertCount(1, $this->detector()->detect($board), 'la première fois QU’ELLE bouge');
    }

    /**
     * **383.1.b — deux faits SIMULTANÉS ne font partir la capacité qu'UNE fois.**
     *
     * ```
     * 383.1.b. If an ability triggers "the [Nth] time" something happens and that trigger condition
     *          is met multiple times simultaneously, the ability's controller picks one of those
     *          instances to serve as the trigger condition. The ability triggers only once …
     * ```
     *
     * Personne n'est interrogé : le registre est rempli fait par fait, donc le premier de la file
     * sert de condition et le second ne trouve plus son rang. C'est le ⚖️ n°2 de la task-75
     * (option A), et l'aveu est nommé — aucune carte du corpus ne fait dépendre son EFFET de
     * l'instance retenue.
     */
    public function test_two_simultaneous_facts_fire_the_first_time_only_once(): void
    {
        $this->artifact('wraith', $this->trigger('permanent_killed', $this->subject('any', 'any'), 1));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:wraith', 'wraith'));

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:u1'));
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:u2'));

        self::assertCount(1, $this->detector()->detect($board), 'rule 383.1.b');
    }

    /**
     * <a id="wraith-of-echoes"></a>
     * **383.1.b — « *The first time a friendly unit dies each turn* » (`Wraith of Echoes`, task-150)** :
     * un rang sur un sujet FILTRÉ. Une mort ENNEMIE n'avance pas le rang ; la première AMIE part ; la
     * seconde ne part plus — le registre est relu et chaque objet passé refiltré, Trash compris.
     */
    public function test_the_first_friendly_death_fires_once_and_an_enemy_death_does_not_count(): void
    {
        $this->artifact('wraith', $this->trigger('permanent_killed', $this->byController(['unit'], 'friendly'), 1, null));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:wraith', 'wraith'));
        $board->player(1)->trash->add(new CardInstance('ennemie', 'unite', 1, 1, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('amie-1', 'unite', 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('amie-2', 'unite', 0, 0, ZoneId::Trash));
        $detector = $this->detector(['unite' => ['unit', 1]]);

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'ennemie'));
        self::assertSame([], $detector->detect($board), '740.1.a — une mort ennemie ne compte pas');

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 1, 'amie-1'));
        self::assertCount(1, $detector->detect($board), 'la première amie, tuée par l’adversaire');

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'amie-2'));
        self::assertSame([], $detector->detect($board), 'la seconde : plus la première fois');

        $board->advanceToNextTurn();
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'amie-2'));
        self::assertCount(1, $detector->detect($board), '« *each turn* » — le tour suivant rouvre');
    }

    /**
     * **« *each turn* » veut dire que le tour suivant rouvre la question** (383.1) — le registre se
     * vide là où `$scoredThisTurn` se vide (470).
     */
    public function test_the_next_turn_reopens_the_first_time(): void
    {
        $this->artifact('lucian', $this->trigger('conquered', $this->subject('self', 'any'), 1));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:lucian', 'lucian'));

        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf-0', ['p0:lucian']));
        self::assertCount(1, $this->detector()->detect($board));

        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf-0', ['p0:lucian']));
        self::assertSame([], $this->detector()->detect($board), 'deux fois le même tour : une seule');

        $board->advanceToNextTurn();
        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf-0', ['p0:lucian']));

        self::assertCount(1, $this->detector()->detect($board), 'un tour de plus, une première fois de plus');
    }

    /**
     * <a id="ton-nieme-objet"></a>
     * **383.1 — « *When you play your SECOND card in a turn* »** (`Darius, Trifarian`,
     * ogn-027-298) : rien à la première carte, la capacité à la deuxième, plus rien à la
     * troisième, et le tour suivant rouvre la question.
     *
     * C'est le compte de `#la-nieme-fois` sous sa TROISIÈME écriture de grammaire
     * (`RiftboundEffectCompiler` `#ton-nieme-objet`), et sa portée est le **SIÈGE** : le sujet ne
     * décrit aucun objet, donc le registre est interrogé sur les faits du contrôleur.
     */
    public function test_your_second_card_each_turn_fires_only_on_the_second(): void
    {
        $this->artifact('darius', $this->trigger('card_played', $this->yourNthCard(2)));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:darius', 'darius'));

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:c1'));
        self::assertSame([], $this->detector()->detect($board), 'la première carte n’est pas la seconde');

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:c2'));
        self::assertCount(1, $this->detector()->detect($board), 'rule 383.1');

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:c3'));
        self::assertSame([], $this->detector()->detect($board), 'la troisième non plus');

        $board->advanceToNextTurn();
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:c4'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:c5'));

        self::assertCount(1, $this->detector()->detect($board), '« each turn » rouvre la question');
    }

    /**
     * **Les cartes de l'ADVERSAIRE n'avancent pas ton rang** (740.1.a) — le filtre dit
     * `controller: friendly` et le rôle dit `controller`, donc les deux posent le même siège et
     * c'est celui-là que le registre compte.
     */
    public function test_an_opponents_card_does_not_advance_your_rank(): void
    {
        $this->artifact('darius', $this->trigger('card_played', $this->yourNthCard(2)));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:darius', 'darius'));

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:c1'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 1, 'p1:c1'));

        self::assertSame([], $this->detector()->detect($board), 'la sienne ne compte pas pour la tienne');

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:c2'));

        self::assertCount(1, $this->detector()->detect($board));
    }

    /**
     * **`Frigid Jewel` (unl-074-219) compte des PIOCHES, et la pioche de tour en est une** (413.1,
     * 315.3) : le fait est crié par CARTE depuis la task-87 — « *parce que `Frigid Jewel` compte* »
     * (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#trois-engine-facts-de-moins`) —, donc « *your second card each turn* » lu
     * sur `draw` se compte exactement comme sur `card_played`.
     */
    public function test_your_second_draw_each_turn_fires_on_the_second_draw(): void
    {
        $this->artifact('jewel', $this->trigger('draw', $this->yourNthCard(2)));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:jewel', 'jewel'));

        $board->emit(new EmittedEvent(GameEvent::Draw, 0, 'p0:d1'));
        self::assertSame([], $this->detector()->detect($board));

        $board->emit(new EmittedEvent(GameEvent::Draw, 0, 'p0:d2'));
        self::assertCount(1, $this->detector()->detect($board), 'rule 413.1');
    }

    /**
     * Le sujet de « *your [Nth] card each turn* », tel que la grammaire l'écrit sur les quatre
     * cartes du corpus — `RiftboundEffectCompiler` `#ton-nieme-objet`.
     *
     * @return array<string, mixed>
     */
    private function yourNthCard(int $rank): array
    {
        return [
            'object' => 'filtered',
            'filter' => [
                'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                'filter' => ['cardTypeIds' => [], 'controller' => 'friendly', 'statComparisons' => []],
                'zone' => null, 'reference' => null,
            ],
            'location' => 'any',
            'direction' => null,
            'restrictions' => [['kind' => 'ordinal', 'n' => $rank, 'scope' => 'turn']],
        ];
    }

    /**
     * **383.4.a — un sujet sans rôle écoute les DEUX sièges** (task-80,
     * `RiftboundEffectCompiler` `#role-none`).
     *
     * « *When a unit dies* » ne nomme aucun joueur, donc le fait compte qu'il vienne de la source
     * ou d'en face. C'est exactement ce que l'ancien refus `role:none` empêchait de dire : le
     * détecteur comparait un siège qu'aucune phrase n'avait nommé.
     */
    public function test_a_trigger_without_a_role_listens_to_both_seats(): void
    {
        $this->artifact('sans-role', $this->trigger('permanent_killed', $this->byController(['unit'], null), null, null));

        foreach ([0, 1] as $seat) {
            $board = $this->board();
            $board->player(0)->base->add($this->instance('p0:ecoute', 'sans-role'));
            $board->player($seat)->trash->add(new CardInstance('mort', 'unite', $seat, $seat, ZoneId::Trash));
            $board->emit(new EmittedEvent(GameEvent::PermanentKilled, $seat, 'mort'));

            self::assertCount(1, $this->detector(['unite' => ['unit', 1]])->detect($board), 'siège ' . $seat);
        }
    }

    /**
     * **740.1.a — « enemy » se lit sur le CONTRÔLEUR DE L'OBJET, relativement à la source.**
     *
     * Les deux unités meurent du même geste, donc du même siège d'événement ; seul leur contrôleur
     * les distingue. Le détecteur comparait le siège de l'événement, ce qui rendait la phrase
     * inexprimable — et la lecture tient **au look-back** (808.1.d.3), le contrôleur d'une carte
     * survivant à son passage au Trash là où aucun état binaire ne le fait (124.1).
     */
    public function test_an_enemy_filter_reads_the_controller_of_the_dead_unit(): void
    {
        $this->artifact('vengeur', $this->trigger('permanent_killed', $this->byController(['unit'], 'enemy'), null, null));

        foreach ([[0, false], [1, true]] as [$owner, $expected]) {
            $board = $this->board();
            $board->player(0)->base->add($this->instance('p0:vengeur', 'vengeur'));
            // 808.1.d.3 — la carte est DÉJÀ au Trash quand le détecteur regarde.
            $board->player($owner)->trash->add(new CardInstance('mort', 'unite', $owner, $owner, ZoneId::Trash));
            // Le siège de l'événement est le MÊME dans les deux cas : seul le contrôleur change.
            $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'mort'));

            self::assertSame(
                $expected,
                $this->detector(['unite' => ['unit', 1]])->detect($board) !== [],
                'contrôleur ' . $owner,
            );
        }
    }

    /**
     * <a id="un-par-participant"></a>
     * **383.1 — un événement à PLUSIEURS objets fait partir la capacité une fois par objet qui
     * satisfait le filtre** (⚖️ n°1 de la task-80, option A).
     *
     * Un Conquer porte sa localité en source et les unités qui en héritent en participants
     * (466.3.c) : une capacité qui filtre sur `unit` doit partir **deux** fois quand deux unités
     * ont conquis, et une seule quand une seule satisfait le filtre. Répondre par un booléen en
     * perdrait une, sans erreur et sans trace.
     *
     * **Aucune carte du corpus n'y mène aujourd'hui** — aucun sujet filtré n'écoute un événement à
     * participants —, donc ce plateau est monté à la main : la branche est écrite pour la règle.
     */
    public function test_one_event_with_two_matching_participants_fires_twice(): void
    {
        $this->artifact('compteur', $this->trigger('conquered', $this->byController(['unit'], null), null, null));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:compteur', 'compteur'));
        $board->player(0)->base->add($this->instance('p0:a', 'unite'));
        $board->player(0)->base->add($this->instance('p0:b', 'unite'));
        $board->player(0)->base->add($this->instance('p0:c', 'gear'));
        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf-0', ['p0:a', 'p0:b', 'p0:c']));

        $corpus = ['unite' => ['unit', 1], 'gear' => ['gear', 1], 'lieu' => ['battlefield', 0]];

        // 383.3.d — DEUX capacités du même siège : rien n'est placé, le lot attend son ordre. Ce
        // que ce test mesure est donc la taille du LOT, seul endroit où le compte de la ⚖️ n°1 se
        // lise avant que le contrôleur ait répondu.
        self::assertSame([], $this->detector($corpus)->detect($board));
        self::assertCount(2, $board->pendingTriggers()->leadingBatch(), 'deux unités, deux départs');
    }

    /** Le miroir : un seul participant satisfait le filtre, donc un seul départ. */
    public function test_one_event_with_one_matching_participant_fires_once(): void
    {
        $this->artifact('compteur', $this->trigger('conquered', $this->byController(['unit'], null), null, null));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:compteur', 'compteur'));
        $board->player(0)->base->add($this->instance('p0:a', 'unite'));
        $board->player(0)->base->add($this->instance('p0:c', 'gear'));
        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf-0', ['p0:a', 'p0:c']));

        $corpus = ['unite' => ['unit', 1], 'gear' => ['gear', 1], 'lieu' => ['battlefield', 0]];

        self::assertCount(1, $this->detector($corpus)->detect($board));
    }

    /**
     * **740.1.a — « *another* friendly unit » : la SOURCE ne se compte pas elle-même**
     * (`TriggerListener` `#autre-que-moi`).
     *
     * `Spectral Centaur` et `Vicious Snapjaws` écrivent la phrase, et sans cette ligne elles
     * partiraient sur leur propre mort — ce que « *another* » exclut en toutes lettres.
     */
    public function test_another_excludes_the_source_itself(): void
    {
        $subject = $this->byController(['unit'], null);
        $subject['filter']['filter']['excludes'] = ['role' => 'self'];
        $this->artifact('centaure', $this->trigger('permanent_killed', $subject, null, null));

        foreach ([['p0:centaure', false], ['p0:autre', true]] as [$dead, $expected]) {
            $board = $this->board();
            $board->player(0)->base->add($this->instance('p0:centaure', 'centaure'));
            $board->player(0)->trash->add(new CardInstance($dead, 'unite', 0, 0, ZoneId::Trash));
            $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, $dead));

            self::assertSame(
                $expected,
                $this->detector(['unite' => ['unit', 1], 'centaure' => ['unit', 1]])->detect($board) !== [],
                $dead,
            );
        }
    }

    /**
     * **`is_token` est un prédicat de SUJET lisible** (⚖️ n°2 de la task-80,
     * {@see SubjectCondition::Token}) : une identité (185.1) que rien ne fait tomber, donc elle se
     * lit sur le plateau à l'instant de la détection sans qu'aucune règle ne s'y oppose.
     */
    public function test_an_is_token_condition_separates_a_token_from_a_card(): void
    {
        $subject = $this->byController(['unit'], null);
        $subject['filter']['filter']['namedConditions'] = ['is_token'];
        $this->artifact('guetteur', $this->trigger('card_played', $subject, null, null));

        foreach ([true, false] as $isToken) {
            $board = $this->board();
            $board->player(0)->base->add($this->instance('p0:guetteur', 'guetteur'));
            $board->player(0)->base->add(
                new CardInstance('p0:objet', 'unite', 0, 0, ZoneId::Base, isToken: $isToken),
            );
            $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:objet'));

            self::assertSame(
                $isToken,
                $this->detector(['unite' => ['unit', 1]])->detect($board) !== [],
                $isToken ? 'un token' : 'une carte',
            );
        }
    }

    /**
     * <a id="une-condition-deux-clauses"></a>
     * **383.2.a / 383.3.a.3 — une Condition, DEUX clauses, et il suffit qu'une soit remplie.**
     *
     * ```
     * 383.2.a.  The Condition is the clause with When, At, or the Nth Time.
     * 383.3.a.3 … Ornn, Blacksmith reads "When you play me or when I hold, …" …
     * ```
     *
     * La forme d'`Ornn, Blacksmith` (sfd-058-221) et d'`Ivern, Nurturer` (unl-051-219), montée ici
     * à la main parce que les deux cartes butent **plus bas** que leur déclencheur (sur le
     * « *you may reveal…* » qu'elles enveloppent) : c'est la CONDITION qu'on mesure, pas la carte.
     * `Sett, Brawler` (ogn-164-298) est la même forme et elle, elle entre.
     *
     * Les deux moitiés sont asserties, et c'est le point : avant le schéma CardAst 2.159 la
     * capacité partait sur la première clause **et sur elle seule**, en silence.
     */
    public function test_either_clause_of_one_condition_makes_the_ability_fire(): void
    {
        $this->artifact('ornn', $this->withAlternative(
            $this->trigger('card_played', $this->subject('self', 'any')),
            'held',
            $this->subject('self', 'any'),
        ));

        foreach ([GameEvent::CardPlayed, GameEvent::Held] as $event) {
            $board = $this->board();
            $board->player(0)->base->add($this->instance('p0:ornn', 'ornn'));
            $board->emit(new EmittedEvent($event, 0, 'p0:ornn'));

            self::assertCount(1, $this->detector()->detect($board), $event->value);
        }
    }

    /**
     * **383.1 — « *once for each time its condition is met* » : un fait, UNE fois.**
     *
     * Le cas de `Gentle Gemdragon` (unl-104-219) — « *When you play me OR ANOTHER DRAGON* », deux
     * clauses sur le MÊME événement (⚖️ n°2). Monté ici avec deux clauses que le même fait remplit
     * toutes les deux, ce qu'aucune carte du corpus n'écrit : sommer les comptes ferait partir la
     * capacité deux fois, et le détecteur s'arrête donc à la première qui répond
     * (`RiftboundTriggerDetector` `#une-clause-suffit`).
     */
    public function test_two_clauses_met_by_the_same_fact_fire_the_ability_once(): void
    {
        $this->artifact('gemdragon', $this->withAlternative(
            $this->trigger('card_played', $this->subject('self', 'any')),
            'card_played',
            $this->subject('any', 'any'),
        ));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:gemdragon', 'gemdragon'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:gemdragon'));

        self::assertCount(1, $this->detector()->detect($board), 'règle 383.1 — un fait, une fois');
    }

    /**
     * **La clause GARDÉE n'hérite pas de la circonstance de l'autre** — la forme aggravée de
     * `Teemo, Strategist` (ogn-121-298), « *When I defend OR I'm played FROM [Hidden]* ».
     *
     * Avant le schéma 2.159 le « *from [Hidden]* » de la clause perdue était recollé sur la clause
     * gardée, donc la carte n'aurait **jamais** déclenché en défendant. Ici la première clause n'a
     * aucune circonstance et part sur une simple désignation de défenseur ; ce que la seconde
     * porte reste à elle.
     */
    public function test_a_circumstance_of_one_clause_does_not_harden_the_other(): void
    {
        $this->artifact('teemo', $this->withAlternative(
            $this->trigger('gains_defender_designation', $this->subject('self', 'any')),
            'card_played',
            $this->subject('self', 'any', null, [['kind' => 'turn_owner', 'player' => 'opponent']]),
        ));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:teemo', 'teemo'));
        $board->emit(new EmittedEvent(GameEvent::GainsDefenderDesignation, 0, 'p0:teemo'));

        self::assertCount(1, $this->detector()->detect($board));
    }

    /**
     * Et la contrepartie, sans laquelle la précédente ne prouverait rien : la circonstance de la
     * SECONDE clause est bien appliquée à elle. Le tour est celui du siège 0, donc une clause qui
     * exige le tour de l'adversaire (304) ne part pas — et la première clause n'écoute pas cet
     * événement-là.
     */
    public function test_the_circumstance_of_an_alternative_still_binds_it(): void
    {
        $this->artifact('teemo', $this->withAlternative(
            $this->trigger('gains_defender_designation', $this->subject('self', 'any')),
            'card_played',
            $this->subject('self', 'any', null, [['kind' => 'turn_owner', 'player' => 'opponent']]),
        ));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:teemo', 'teemo'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:teemo'));

        self::assertSame([], $this->detector()->detect($board), 'règle 304 — pas son tour');
    }

    /**
     * **Un refus porte le RANG de la clause qui bute** (`RiftboundEffectCompiler` `#alternatives`).
     *
     * Une carte refusée pour sa seconde clause et une carte refusée pour sa première ne sont pas le
     * même chantier ; un compte qui les confondrait ferait croire qu'une mécanique en débloque deux
     * fois plus.
     *
     * **L'exemple a CHANGÉ avec la task-135**, et c'est ce qu'un exemple mesuré doit faire : la
     * seconde clause de Teemo portait un `origin` (419.1.a), que le moteur lit depuis la 1.51
     * ({@see \App\Plugin\Riftbound\Game\Trigger\TriggerOrigin}). Ce qui reste illisible et que
     * le corpus écrit sur une seconde clause est le `participant` de la 434.1.a.1 — « *When you
     * attach an Equipment **to me*** » —, refusé parce qu'`Attach::perform()` ne crie aucun
     * participant.
     */
    public function test_a_refusal_names_the_rank_of_the_clause_that_blocks(): void
    {
        $this->artifact('teemo', $this->withAlternative(
            $this->trigger('gains_defender_designation', $this->subject('self', 'any')),
            'card_played',
            $this->subject('self', 'any', null, [['kind' => 'participant', 'role' => 'self']]),
        ));

        $compiler = new RiftboundEffectCompiler(
            new RiftboundCardAstReader($this->dir),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            new DeclaredCharacteristics(),
        );

        $compilation = $compiler->compile('teemo');

        self::assertFalse($compilation->isExecutable);
        // task-165 — `participant` se lit sur « *attach … to me* » seul (`#lattache-a-moi`) : ailleurs
        // il garde un refus nommé par sa FORME.
        self::assertSame('alt:0:participant:shape', $compilation->detail);
    }

    /**
     * La seconde clause d'une Condition, sur un noeud de test.
     *
     * @param array<string, mixed> $ability
     * @param array<string, mixed> $subject
     *
     * @return array<string, mixed>
     */
    private function withAlternative(array $ability, string $event, array $subject): array
    {
        $ability['trigger']['alternatives'] = [[
            'events' => [$event],
            'logic' => null,
            'reference' => ['role' => 'controller'],
            'subject' => $subject,
        ]];

        return $ability;
    }

    /**
     * **383.2.a — une déclenchée dont la CONDITION est fausse NE PART PAS** (task-118, ⚖️ n°1).
     *
     * ```
     * 383.2.a.   The Condition is the clause with When, At, or the Nth Time.
     * 383.2.c.1. An ability is only able to trigger while it is active.
     * 141.1.a.1. An object on the board is either at a player's Base or at a Battlefield.
     * ```
     *
     * C'est la forme de `Sona, Harmonious` (ogn-073-298) et de `Vex, Apathetic` (unl-150-219) —
     * « *While I'm at a battlefield, …* ». La condition est posée au même endroit que le statut
     * Empowered et que la Legion, et pour la même raison : ce qui est gardé n'est pas l'événement
     * mais l'**oreille** ({@see \App\Plugin\Riftbound\Service\GameSetup\TriggerListener}
     * `#la-condition`). À la Base, rien ne part — l'item n'est pas posé puis retiré.
     */
    public function test_a_trigger_whose_condition_is_false_does_not_fire(): void
    {
        $this->artifact('sona', $this->conditioned($this->trigger('card_played', $this->subject('any', 'any'))));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:sona', 'sona'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:other'));

        self::assertSame([], $this->detector()->detect($board), 'rule 383.2.a : elle est à la Base');
        self::assertTrue($board->chainIsEmpty(), 'rule 383.3.a.2 : rien à retirer, rien n’a été posé');
    }

    /**
     * **383.2.a — la même capacité, la même carte, à un Battlefield : ça part.**
     *
     * L'écart entre ce test et le précédent EST la condition : rien d'autre ne change.
     */
    public function test_the_same_trigger_fires_once_its_condition_holds(): void
    {
        $this->artifact('sona', $this->conditioned($this->trigger('card_played', $this->subject('any', 'any'))));

        $board = $this->board();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p0:sona', 'sona', 0, 0, ZoneId::Battlefield),
        );
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:other'));

        self::assertCount(1, $this->detector()->detect($board), 'rule 383.2.a : elle est au lieu');
    }

    /**
     * **La condition est lue sur la SOURCE et non sur le siège du fait** (740.1.a, 718.3).
     *
     * Une carte jouée par l'ADVERSAIRE fait partir `Vex` tant que Vex est à un Battlefield : c'est
     * l'objet qui porte la capacité qu'on interroge, jamais celui du fait courant.
     */
    public function test_the_condition_reads_the_source_and_not_the_seat_of_the_fact(): void
    {
        $this->artifact(
            'vex',
            $this->conditioned($this->trigger('card_played', $this->subject('any', 'any'), role: 'opponent')),
        );

        $board = $this->board();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p0:vex', 'vex', 0, 0, ZoneId::Battlefield),
        );
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 1, 'p1:something'));

        self::assertCount(1, $this->detector()->detect($board), 'rule 740.1.a');
    }

    /**
     * La même capacité, sous la condition « *While I'm at a battlefield* » (383.2.a).
     *
     * @param array<string, mixed> $triggered
     *
     * @return array<string, mixed>
     */
    private function conditioned(array $triggered): array
    {
        $triggered['condition'] = [
            'kind' => 'named',
            'conditionId' => 'is_at_battlefield',
            'of' => ['determiner' => 'self', 'reference' => ['role' => 'self']],
        ];

        return $triggered;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-trigger', 'Alice', 'Bo', rngSeed: 7);
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        return $board;
    }

    private function instance(string $instanceId, string $cardId, ZoneId $zone = ZoneId::Base): CardInstance
    {
        return new CardInstance($instanceId, $cardId, 0, 0, $zone);
    }

    /**
     * @param array<string, array{0: string, 1: int}> $corpus  `cardId => [classification, énergie]`
     * @param array<string, array<string, int>>        $printed `cardId => [keywordId => valeur]` — 816.3, la valeur d'un mot-clef REDONDANT n'a aucun lecteur (816.2)
     */
    private function detector(array $corpus = [], array $printed = []): RiftboundTriggerDetector
    {
        return new RiftboundTriggerDetector(
            new RiftboundEffectCompiler(new RiftboundCardAstReader($this->dir), new AmbushPermission(), new LayersResolver(new DeclaredCharacteristics()), new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'), new DeclaredCharacteristics()),
            new RiftboundHandView($this->entityManager($corpus)),
            // 816.3 — le lecteur de la caractéristique, qui n'a rien à lire dans ce montage :
            // `DeclaredCharacteristics` sans entrée n'imprime aucun mot-clef, donc aucun
            // `[Temporary]` n'est synthétisé et ces cas mesurent ce qu'ils mesuraient.
            new KeywordsResolver(new DeclaredCharacteristics(keywordsByCardId: $printed)),
            // 390.2 — ce que le détecteur lit d'une capacité RETARDÉE dont le sujet est une
            // population (355.9.b). Aucun cas de ce fichier n'en pose, donc il n'a rien à imprimer.
            new DeclaredCharacteristics(),
        );
    }

    /**
     * Un `EntityManagerInterface` qui rend le corpus demandé et rien d'autre.
     *
     * **Le corpus est une donnée du test et non de la base**, ce qui garde ce fichier sans base de
     * données : le détecteur ne consulte l'entité que pour un sujet **filtré**, et seulement pour
     * deux lectures — la classification et le coût imprimé.
     *
     * @param array<string, array{0: string, 1: int}> $corpus
     */
    private function entityManager(array $corpus): EntityManagerInterface
    {
        $cards = [];
        foreach ($corpus as $originId => [$type, $energy]) {
            $card = (new CardRiftbound())->setEnergy($energy);
            $card->setOriginId((string) $originId);
            $card->setName((string) $originId);
            $card->addClassification((new Classification())->setOriginId($type));
            $cards[] = $card;
        }

        // Des `stub` et non des `mock` : rien n'est *attendu* de ces deux objets, ils rendent une
        // donnée. PHPUnit 12 le signale, et il a raison — un mock sans attente est un stub qui
        // s'ignore.
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findBy')->willReturn($cards);

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        return $entityManager;
    }

    /**
     * @param array<string, mixed> $subject
     */
    private function artifact(string $cardId, array $subject): void
    {
        file_put_contents(
            $this->dir . '/' . $cardId . '.json',
            (string) json_encode(['schemaVersion' => '2.150', 'cardId' => $cardId, 'abilities' => [$subject]]),
        );
    }

    /**
     * Le MÊME artefact, la capacité rangée dans la seconde liste (136, schéma CardAst 2.151).
     *
     * `abilities` reste **vide** et c'est ce qui rend les tests lisibles : ce qui écoute ne peut
     * venir que de la section 136, donc aucune assertion n'a besoin de dire laquelle.
     *
     * @param array<string, mixed> $subject
     */
    private function effectTextArtifact(string $cardId, array $subject): void
    {
        file_put_contents(
            $this->dir . '/' . $cardId . '.json',
            (string) json_encode([
                'schemaVersion' => '2.151',
                'cardId' => $cardId,
                'abilities' => [],
                'effectTextAbilities' => [$subject],
            ]),
        );
    }

    /**
     * Un sujet **non filtré** : les deux axes de `TriggerSubject`, et rien d'autre.
     *
     * @return array<string, mixed>
     */
    /**
     * Un plateau à deux Battlefields où `Volibear` occupe `$mine` et l'unité qui bouge `$where` —
     * le montage minimal des trois réponses de `#other_battlefield`.
     */
    private function onTwoBattlefields(string $mine, string $where): Boardgame
    {
        $board = $this->board();
        $board->setBattlefields([
            new Battlefield($this->instance('bf:0', 'lieu', ZoneId::Battlefield)),
            new Battlefield($this->instance('bf:1', 'lieu', ZoneId::Battlefield)),
        ]);
        $board->battlefieldAt((int) substr($mine, -1))->units
            ->add($this->instance('p0:voli', 'voli', ZoneId::Battlefield));
        $board->battlefieldAt((int) substr($where, -1))->units
            ->add($this->instance('p1:qui', 'qui', ZoneId::Battlefield));
        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p1:qui'));

        return $board;
    }

    /**
     * @param list<array<string, mixed>> $restrictions
     *
     * @return array<string, mixed>
     */
    private function subject(
        string $object,
        string $location,
        ?string $direction = null,
        array $restrictions = [],
    ): array {
        return [
            'object' => $object,
            'filter' => null,
            'location' => $location,
            'direction' => $direction,
            'restrictions' => $restrictions,
        ];
    }

    /**
     * @param array<string, mixed> $subject
     *
     * @return array<string, mixed>
     */
    private function trigger(
        string $event,
        array $subject,
        ?int $ordinal = null,
        ?string $role = 'controller',
    ): array {
        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => [$event],
                'logic' => null,
                // `null` demande la forme SANS rôle de la task-80 : une `TargetPhrase` qui redit le
                // sujet (`RiftboundEffectCompiler` `#reference-redit-le-sujet`), l'acteur étant
                // l'objet lui-même (383.4.a).
                'reference' => $role !== null ? ['role' => $role] : [
                    'bindingId' => 'trigger_subject',
                    'determiner' => 'a',
                    'quantity' => null,
                    'zone' => null,
                    'reference' => null,
                    'filter' => $subject['filter']['filter'] ?? null,
                ],
                'subject' => $subject,
                // 383.1 — « *the [Nth] time … each turn* », vide partout sauf pour les cas de
                // `#la-nieme-fois`. `null` y dit « la capacité part à chaque fois ».
                'filters' => $ordinal === null ? [] : [[
                    'kind' => 'ordinal_occurrence',
                    'ordinal' => $ordinal,
                    'scope' => 'this_turn',
                    'eventId' => null,
                    'phase' => null,
                ]],
            ],
            'condition' => null,
            'effect' => [
                'kind' => 'action',
                'effectId' => 'draw',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'target' => null,
                'source' => null,
                'fromZone' => null,
                'toZone' => null,
                'resource' => null,
                'domain' => null,
                'attribute' => null,
                'attributeB' => null,
                'enterExhausted' => null,
                'ignoresCost' => null,
                'costReduction' => null,
                '_unparsedContext' => [],
            ],
        ];
    }

    /**
     * @param list<string> $cardTypeIds
     *
     * @return array<string, mixed>
     */
    /**
     * Un sujet filtré par **classification et contrôleur** (740.1.a) — la forme de la task-80, sans
     * comparaison de coût.
     *
     * @param list<string> $cardTypeIds
     *
     * @return array<string, mixed>
     */
    private function byController(array $cardTypeIds, ?string $controller): array
    {
        return [
            'object' => 'filtered',
            'filter' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'zone' => null,
                'reference' => null,
                'filter' => [
                    'cardTypeIds' => $cardTypeIds,
                    'controller' => $controller,
                    'statComparisons' => [],
                ],
            ],
            'location' => 'any',
        ];
    }

    /**
     * <a id="blade-dancer"></a>
     * **355.8 — « *When you choose a friendly unit, …* » part sur le cri de la finalisation**
     * (task-87, `Blade Dancer` sfd-246-221 / sfd-195-221).
     *
     * L'objet CHOISI est la source du fait (`GameEvent::Chosen` `#un-cri-par-cible`), donc un sujet
     * `filtered` le lit comme il lit une mort — le filtre `controller: friendly` étant résolu
     * relativement à la source (740.1.a). Le miroir vaut autant : une unité **ennemie** choisie ne
     * la fait pas partir, sans quoi la carte promettrait plus que son texte.
     */
    public function test_choosing_a_friendly_unit_fires_and_an_enemy_one_does_not(): void
    {
        $this->artifact('danseuse', $this->trigger('chosen', $this->byController(['unit'], 'friendly'), null, null));

        foreach ([[0, true], [1, false]] as [$owner, $expected]) {
            $board = $this->board();
            $board->player(0)->base->add($this->instance('p0:danseuse', 'danseuse'));
            $board->player($owner)->base->add(new CardInstance('cible', 'unite', $owner, $owner, ZoneId::Base));
            // Le siège est celui qui CHOISIT — le contrôleur de l'item —, l'objet est la cible.
            $board->emit(new EmittedEvent(GameEvent::Chosen, 0, 'cible'));

            self::assertSame(
                $expected,
                $this->detector(['unite' => ['unit', 1]])->detect($board) !== [],
                'contrôleur ' . $owner,
            );
        }
    }

    /**
     * **« *When you choose … me* » (383.4.a) lit le MÊME cri par son autre bout** — `Irelia,
     * Fervent` (sfd-057-221 et ses quatre jumelles), les cinq cartes que la task-87 a fait entrer.
     *
     * Elles écrivent `chosen | unit_readied` en `logic: or` : les deux moitiés ont désormais un
     * émetteur, donc rien ne les refuse plus. Ce test tient la moitié neuve — un `chosen` qui vise
     * une AUTRE unité ne la fait pas partir, ce que `subject.object: self` exige.
     */
    public function test_being_chosen_fires_a_self_subject_and_another_object_does_not(): void
    {
        $this->artifact('irelia', $this->trigger('chosen', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:irelia', 'irelia'));

        $board->emit(new EmittedEvent(GameEvent::Chosen, 0, 'p0:autre'));
        self::assertSame([], $this->detector()->detect($board), 'rule 383.4.a');

        $board->emit(new EmittedEvent(GameEvent::Chosen, 0, 'p0:irelia'));

        self::assertCount(1, $this->detector()->detect($board), 'rule 355.8');
    }

    /**
     * @param list<string> $cardTypeIds
     *
     * @return array<string, mixed>
     */
    private function filtered(array $cardTypeIds, int $energyFloor): array
    {
        return [
            'object' => 'filtered',
            'filter' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'zone' => null,
                'reference' => null,
                'filter' => [
                    'cardTypeIds' => $cardTypeIds,
                    'statComparisons' => [[
                        'kind' => 'comparison',
                        'operator' => 'greater_than_or_equal',
                        'left' => [
                            'kind' => 'stat_ref',
                            'stat' => 'energy_cost',
                            'of' => ['reference' => ['role' => 'filtered_object']],
                            'aggregation' => null,
                        ],
                        'right' => ['kind' => 'constant', 'amount' => $energyFloor],
                    ]],
                ],
            ],
            'location' => 'any',
        ];
    }
}
