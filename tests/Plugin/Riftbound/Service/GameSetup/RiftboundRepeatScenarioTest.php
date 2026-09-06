<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **820 — le SCÉNARIO REJOUABLE d'un `[Repeat]` payé**, de l'annonce à la résolution.
 *
 * ```
 * 820.1.c.1. The Cost is an Additional Cost to be paid during the steps of playing the spell or
 *            ability.
 * 820.1.d.   … "If you do, execute the instructions of this chain item one additional time during
 *            resolution."
 * 820.2.a.   Choices made for the additional execution do not have to be the same as the choices
 *            made for the initial execution.
 * ```
 *
 * `Blood Rush` (sfd-003-221) écrit « *[Repeat] [1]* » puis « *Give a unit [Assault 2]* ». Payer le
 * surcoût doit donc donner `[Assault]` à **deux** unités — et la 820.2.a laisse le contrôleur en
 * désigner deux fois la même, ce que ce fichier vérifie aussi.
 *
 * C'est le test de scénario de l'[ADR 0010](../docs/adr/0010-le-test-de-scenario-rejouable.md) : il
 * traverse le **même** `RiftboundPlayCardAction` que `POST /api/sessions/{id}/action`, donc un
 * chemin qui divergerait du chemin humain rougirait ici.
 */
final class RiftboundRepeatScenarioTest extends KernelTestCase
{
    /** `Blood Rush` — 1 Energy imprimé, domaine Fury, `[Repeat] [1]`, « *Give a unit [Assault 2]* ». */
    private const BLOOD_RUSH = 'sfd-003-221';

    /** Une rune Fury : la part Energy se paie avec n'importe quelle couleur (164.2.a). */
    private const FURY_RUNE = 'ogn-007-298';

    /** Une unité vanille, sans texte : ce qu'on cible, et rien d'autre. */
    private const VANILLA_UNIT = 'ogn-175-298';

    /**
     * **Le `[Repeat]` payé donne `[Assault]` à DEUX unités**, une par exécution.
     *
     * Les deux moitiés comptent : le pool perd **2** Energy et non 1 (356.2, le montant écrit sur la
     * carte est additionné à l'imprimé), et la résolution demande **deux** cibles — les rangs sont
     * dédoublés à la compilation, donc la salve de la 820.2.a arrive sans un mécanisme de plus.
     */
    public function test_a_paid_repeat_grants_assault_to_two_units(): void
    {
        self::bootKernel();
        $this->skipWithoutArtifacts();

        $board = $this->board();

        // Étape 2 (356.2.b.1) — le coût additionnel est DÉCLARÉ à l'annonce, dans l'identifiant.
        $this->action()->play($board, 0, 'p0:rush:0', $this->base($board), null, 'repeat');

        $this->answerEachTarget($board, ['p0:ally:0', 'p0:ally:1']);

        // 356.2 / 357 — le paiement a lieu à l'étape 4, donc APRÈS que la 355.8 a fait choisir :
        // c'est l'ordre du Process of Play, et le lire à l'envers ferait mesurer un pool intact.
        self::assertSame(0, $board->player(0)->energy(), 'rule 356.2 : 1 imprimé + 1 de [Repeat]');

        foreach (['p0:ally:0', 'p0:ally:1'] as $instanceId) {
            self::assertTrue(
                $this->wasGrantedAssault($board, $instanceId),
                sprintf('rule 820.1.d : %s a reçu son [Assault]', $instanceId),
            );
        }
    }

    /**
     * **820.2.a — les deux exécutions PEUVENT viser la même unité**, et rien ne l'exclut.
     *
     * « *do not have to be the same* » n'est pas « *must not* » : le règlement cite `Rocket Barrage`
     * en exemple (« *may choose the same target* »). Une implémentation qui aurait retiré la
     * première cible de la seconde offre aurait été plus restrictive que la règle.
     */
    public function test_both_executions_may_name_the_same_unit(): void
    {
        self::bootKernel();
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->play($board, 0, 'p0:rush:0', $this->base($board), null, 'repeat');

        $this->answerEachTarget($board, ['p0:ally:0', 'p0:ally:0']);

        self::assertTrue($this->wasGrantedAssault($board, 'p0:ally:0'));
        self::assertFalse(
            $this->wasGrantedAssault($board, 'p0:ally:1'),
            'l’autre unité n’a rien reçu',
        );
    }

