<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableHandCard;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **135.2.e.6.c — ce qui compile est OFFERT** : les cartes bi-domaine du cadrage de la task-163, et
 * une d'un autre Set, sur un plateau qui leur donne une cible.
 *
 * Chacune est offerte par un Power de **l'un** de ses domaines, par un Power de **l'autre**, et
 * refusée par un Power d'un troisième — sous `cost_not_payable`, jamais plus sous
 * `cost_not_representable` (`CardCost` `#lun-ou-lautre`).
 */
final class BiDomainOfferTest extends KernelTestCase
{
    /** @var array<string, array{string, string, string}> carte => [domaine, domaine, un troisième] */
    private const CARDS = [
        'ogn-266-298' => ['mind', 'order', 'fury'],   // Siphon Power — [2][C], « Choose a battlefield »
        'ogn-270-298' => ['body', 'order', 'calm'],   // Showstopper — [1][C], une unité amie à la Base
        'ogn-250-298' => ['fury', 'body', 'mind'],    // Stormbringer — [6][C][C]
        'ogn-264-298' => ['mind', 'chaos', 'body'],   // Guerilla Warfare — [2][C] (la 161)
        'ven-150-166' => ['mind', 'body', 'calm'],    // Acceleration Gate (VEN) — [3][C]
    ];

    private const UNIT = 'ogn-271-298';

    /** `Altar to Unity` — un vrai Battlefield : « *Choose a battlefield* » lit le type de la carte. */
    private const BATTLEFIELD = 'ogn-275-298';

    private const MIND_RUNE = 'ogn-089-298';

    private const CHAOS_RUNE = 'ogn-166-298';

    public function test_each_card_is_offered_by_either_of_its_domains_and_not_by_a_third(): void
    {
        $this->skipWithoutArtifacts();

        foreach (self::CARDS as $cardId => [$one, $other, $third]) {
            foreach ([$one, $other] as $domain) {
                $verdicts = $this->verdicts($this->boardWith($cardId, $domain));
                self::assertSame(
                    [$cardId],
                    array_map(static fn (object $p): string => $p->cardId, $verdicts['plays']),
                    sprintf('rule 135.2.e.6.c — %s par un Power %s', $cardId, $domain),
                );
            }

            $verdicts = $this->verdicts($this->boardWith($cardId, $third));
            self::assertSame([], $verdicts['plays'], $cardId . ' — ' . $third);
            self::assertSame('cost_not_payable', $verdicts['unplayable'][0]->reason, $cardId);
        }
    }

    /**
     * **Le choix de la rune** (357.1.a) : une rune Mind et une rune Chaos conviennent toutes deux à
     * `Guerilla Warfare`, donc deux façons de payer, que le siège tranche en tapant. Deux runes Mind
     * n'en font qu'une — la question ne se pose pas.
     */
    public function test_two_fitting_runes_are_two_ways_to_pay_one_domain_is_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWith('ogn-264-298', null);
        $board->player(0)->setEnergy(2);
        $board->player(0)->base->add(new CardInstance('p0:rune:m', self::MIND_RUNE, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:rune:c', self::CHAOS_RUNE, 0, 0, ZoneId::Base));
        $plays = $this->verdicts($board)['plays'];

        self::assertCount(1, $plays);
        self::assertCount(2, $plays[0]->options, 'recycler la Mind, ou la Chaos');

        $board = $this->boardWith('ogn-264-298', null);
        $board->player(0)->setEnergy(2);
        $board->player(0)->base->add(new CardInstance('p0:rune:m', self::MIND_RUNE, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:rune:m2', self::MIND_RUNE, 0, 0, ZoneId::Base));

        self::assertCount(1, $this->verdicts($board)['plays'][0]->options, 'une seule façon : aucune question');
    }

    /**
     * @return array{plays: list<RiftboundPlayableCard>, unplayable: list<UnplayableHandCard>}
     */
    private function verdicts(Boardgame $board): array
    {
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);

        return $this->service(RiftboundPlayableCards::class)->verdicts($board, 0, $offer['base']);
    }

    /**
     * Un plateau qui donne une cible à chacune : une unité amie à la Base (Showstopper,
     * Stormbringer), une ennemie à un Battlefield (Stormbringer), un Battlefield (Siphon Power) ;
     * 8 Energy et 2 Power de `$domain` au pool.
     */
    private function boardWith(string $cardId, ?string $domain): Boardgame
    {
        $board = Boardgame::newDuel('m-163', 'Alice', 'Bo', rngSeed: 163, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $field = new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone));
        $field->units->add(new CardInstance('p1:enemy', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board->setBattlefields([$field]);
        $board->player(0)->base->add(new CardInstance('p0:friend', self::UNIT, 0, 0, ZoneId::Base));
        $board->player(0)->hand->add(new CardInstance('p0:card', $cardId, 0, 0, ZoneId::Hand));

        if ($domain !== null) {
            $board->player(0)->setEnergy(8);
            $board->player(0)->addPower($domain, 2);
        }

        return $board;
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
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read('ogn-266-298') === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
