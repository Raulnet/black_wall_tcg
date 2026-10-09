<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Stun;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction;
use App\Plugin\Riftbound\Game\Layers\CopyOf;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBattlefieldView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-181 — UNL, rangs 53 à 82** : chaque texte par la règle qu'il ouvre, à l'étage de la
 * COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond).
 */
final class UnleashedRanksFiftyThreeToEightyTwoTest extends KernelTestCase
{
    private const SCUTTLE_CRAB = 'unl-053-219';

    private const VEX = 'unl-055-219';

    private const DIANA = 'unl-079-219';

    private const LILLIA = 'unl-082-219';

    private const TRICKSY_TENTACLES = 'unl-054-219';

    private const FATE_WEAVER = 'unl-064-219';

    private const CRESCENT_STRIKE = 'unl-072-219';

    private const SPRITE_FOUNTAIN = 'unl-078-219';

    private const HWEI = 'unl-080-219';

    private const KEEPER_OF_MASKS = 'unl-081-219';

    private const MIRROR_IMAGE = 'unl-200-219';

    private const DECEIVER = 'unl-199-219';

    /** `Patched Porobot` — une unité ET un gear (`#selon-le-type`). */
    private const PATCHED_POROBOT = 'ven-058-166';

    /** `Disintegrate` — un sort. */
    private const A_SPELL = 'ogn-005-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** Les dix textes du dossier qui entrent par T1 (et leurs réimpressions). */
    public function test_the_first_slice_compiles(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::SCUTTLE_CRAB, self::VEX, 'unl-055a-219', self::DIANA, 'unl-079a-219', self::LILLIA, 'unl-082a-219'] as $card) {
            $compiled = $this->compiler()->compile($card);
            self::assertTrue($compiled->isExecutable, $card . ' : ' . $compiled->refusal?->value . ' ' . $compiled->detail);
        }
    }

    /** 423.1 / 383.4.a — le Stun NOTE où il est arrivé, et une Base aussi (la borne est sur l'écoute). */
    public function test_a_stun_notes_the_location_it_happened_at(): void
    {
        $board = $this->board();
        $enemy = $this->unitAt($board, 'p1:enemy', 1, 1);

        $this->service(Stun::class)->perform($board, 0, $enemy);
        $events = $board->drainEvents();

        self::assertCount(1, $events);
        self::assertSame('battlefield:1', $events[0]->facts->at(), 'rule 383.4.a : le lieu du fait');
        self::assertSame('battlefield:1', EventFacts::fromArray($events[0]->facts->jsonSerialize())->at(), 'schéma 1.79 : relu');
    }

    /** 420.2.a / 383.4.a — « *When you [Stun] an enemy unit AT A BATTLEFIELD* » : la Base n'entend pas. */
    public function test_vex_hears_a_stun_at_a_battlefield_only(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([true, false] as $atABattlefield) {
            $board = $this->board();
            $this->atBase($board, 'p0:vex', self::VEX, 0);
            $enemy = $atABattlefield
                ? $this->unitAt($board, 'p1:enemy', 1, 1)
                : $this->atBase($board, 'p1:enemy', self::VANILLA, 1);

            $this->service(Stun::class)->perform($board, 0, $enemy);
            self::assertSame($atABattlefield ? 1 : 0, $this->triggered($board, 'p0:vex'), $atABattlefield ? 'rule 383.1' : 'rule 420.2.a : en Base');
        }
    }

    /** 383.4.a — « *move me to THAT battlefield* » : le lieu NOTÉ, même quand l'unité étourdie a péri. */
    public function test_vex_moves_to_the_battlefield_where_the_stun_happened(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::VEX, 2)->effect;
        self::assertNotNull($effect);
        self::assertSame(ExecutableEffect::Move, $effect->steps[0]->effect);
        self::assertTrue($effect->steps[0]->isOptional(), 'rule 383.3.a.3 : « you may »');

        $board = $this->board();
        $vex = $this->atBase($board, 'p0:vex', self::VEX, 0);
        $facts = EventFacts::none()->with(EventFact::At, 'battlefield:1');

        // L'unité étourdie n'est plus sur le Board : la Location vient du fait, pas du plateau.
        self::assertSame(0, $this->executor()->execute($board, 0, $effect, [], 0, 'p0:vex', $facts, new EventIdentity(0, 'p1:gone')));
        $this->executor()->performOptionalStep($board, 0, $effect, 0, [], 'p0:vex', new EventIdentity(0, 'p1:gone'), $facts);

        self::assertSame('battlefield:1', $board->locationOf($vex->instanceId), 'rule 383.4.a');
    }

    /** 197 / 420.1 — « *When I move from a location* » : tout Move, Base comprise. */
    public function test_lillia_hears_every_move_of_her_own(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['battlefield:0', 'base:0'] as $from) {
            $board = $this->board();
            $this->unitAt($board, 'p0:lillia', 0, 1, self::LILLIA);
            $board->emit(new EmittedEvent(
                GameEvent::MoveCompleted,
                0,
                'p0:lillia',
                facts: EventFacts::none()->with(EventFact::MovedFrom, $from),
            ));

            self::assertSame(1, $this->triggered($board, 'p0:lillia'), 'rule 197 : depuis ' . $from);
        }
    }

    /** 420.1 / 187.2 — « *play a 3 [M] Sprite … THERE* » : la Location quittée, Base comprise. */
    public function test_lillia_plays_a_sprite_where_she_moved_from(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::LILLIA, 1)->effect;
        self::assertNotNull($effect);
        self::assertSame(true, $effect->steps[0]->token?->atTheMoveOrigin);

        foreach (['battlefield:0' => 'battlefield:0', 'base:0' => 'base:0'] as $from => $expected) {
            $board = $this->board();
            $this->unitAt($board, 'p0:lillia', 0, 1, self::LILLIA);
            $facts = EventFacts::none()->with(EventFact::MovedFrom, $from);

            $this->executor()->execute($board, 0, $effect, [], 0, 'p0:lillia', $facts);
            $sprites = array_values(array_filter(
                $this->onTheBoard($board),
                static fn (CardInstance $card): bool => $card->instanceId !== 'p0:lillia' && $card->controllerIndex() === 0,
            ));

            self::assertCount(1, $sprites, 'rule 187.2');
            self::assertSame($expected, $board->locationOf($sprites[0]->instanceId), 'rule 420.1 : « there »');
        }

        $board = $this->board();
        $this->executor()->execute($board, 0, $effect, [], 0, 'p0:lillia');
        self::assertSame([], array_filter($this->onTheBoard($board), static fn (CardInstance $c): bool => $c->controllerIndex() === 0), 'rule 359.3.e.6 : aucune origine notée');
    }

    /** Les cinq textes de T2. */
    public function test_the_second_slice_compiles(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::TRICKSY_TENTACLES, self::FATE_WEAVER, self::CRESCENT_STRIKE, self::SPRITE_FOUNTAIN, self::HWEI] as $card) {
            $compiled = $this->compiler()->compile($card);
            self::assertTrue($compiled->isExecutable, $card . ' : ' . $compiled->refusal?->value . ' ' . $compiled->detail);
        }
    }

    /** 355.13 / 355.11 / 740 — « *any number of ENEMY units with the same controller and a total Might of 8 or less* ». */
    public function test_tricksy_tentacles_designates_an_enemy_group_of_one_controller(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::TRICKSY_TENTACLES)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertSame('enemy', $requirement->controller?->value, 'la grammaire garde « enemy » sur le groupe');
        self::assertTrue($requirement->sameController, 'rule 355.11 : « with the same controller »');
        self::assertSame(8, $requirement->totalMightAtMost, 'rule 355.11 : la somme du groupe');
        self::assertTrue($effect->steps[0]->choosesLocation, 'rule 449.1 : « to a single location »');

        $board = $this->board();
        $this->unitAt($board, 'p1:a', 1, 0);
        $this->unitAt($board, 'p1:b', 1, 1);
        $this->unitAt($board, 'p0:c', 0, 1);
        self::assertTrue($this->executor()->groupStillHolds($board, $requirement, ['p1:a', 'p1:b']));
        self::assertFalse($this->executor()->groupStillHolds($board, $requirement, ['p1:a', 'p0:c']), 'rule 355.11.b : deux contrôleurs');
    }

    /** 206 / 355.9.b — « *a spell with Energy cost [4] or more* » : le plancher du coût imprimé. */
    public function test_fate_weaver_takes_only_a_spell_costing_four_or_more(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::FATE_WEAVER, 0)->effect;
        self::assertNotNull($effect);
        $among = $effect->steps[0]->amongRequirement;
        self::assertNotNull($among);
        self::assertSame(['spell'], $among->cardTypeIds);
        self::assertFalse($among->admitsPrintedCost(3, null), 'rule 206 : 3 < 4');
        self::assertTrue($among->admitsPrintedCost(4, null), 'rule 206 : « or more »');
        self::assertTrue($among->admitsPrintedCost(7, 1));
        self::assertSame(ExecutableEffect::Recycle, $effect->steps[1]->effect, 'rule 416.5 : le reste');
    }

    /** 355.9.a / 417 — « *Deal 4 to that unit and 1 to each other enemy unit there* ». */
    public function test_crescent_strike_deals_four_then_one_to_each_other_enemy_there(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::CRESCENT_STRIKE)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $chosen = $this->unitAt($board, 'p1:a', 1, 1);
        $other = $this->unitAt($board, 'p1:b', 1, 1);
        $elsewhere = $this->unitAt($board, 'p1:c', 1, 0);
        $friend = $this->unitAt($board, 'p0:d', 0, 1);

        $this->executor()->execute($board, 0, $effect, [0 => 'bf:1', 1 => 'p1:a'], 0, 'p0:crescent');

        self::assertSame(
            [4, 1, 0, 0],
            [$chosen->damage(), $other->damage(), $elsewhere->damage(), $friend->damage()],
            'rules 355.9.a / 417 : deux Deals, un seul lieu',
        );
    }

    /** 383.4.a — « *[Deathknell] Repeat this gear's play effect* » : l'effet de la Play Effect, par son rang. */
    public function test_sprite_fountain_repeats_its_play_effect(): void
    {
        $this->skipWithoutArtifacts();

        $play = $this->compiler()->compileAbility(self::SPRITE_FOUNTAIN, 1)->effect;
        $deathknell = $this->compiler()->compileAbility(self::SPRITE_FOUNTAIN, 2)->effect;
        self::assertNotNull($play);
        self::assertNotNull($deathknell);
        self::assertEquals($play->steps, $deathknell->steps, 'rule 383.4.a : le même effet, pas un second jeton en dur');
        self::assertSame(ExecutableEffect::CreateObject, $deathknell->steps[0]->effect);
    }

    /** 387.1.b / 388.1 — la branche par le TYPE de la carte défaussée, et les deux pour une carte à deux types. */
    public function test_hwei_branches_on_the_discarded_card_type(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::HWEI, 0)->effect;
        self::assertNotNull($effect);
        $reflexive = $effect->steps[2]->effect;
        self::assertInstanceOf(ReflexiveTriggerInstruction::class, $reflexive);
        self::assertSame(1, $reflexive->discardedAtStep, 'rule 387.1.b : la défausse du rang 1');
        self::assertSame(ExecutableEffect::Discard, $effect->steps[1]->effect);

        foreach ([self::A_SPELL => [0], self::PATCHED_POROBOT => [1, 2], self::VANILLA => [2]] as $discarded => $branches) {
            $board = $this->board();
            $this->unitAt($board, 'p0:hwei', 0, 0, self::HWEI);
            $board->player(0)->trash->add(new CardInstance('p0:discarded', $discarded, 0, 0, ZoneId::Trash));
            $item = new ChainItem('p0:hwei', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
            $item->choose(ChainItem::DISCARDED_PREFIX . ':1:p0:discarded', 'p0:discarded');
            $board->pushChainItem($item);

            $this->executor()->execute($board, 0, $effect, [], 2, 'p0:hwei');

            $created = array_values(array_filter(
                $board->chain()->items(),
                static fn (ChainItem $candidate): bool => $candidate !== $item,
            ));
            self::assertSame(
                $branches,
                array_map(static fn (ChainItem $branch): ?int => $branch->reflexiveBranch, $created),
                'rule 387.1.b : ' . $discarded,
            );
        }

        $branch = $this->compiler()->compileAbility(self::HWEI, 0);
        self::assertTrue($branch->isExecutable);
    }

    /** 422.1.a (schéma 1.79) — la carte notée se relit, et une valeur qui ne la nomme pas fait lever. */
    public function test_a_discarded_card_note_survives_a_reread(): void
    {
        $item = new ChainItem('p0:hwei', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
        $item->choose(ChainItem::DISCARDED_PREFIX . ':1:p0:x', 'p0:x');
        $payload = $item->jsonSerialize();

        self::assertSame(['p0:x'], ChainItem::fromArray($payload)->discardedAt(1));
        self::assertSame([], ChainItem::fromArray($payload)->discardedAt(0));

        $payload['choices'][ChainItem::DISCARDED_PREFIX . ':1:p0:y'] = 3;
        $this->expectException(\UnexpectedValueException::class);
        ChainItem::fromArray($payload);
    }

    /**
     * ⚖️ n°1 en A — `Keeper of Masks` entre ; `Mirror Image` est entrée à la task-186, `Deceiver` à la task-208.
     */
    public function test_the_copy_slice_compiles_keeper_and_names_what_the_two_others_lack(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::KEEPER_OF_MASKS)->isExecutable);

        // task-186 — `Mirror Image` entre : « *a copy of THAT unit* » lit le rang lié (`CopyInstruction`
        // `#une-autre-source`), et sa grammaire pose la copie et le `[Temporary]` sur le token.
        self::assertTrue($this->compiler()->compile(self::MIRROR_IMAGE)->isExecutable);

        // task-208 — `Deceiver` entre : le coût composé est le coût de base (383.3.b), la source de copie une désignation
        // (`RiftboundEffectCompiler` `#la-source-est-une-designation`), « there » le Battlefield du fait.
        self::assertTrue($this->compiler()->compile(self::DECEIVER)->isExecutable);
    }

    /**
     * 187.6 / 477.1.b — deux Reflection « *here* », devenues copies : le nom, les types, les tags et le
     * texte de la source (son `[Temporary]` compris), leur Might à elles (0, 477.1.b.1.a), et aucune
     * Play Effect qui reparte (la copie n'est pas jouée).
     */
    public function test_keeper_of_masks_plays_two_reflections_that_become_copies(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::KEEPER_OF_MASKS, 2)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $this->unitAt($board, 'p0:keeper', 0, 1, self::KEEPER_OF_MASKS);
        $board->drainEvents();

        $this->executor()->execute($board, 0, $effect, [], 0, 'p0:keeper');

        $copies = array_values(array_filter(
            $board->battlefieldAt(1)->units->cards(),
            static fn (CardInstance $card): bool => $card->instanceId !== 'p0:keeper',
        ));
        self::assertCount(2, $copies, 'rule 187.6 : deux Reflection, « here »');

        $printed = $this->service(PrintedCharacteristics::class);
        $keeper = $board->findCard('p0:keeper');
        self::assertNotNull($keeper);

        foreach ($copies as $copy) {
            self::assertTrue($copy->isToken, 'rule 185.1.a : toujours un token');
            self::assertSame(self::KEEPER_OF_MASKS, $copy->cardId, 'rule 477.1.b.1.a : les traits copiables');
            self::assertNotNull($copy->copyOf);
            self::assertSame(0, $printed->mightOf($copy), 'rule 477.1.b.1.a : la Might ne se copie pas (187.6)');
            self::assertSame(0, $this->service(LayersResolver::class)->of($board, $copy));
            self::assertSame($printed->cardTypesOf($keeper), $printed->cardTypesOf($copy));
            self::assertSame($printed->tagsOf($keeper), $printed->tagsOf($copy));
            self::assertTrue(
                $this->service(KeywordsResolver::class)->has($board, $copy, TriggeredKeyword::Temporary),
                'rule 477.1.b.1.a : le Rules Text, [Temporary] compris',
            );
        }

        self::assertSame([], array_filter(
            $board->drainEvents(),
            static fn (EmittedEvent $event): bool => $event->event === GameEvent::CardPlayed,
        ), 'rule 383.4.a : une copie n’est pas jouée, sa Play Effect ne repart pas');
    }

    /** 477.1.b.1.b — une copie de copie copie les traits REÇUS et garde ce que l'objet était. */
    public function test_a_copy_remembers_what_it_was_and_survives_a_reread(): void
    {
        $token = new CardInstance('t1:token:reflection:unit:0', 'token:reflection:unit:0', 0, 0, ZoneId::Battlefield, isToken: true);
        $copy = $token->becomingACopyOf(self::KEEPER_OF_MASKS, 0);
        $again = $copy->becomingACopyOf(self::VANILLA, 5);

        self::assertSame(['token:reflection:unit:0', 0], [$copy->copyOf?->ownCardId, $copy->copyOf?->ownMight]);
        self::assertSame(['token:reflection:unit:0', 0], [$again->copyOf?->ownCardId, $again->copyOf?->ownMight], 'rule 477.1.b.1.b');
        self::assertSame(self::VANILLA, $again->cardId);

        $payload = $copy->jsonSerialize();
        $reread = CardInstance::fromArray($payload);
        self::assertSame(self::KEEPER_OF_MASKS, $reread->cardId);
        self::assertEquals(new CopyOf('token:reflection:unit:0', 0), $reread->copyOf, 'schéma 1.79');
        self::assertArrayNotHasKey('copyOf', $token->jsonSerialize(), 'ABSENTE quand rien n’est copié');

        $payload['copyOf'] = ['ownMight' => 0];
        $this->expectException(\InvalidArgumentException::class);
        CardInstance::fromArray($payload);
    }

    /** 383.3.a / 383.3.b — « *you may pay [1]* » en tête : le coût de BASE, et la suite est l'effet. */
    public function test_diana_pays_at_finalization_and_resolves_predict_then_reveal(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compileAbility(self::DIANA, 0);
        self::assertTrue($compiled->isExecutable);
        self::assertNotNull($compiled->optionalBaseCost, 'rule 383.3.b : le coût qui suit le « you may » de tête');
        self::assertNotNull($compiled->effect);
        self::assertSame(
            [ExecutableEffect::Predict, ExecutableEffect::Reveal],
            [$compiled->effect->steps[0]->effect, $compiled->effect->steps[1]->effect],
            'rule 383.3.a : le « If you do » devient l’effet',
        );
    }

    /** 341 / 359.3.f.1 — « *When a showdown begins HERE* » : n'importe quel siège, à SON lieu seulement. */
    public function test_diana_hears_a_showdown_at_her_location_whoever_contests(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([[0, 0, 1], [1, 0, 1], [0, 1, 0]] as [$contester, $at, $expected]) {
            $board = $this->board();
            $this->unitAt($board, 'p0:diana', 0, 0, self::DIANA);
            // 344 — la source est le carton du Battlefield, les unités présentes en sont les
            // participants (`CombatProcess::open()`).
            $present = array_map(static fn (CardInstance $unit): string => $unit->instanceId, $board->battlefieldAt($at)->units->cards());
            $board->emit(new EmittedEvent(GameEvent::ShowdownStarted, $contester, 'bf:' . $at, $present));

            self::assertSame($expected, $this->triggered($board, 'p0:diana'), sprintf('rule 359.3.f.1 : siège %d au lieu %d', $contester, $at));
        }
    }

    /** 128.4 / 129.4 — « *You can look at their facedown cards this turn* » : la carte cachée se lit. */
    public function test_scuttle_crab_lets_its_controller_read_the_facedown_cards(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::SCUTTLE_CRAB, 1)->effect;
        self::assertNotNull($effect);
        $rank = null;
        foreach ($effect->steps as $index => $step) {
            if ($step->effect instanceof DelayedInstruction && $step->effect->looksAtFacedownCards) {
                $rank = $index;
            }
        }
        self::assertNotNull($rank, 'rule 128.4 : une permission de lecture pour le tour');

        $board = $this->board();
        $board->battlefieldAt(1)->setController(1);
        $hidden = new CardInstance('p1:hidden', self::VANILLA, 1, 1, ZoneId::FacedownZone);
        $board->battlefieldAt(1)->facedownZone->add($hidden);
        $view = $this->service(RiftboundBattlefieldView::class);

        self::assertArrayNotHasKey('cards', $view->of($board, 0)[1]['facedown'], 'rule 129.4 : Private');

        $this->executor()->execute($board, 0, $effect, [], $rank, 'p0:crab');

        self::assertSame(['p1:hidden'], array_column($view->of($board, 0)[1]['facedown']['cards'], 'instanceId'), 'rule 128.4');
        self::assertArrayNotHasKey('cards', $view->of($board, null)[1]['facedown'], 'un spectateur n’a aucune permission');
    }

    /** 383.3.d — posés ou en attente d'un ordre ou d'une décision, ils sont comptés ensemble. */
    private function triggered(Boardgame $board, string $instanceId): int
    {
        $placed = array_filter(
            $this->service(RiftboundTriggerDetector::class)->detect($board),
            static fn (array $trigger): bool => $trigger['instanceId'] === $instanceId,
        );
        $waiting = array_filter(
            $board->pendingTriggers()->triggers,
            static fn ($trigger): bool => $trigger->instanceId === $instanceId,
        );

        return count($placed) + count($waiting);
    }

    /** @return list<CardInstance> */
    private function onTheBoard(Boardgame $board): array
    {
        $cards = [];
        foreach ([0, 1] as $seat) {
            $cards = [...$cards, ...$board->player($seat)->base->cards()];
        }
        foreach ($board->battlefields() as $battlefield) {
            $cards = [...$cards, ...$battlefield->units->cards()];
        }

        return $cards;
    }

    private function atBase(Boardgame $board, string $instanceId, string $cardId, int $controller): CardInstance
    {
        $unit = new CardInstance($instanceId, $cardId, $controller, $controller, ZoneId::Base);
        $board->player($controller)->base->add($unit);

        return $unit;
    }

    private function unitAt(
        Boardgame $board,
        string $instanceId,
        int $controller,
        int $battlefield,
        string $cardId = self::VANILLA,
    ): CardInstance {
        $unit = new CardInstance($instanceId, $cardId, $controller, $controller, ZoneId::Battlefield);
        $board->battlefieldAt($battlefield)->units->add($unit);

        return $unit;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-181', 'Alice', 'Bo', rngSeed: 181, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        for ($i = 0; $i < 10; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck:' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::VEX) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
