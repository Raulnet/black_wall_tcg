<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Decision\Replacement\AppliesTokenCopiesPolicy;
use App\Plugin\Riftbound\Game\Decision\Replacement\TokenCopiesView;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementQuestion;
use App\Plugin\Riftbound\Game\Replacement\ReplacementSite;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundReplacementChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-209 — `Zilean, Time Mage` et `Iascylla`** : la seconde sorte de question de Replacement, au site de création
 * d'un jeton (370.1.c, 371.1, 371.2.a, 371.2.b), et l'identité d'une capacité retardée qui s'arrête en résolution
 * (391.2, 393, 383.3.a.3, 359.3.f.3.b). Ces parties scénarisées tiennent lieu de mesure pour ce qu'aucune liste ne
 * joue (`docs/tasks/task-209-*.md`).
 */
final class ZileanAndIascyllaTest extends KernelTestCase
{
    private const ZILEAN = 'unl-086-219';

    private const IASCYLLA = 'unl-050-219';

    /** `Mega-Mech` — une unité sans texte. */
    private const VANILLA = 'ogn-088-298';

    /** `Production Surge` — « *Play a 3 [M] Mech unit token to your base. Draw 1.* » */
    private const SURGE = 'sfd-076-221';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 370.1.b / 371 — la forme lue : un jeton de plus, une fois par tour, la source à un Battlefield. */
    public function test_zilean_compiles_and_reads_its_token_copy_replacement(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->service(RiftboundEffectCompiler::class)->compile(self::ZILEAN);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);