    /**
     * **La forme NUE n'exécute qu'une fois**, et c'est le témoin du scénario ci-dessus.
     *
     * Sans lui, un déroulé qui répéterait TOUJOURS passerait les deux premiers tests : ce qui est
     * mesuré ici est que la répétition vient de la **déclaration** et de rien d'autre.
     */
    public function test_the_bare_form_costs_one_and_grants_assault_once(): void
    {
        self::bootKernel();
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->play($board, 0, 'p0:rush:0', $this->base($board), null);

        $this->answerEachTarget($board, ['p0:ally:0']);

        self::assertSame(1, $board->player(0)->energy(), 'rule 356 : le seul coût imprimé');

        self::assertTrue($this->wasGrantedAssault($board, 'p0:ally:0'));
        self::assertFalse($this->wasGrantedAssault($board, 'p0:ally:1'));
    }

    /**
     * Répond à chaque question de cible dans l'ordre, par le chemin de l'humain.
     *
     * @param list<string> $instanceIds une réponse par exécution, dans l'ordre des rangs
     */
    private function answerEachTarget(Boardgame $board, array $instanceIds): void
    {
        $action = $this->action();

        foreach ($instanceIds as $instanceId) {
            $outstanding = $this->targets()->outstanding($board, null);
            self::assertNotNull($outstanding, 'rule 355.8 : une cible est attendue');

            $action->chooseTarget(
                $board,
                0,
                RiftboundTargetActions::actionId((int) $outstanding['stepIndex'], $instanceId),
                $this->base($board),
            );
        }

        self::assertNull(
            $this->targets()->outstanding($board, null),
            'et la salve de la 820.2.a est refermée',
        );

        // 359.3.c / 359.3.d — un sort finalisé *lingers* le temps d'une fenêtre, puis résout. Le
        // scénario appelle la résolution directement plutôt que de dérouler `advance()` : ce qu'il
        // mesure est ce que l'item EXÉCUTE, et une fenêtre que personne ne remplit n'y ajoute rien.
        $action->resolve($board);
    }

    /**
     * Un plateau en Main Phase ouverte : `Blood Rush` en main, deux runes Fury PRÊTES et deux
     * unités amies à un Battlefield — de quoi payer les deux formes et cibler deux fois.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-repeat', 'Alice', 'Bo', rngSeed: 82);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $board->player(0)->hand->add(new CardInstance('p0:rush:0', self::BLOOD_RUSH, 0, 0, ZoneId::Hand));

        for ($i = 0; $i < 2; $i++) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), self::FURY_RUNE, 0, 0, ZoneId::Base),
            );
        }

        $here = new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield));
        for ($i = 0; $i < 2; $i++) {
            $here->units->add(new CardInstance(
                sprintf('p0:ally:%d', $i),
                self::VANILLA_UNIT,
                0,
                0,
                ZoneId::Battlefield,
            ));
        }

        $board->setBattlefields([$here, new Battlefield(
            new CardInstance('bf:1', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        // 444.2.c — les runes se tapent avant la pose, ce que le siège humain fait lui-même. Le
        // scénario les tape d'un coup : ce qu'il mesure est le coût, pas le geste de paiement.
        $board->player(0)->setEnergy(2);

        return $board;
    }

    /**
     * @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    private function base(Boardgame $board): array
    {
        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return $base;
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

    private function targets(): RiftboundTargetChoice
    {
        $service = static::getContainer()->get(RiftboundTargetChoice::class);
        \assert($service instanceof RiftboundTargetChoice);

        return $service;
    }

    /**
     * **477.2 — cette unité porte-t-elle un `[Assault]` ACCORDÉ ?**
     *
     * Lue sur les effets actifs du plateau plutôt que par le résolveur de mots-clefs : ce que ce
     * scénario mesure est qu'une instruction s'est exécutée **deux fois**, donc ce qu'il faut
     * regarder est ce que chaque exécution a POSÉ, à l'endroit exact où elle l'a posé.
     */
    private function wasGrantedAssault(Boardgame $board, string $instanceId): bool
    {
        foreach ($board->activeEffects() as $effect) {
            if ($effect->targetInstanceId === $instanceId && $effect->keyword === MightKeyword::Assault) {
                return true;
            }
        }

        return false;
    }

    /** Les artefacts CardAst sont gitignorés : sans eux, aucune carte n'est jouable. */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::BLOOD_RUSH) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
