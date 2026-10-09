<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectNotedMightIs;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\InertInstruction;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\RiftboundEffectsCoverageMeasure;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-203 — un sort qui s'ordonne de se jouer pendant qu'il résout : la lecture A, littérale** (décision
 * Raulnet du 2026-10-08, ADR 0129). L'instruction est INERTE — la carte est sur la Chain quand elle s'exécute
 * (359.3.d), aucune zone d'où l'on joue ne la porte (420.1.a), rien n'est éligible (420.3.c) — : rien ne
 * s'offre, rien ne se mémorise, rien ne se rejoue, et le journal de la résolution le dit. Aucune liste ne joue
 * ces cartes : des parties scénarisées.
 */
final class ReplayOnTheChainLiteralReadingTest extends KernelTestCase
{
    /** « *Kill a unit at a battlefield. Then, if it had 3 [M] or less, you may play this from your trash for [A].* » */
    private const DEATH_FROM_BELOW = 'unl-186-219';

    /** « *Deal 2 to a unit. Its controller may play this spell again for [A]. If they do, …* » */
    private const DANCING_GRENADE = 'unl-020-219';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Playful Phantom` — une unité sans texte, 5 [M]. */
    private const BIG_VANILLA = 'ogn-049-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 808.1.d.3 / 420.3.c — la Might du tué est notée au rang du Kill, la condition la relit, et sa branche est
     * une instruction inerte : la carte se compile, plus aucun refus.
     */
    public function test_death_from_below_reads_the_noted_might_and_its_replay_is_inert(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::DEATH_FROM_BELOW);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        $effect = $compilation->effect;
        self::assertNotNull($effect);
        self::assertSame(ExecutableEffect::Kill, $effect->steps[0]->effect);

        $conditional = $effect->steps[1]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertInstanceOf(SubjectNotedMightIs::class, $conditional->condition);
        self::assertSame(0, $conditional->condition->rank, 'la Might notée au rang du Kill');
        self::assertCount(1, $conditional->then);
        self::assertFalse($conditional->then[0]->isOptional(), 'rule 419.3.c : rien d\'éligible, rien à offrir');
        self::assertInstanceOf(InertInstruction::class, $conditional->then[0]->effect);
        self::assertSame(['play:self:from:trash'], $effect->inertInstructions());
    }

    /**
     * Une partie scénarisée : le Kill d'une unité à 3 [M] — la condition tient, et rien ne se rejoue. Le sort
     * finit au Trash APRÈS son texte (359.3.d), aucune question n'est posée, rien ne le rejoue depuis le Trash.
     */
    public function test_death_from_below_kills_a_three_might_unit_and_nothing_is_replayed(): void
    {
        $this->skipWithoutArtifacts();

        [$board, $outcome, $item] = $this->killWithDeathFromBelow(self::VANILLA);

        self::assertSame(ZoneId::Trash, $board->findCard('p1:there')?->zone(), 'rule 428.1');
        self::assertSame(3, $item->notedMight(0), 'rule 808.1.d.3 : la Might notée avant le départ');
        self::assertSame(ZoneId::Trash, $board->findCard('p0:dfb')?->zone(), 'rule 359.3.d');
        self::assertSame([], $board->chain()->items());
        self::assertNull($board->suspendedResolution(), 'rule 419.3.c : rien ne se rejoue, aucune question');
        self::assertSame(['play:self:from:trash'], $outcome->detail['inert_instruction'] ?? null);
        self::assertFalse($this->isOffered($board, 'p0:dfb'), 'rule 419.1.a : rien ne la rejoue depuis le Trash');
    }

    /** La condition fausse (5 [M]) : la même résolution, la branche jamais prise, la note toujours prise. */
    public function test_death_from_below_on_a_bigger_unit_notes_its_might_and_still_replays_nothing(): void
    {
        $this->skipWithoutArtifacts();

        [$board, , $item] = $this->killWithDeathFromBelow(self::BIG_VANILLA);

        self::assertSame(5, $item->notedMight(0));
        self::assertSame(ZoneId::Trash, $board->findCard('p0:dfb')?->zone());
        self::assertNull($board->suspendedResolution());
    }

    /**
     * 412.1 / 420.1.a / 420.3.c — « *Its controller may play this spell again for [A]. If they do, …* » : la porte
     * entière est inerte, le prix étant celui du jeu ; le Deal s'exécute, aucune question n'est posée au
     * contrôleur de la cible, et la carte finit au Trash.
     */
    public function test_dancing_grenade_deals_two_and_is_never_played_again(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::DANCING_GRENADE)->effect;
        self::assertNotNull($effect);
        self::assertCount(2, $effect->steps, 'le Deal, puis la porte inerte — le Bonus Damage n\'est pas écrit');
        self::assertSame(ExecutableEffect::DealDamage, $effect->steps[0]->effect);
        self::assertInstanceOf(InertInstruction::class, $effect->steps[1]->effect);
        self::assertSame(['play:self:by:controller_of_binding'], $effect->inertInstructions());

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:grenade', self::DANCING_GRENADE, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(2);
        $board->player(0)->addPower('fury', 1);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:there', self::BIG_VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(1)->setEnergy(5);
        $board->player(1)->addPower('fury', 2);

        // 355.10.d.2 — la seule unité du Board : désignée sans question.
        $this->action()->play($board, 0, 'p0:grenade', $this->base($board));
        $outcome = $this->action()->resolve($board);

        self::assertSame(2, $board->findCard('p1:there')?->damage(), 'rule 417 : « Deal 2 »');
        self::assertSame(ZoneId::Trash, $board->findCard('p0:grenade')?->zone(), 'rule 359.3.d');
        self::assertSame([], $board->chain()->items(), 'rien ne revient sur la Chain');
        self::assertNull($board->suspendedResolution(), 'rule 419.3.c : aucune question au contrôleur de la cible');
        self::assertSame(['play:self:by:controller_of_binding'], $outcome->detail['inert_instruction'] ?? null);
        self::assertSame(5, $board->player(1)->energy(), 'aucun [A] payé');
    }

    /**
     * Le verdict : `effects:coverage` classe les deux cartes « exécutables avec une instruction inerte », la
     * sœur de la ligne des déclencheurs inertes — c'est l'instruction qui est inerte, pas la carte.
     */
    public function test_coverage_names_both_cards_as_executable_with_an_inert_instruction(): void
    {
        $this->skipWithoutArtifacts();

        $measure = static::getContainer()->get(RiftboundEffectsCoverageMeasure::class);
        \assert($measure instanceof RiftboundEffectsCoverageMeasure);
        $result = $measure->measure([
            ['id' => self::DEATH_FROM_BELOW, 'name' => 'Death from Below'],
            ['id' => self::DANCING_GRENADE, 'name' => 'Dancing Grenade'],
            ['id' => self::VANILLA, 'name' => 'Shipyard Skulker'],
        ]);

        self::assertSame([
            self::DEATH_FROM_BELOW => ['play:self:from:trash'],
            self::DANCING_GRENADE => ['play:self:by:controller_of_binding'],
        ], $result['inertInstructions']);
        self::assertSame(2, $result['totals']['inertInstruction']);
        self::assertSame(0, $result['totals']['refused']);
    }

    /**
     * @return array{Boardgame, TurnTaskOutcome, \App\Plugin\Riftbound\Game\Chain\ChainItem}
     */
    private function killWithDeathFromBelow(string $victim): array
    {
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:dfb', self::DEATH_FROM_BELOW, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(4);
        $board->player(0)->addPower('fury', 2);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:there', $victim, 1, 1, ZoneId::Battlefield));

        // 355.10.d.2 — la seule unité d'un Battlefield : désignée sans question.
        $this->action()->play($board, 0, 'p0:dfb', $this->base($board));
        $item = $board->topChainItem();
        self::assertNotNull($item, 'rule 359.3 : le sort attend sur la Chain');

        return [$board, $this->action()->resolve($board), $item];
    }

    private function isOffered(Boardgame $board, string $instanceId): bool
    {
        foreach ($this->seatOffer()->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return true;
            }
        }

        return false;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, 0)['base'];

        return $base;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-203', 'Alice', 'Bo', rngSeed: 203, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::Battlefield)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::DEATH_FROM_BELOW) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