        $replacements = $this->service(PrintedCharacteristics::class)->tokenCopyReplacements(self::ZILEAN);
        self::assertCount(1, $replacements);
        self::assertSame(1, $replacements[0]->additionalCopies, '« and an additional copy of it »');
        self::assertSame(1, $replacements[0]->usesPerTurn, 'rule 371.1 : « once each turn »');
        self::assertTrue($replacements[0]->requiresSourceAtBattlefield, '« while I’m at a battlefield »');
    }

    /**
     * 370.1.c / 371.2.a — un jeton joué sous Zilean à un Battlefield : le pas S'ARRÊTE, la question est posée au
     * contrôleur de Zilean, « oui » rejoue le pas → DEUX jetons ; la seconde création du tour → UN, sans question.
     */
    public function test_a_token_played_under_zilean_becomes_two_then_the_second_of_the_turn_stays_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefields()[0]->units->add(new CardInstance('p0:zilean', self::ZILEAN, 0, 0, ZoneId::Battlefield));

        $board = $this->castSurgeAndAnswer($board, 'accept');
        self::assertCount(2, $this->mechsAtBase($board), 'rule 370.1.b : le jeton et une copie');
        self::assertSame(1, $board->turnLedger()->abilityUses('p0:zilean', 0), 'rule 371.1 : l’application est comptée');
        self::assertNull($board->replacementChoices()->question());

        // La seconde création du tour : la limite est atteinte (371.1), aucune question.
        $this->castSurge($board, 'p0:surge2');
        self::assertCount(3, $this->mechsAtBase($board), 'rule 371.1 : « once each turn »');
    }

    /** 371.2.b — décliner pose un jeton seul et n'use pas la limite : la création suivante redemande. */
    public function test_declining_plays_one_token_and_keeps_the_replacement_for_a_later_token(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefields()[0]->units->add(new CardInstance('p0:zilean', self::ZILEAN, 0, 0, ZoneId::Battlefield));

        $board = $this->castSurgeAndAnswer($board, 'decline');
        self::assertCount(1, $this->mechsAtBase($board), 'rule 371.2.b : le jeton seul');
        self::assertSame(0, $board->turnLedger()->abilityUses('p0:zilean', 0), 'rule 371.2.b : « it has not been applied »');

        $board = $this->castSurgeAndAnswer($board, 'accept', 'p0:surge2');
        self::assertCount(3, $this->mechsAtBase($board), 'rule 371.2.b : appliqué à une création suivante');
    }

    /** « *while I'm at a battlefield* » — Zilean à la Base : un jeton, aucune question. */
    public function test_zilean_at_base_replaces_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:zilean', self::ZILEAN, 0, 0, ZoneId::Base));

        $this->castSurge($board, 'p0:surge');
        self::assertCount(1, $this->mechsAtBase($board));
        self::assertNull($board->replacementChoices()->question());
    }

    /**
     * ADR 0065 — la politique CPU nommée accepte (un aveu) ; la question se relit telle quelle en 1.94, et une
     * question 1.93 (sans `site`) se relit comme une mort.
     */
    public function test_the_cpu_policy_applies_and_the_question_reads_back(): void
    {
        $policy = new AppliesTokenCopiesPolicy();
        self::assertSame('applies_token_copies', $policy->name());
        self::assertSame('replace:accept:t0:x', $policy->choose(new TokenCopiesView(0, 't0:x', 'p0:z', 'replace:accept:t0:x', 'replace:decline:t0:x')));

        $question = new ReplacementQuestion('t0:x', 0, site: ReplacementSite::TokenCreation, sourceInstanceId: 'p0:z');
        self::assertSame($question->jsonSerialize(), ReplacementQuestion::fromArray($question->jsonSerialize(), 2)->jsonSerialize());

        $old = ReplacementQuestion::fromArray(['instanceId' => 'p1:a', 'seatIndex' => 1], 2);
        self::assertSame(ReplacementSite::Death, $old->site, 'schéma 1.93 : toute question portait sur une mort');
        self::assertArrayNotHasKey('site', $old->jsonSerialize());
    }

    /**
     * 391.2 / 393 / 359.3.f.3.b — Iascylla tient bf:0 ; la capacité générée note « *this battlefield* » au fait du
     * Hold ; Iascylla part à la Base ; au début de la Main Phase suivante la capacité retardée part avec son IDENTITÉ,
     * désigne une unité ennemie (étape 2), puis s'ARRÊTE sur son « *you may* » (383.3.a.3) — deux arrêts qui nomment
     * le même item — et « oui » déplace l'unité vers le lieu du Hold, pas vers celui d'Iascylla.
     */
    public function test_iascylla_moves_an_enemy_unit_to_the_battlefield_she_held(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->service(RiftboundEffectCompiler::class)->compile(self::IASCYLLA)->isExecutable);

        $board = $this->board();
        $board->battlefields()[0]->setController(0);
        $iascylla = new CardInstance('p0:iascylla', self::IASCYLLA, 0, 0, ZoneId::Battlefield);
        $board->battlefields()[0]->units->add($iascylla);
        $board->battlefields()[1]->units->add(new CardInstance('p1:foe', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:other', self::VANILLA, 1, 1, ZoneId::Base));

        // 471.2 — le Hold, et son lieu noté au fait (`EventFact::At`).
        (new ScoreHolds())->forTurnPlayer($board);
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertCount(1, $board->chain()->items(), 'rule 383.4.d : « when I hold »');
        $this->action()->pendingAbility($board);
        $this->action()->resolve($board);

        $entries = $board->delayedAbilities();
        self::assertCount(1, $entries, 'rule 391.2 : la capacité retardée est inscrite');
        self::assertSame('battlefield:0', $entries[0]->notedLocation, 'rule 359.3.f.3.b : le lieu du Hold');
        self::assertSame($entries[0]->jsonSerialize(), DelayedAbility::fromArray($entries[0]->jsonSerialize())->jsonSerialize(), 'schéma 1.94');

        // Iascylla quitte le lieu : « *this battlefield* » reste celui qu'elle a tenu.
        $board->battlefields()[0]->units->remove('p0:iascylla');
        $iascylla->moveTo(ZoneId::Base);
        $board->player(0)->base->add($iascylla);

        $board->emit(new EmittedEvent(GameEvent::MainPhaseStarted, 0));
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        $items = $board->chain()->items();
        self::assertCount(1, $items, 'rule 391.2 : « at the start of your next Main Phase »');
        self::assertNull($items[0]->instanceId, 'rule 393 : aucune source');
        self::assertSame($entries[0]->id, $items[0]->delayedId, 'rule 393 : l’identité de l’entrée');
        self::assertSame($items[0]->jsonSerialize(), ChainItem::fromArray($items[0]->jsonSerialize())->jsonSerialize(), 'schéma 1.94');

        // 355.5.b — la cible à l'étape 2 : la frame nomme l'item par son identité.
        $outcome = $this->action()->pendingAbility($board);
        self::assertSame('chain:await_target', $outcome?->actionId);
        self::assertSame($entries[0]->id, $board->suspendedResolution()?->instanceId, 'le premier arrêt nomme l’item');
        $target = $this->service(RiftboundTargetChoice::class)->outstanding($board, null);
        self::assertNotNull($target);
        $this->action()->chooseTarget($board, 0, RiftboundTargetActions::actionId((int) $target['stepIndex'], 'p1:other'), $this->base($board));
        $this->finalize($board);

        // 383.3.a.3 — le « *you may* » en résolution : le SECOND arrêt nomme le même item.
        $this->action()->resolve($board);
        self::assertSame($entries[0]->id, $board->suspendedResolution()?->instanceId, 'le second arrêt nomme l’item');
        self::assertSame(
            [RiftboundResolutionCost::acceptActionId($entries[0]->id), RiftboundResolutionCost::declineActionId($entries[0]->id)],
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
        );

        $this->action()->decideResolutionCost($board, 0, RiftboundResolutionCost::acceptActionId($entries[0]->id));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->battlefields()[0]->units->find('p1:other'), 'rule 421 : vers le lieu du Hold');
        self::assertNotNull($board->player(0)->base->find('p0:iascylla'), 'Iascylla n’a pas bougé');
        self::assertSame([], $board->chain()->items());
        self::assertSame([], $board->delayedAbilities(), 'rule 391.2 : « next » — la capacité est partie');
    }

    /** 359.3.e.6 — « non » : rien ne bouge, la résolution finit. */
    public function test_iascylla_declined_moves_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefields()[0]->setController(0);
        $board->battlefields()[0]->units->add(new CardInstance('p0:iascylla', self::IASCYLLA, 0, 0, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:other', self::VANILLA, 1, 1, ZoneId::Base));

        (new ScoreHolds())->forTurnPlayer($board);
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        $this->action()->pendingAbility($board);
        $this->action()->resolve($board);
        $id = $board->delayedAbilities()[0]->id;

        $board->emit(new EmittedEvent(GameEvent::MainPhaseStarted, 0));
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        // 355.10.d.2 — une seule cible légale : posée sans question.
        $this->finalize($board);
        $this->action()->resolve($board);
        $this->action()->decideResolutionCost($board, 0, RiftboundResolutionCost::declineActionId($id));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->player(1)->base->find('p1:other'), 'rule 359.3.e.6 : l’instruction est ignorée');
        self::assertSame([], $board->chain()->items());
    }

    /** 337.1 — l'item retardé Pending est finalisé par le moteur, ses questions répondues. */
    private function finalize(Boardgame $board): void
    {
        for ($i = 0; $i < 3 && $board->chain()->items()[0]->status() === ChainItemStatus::Pending; ++$i) {
            $this->action()->pendingAbility($board);
        }

        self::assertSame(ChainItemStatus::Finalized, $board->chain()->items()[0]->status());
    }

    /**
     * Joue `Production Surge`, attend l'arrêt du pas (370.1.c), pose la question sur le plateau d'AVANT le pas,
     * répond, et REJOUE le pas sur ce plateau (`ReplacementChoices` `#rejouer-le-pas`).
     */
    private function castSurgeAndAnswer(Boardgame $board, string $verb, string $instanceId = 'p0:surge'): Boardgame
    {
        $this->playSurge($board, $instanceId);
        $before = $board->jsonSerialize();
        $required = null;

        try {
            $this->action()->resolve($board);
        } catch (ReplacementChoiceRequired $raised) {
            $required = $raised;
        }

        self::assertNotNull($required, 'rule 370.1.c : le pas s’arrête avant la création');
        self::assertSame(ReplacementSite::TokenCreation, $required->site);
        self::assertSame('p0:zilean', $required->sourceInstanceId);
        self::assertSame(0, $required->seatIndex, 'rule 374 : le contrôleur de la source');

        $replay = Boardgame::fromArray(json_decode((string) json_encode($before), true));
        $choice = $this->service(RiftboundReplacementChoice::class);
        self::assertTrue($choice->pose($replay, $required, null, null), 'rule 371.2.a : la question est posée');

        $offered = array_column($choice->outstanding($replay)['actions'] ?? [], 'id');
        self::assertSame([
            RiftboundReplacementChoice::acceptActionId($required->instanceId),
            RiftboundReplacementChoice::declineActionId($required->instanceId),
        ], $offered);
        self::assertSame('token_creation', $choice->detail($replay)['replacement']['site'] ?? null);

        $choice->answer($replay, 0, $verb === 'accept' ? $offered[0] : $offered[1]);
        $this->action()->resolve($replay);

        return $replay;
    }

    private function castSurge(Boardgame $board, string $instanceId): void
    {
        $this->playSurge($board, $instanceId);
        $this->action()->resolve($board);
    }

    private function playSurge(Boardgame $board, string $instanceId): void
    {
        $board->player(0)->hand->add(new CardInstance($instanceId, self::SURGE, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(9);
        $board->player(0)->addPower('mind', 3);

        $this->action()->play($board, 0, $instanceId, $this->base($board));
    }

    /** @return list<CardInstance> */
    private function mechsAtBase(Boardgame $board): array
    {
        return array_values(array_filter(
            $board->player(0)->base->cards(),
            static fn (CardInstance $card): bool => $card->isToken,
        ));
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-209', 'Alice', 'Bo', rngSeed: 209, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::ZILEAN) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
