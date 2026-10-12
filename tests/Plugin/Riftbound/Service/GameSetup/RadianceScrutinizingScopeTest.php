<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\NamedChoice;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-228 T4 — `Scrutinizing Scope`** (rad-064-167) : « *[1], [Exhaust]: Choose an opponent. They guess a card type.
 * Reveal the top card of your Main Deck. If it has that type, recycle it. Otherwise, draw it.* » — un quatrième
 * vocabulaire de nommage (760, `card_type`, ⚖️ n°4 : les types du Main Deck, 103.3), servi au siège DÉSIGNÉ et non
 * au contrôleur, puis le type-check contre la valeur devinée (`BoundObjectHasNamedType`).
 */
final class RadianceScrutinizingScopeTest extends KernelTestCase
{
    private const SCOPE = 'rad-064-167';

    private const UNIT = 'ogn-175-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    public function test_the_scope_compiles(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->service(RiftboundEffectCompiler::class)->compileAbility(self::SCOPE, 0);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
    }

    public function test_the_other_seat_is_asked_and_guessing_unit_on_a_unit_recycles_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->activated();
        $names = $this->action()->pendingNamings($board);

        self::assertSame(1, $board->suspendedResolution()?->seatIndex, 'rule 760 : « They guess » — l’adversaire désigné');
        self::assertSame(['unit', 'gear', 'spell'], array_column($names, 'value'), 'rule 103.3 : les types du Main Deck (⚖️ n°4)');
        self::assertSame('card_type', $this->action()->pendingNamingDetail($board)['vocabulary'] ?? null);
        self::assertSame(1, $this->action()->namingViewFor($board)?->seatIndex, 'la vue CPU est celle du siège qui devine');

        $this->guess($board, 'unit');

        self::assertSame('p0:top', $this->bottomOfDeck($board), 'rule 760 : « If it has that type, recycle it »');
        self::assertFalse($board->player(0)->hand->contains('p0:top'));
    }

    public function test_guessing_spell_on_a_unit_draws_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->activated();
        $this->guess($board, 'spell');

        self::assertTrue($board->player(0)->hand->contains('p0:top'), '« Otherwise, draw it » ');
    }

    public function test_the_controller_cannot_answer_and_a_value_off_the_vocabulary_is_refused(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->activated();
        $names = $this->action()->pendingNamings($board);

        try {
            $this->action()->chooseName($board, 0, (string) $names[0]['id']);
            self::fail('rule 337.1 : le contrôleur ne devine pas');
        } catch (\Throwable $refusal) {
            self::assertStringContainsString('762', $refusal->getMessage());
        }

        $this->expectException(SessionActionRefusedException::class);
        $this->action()->chooseName($board, 1, 'name:1:9');
    }

    public function test_the_guess_survives_a_snapshot(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->activated();
        $names = $this->action()->pendingNamings($board);
        $this->action()->chooseName($board, 1, (string) $names[1]['id']);

        $payload = json_decode((string) json_encode($board), true);
        $reread = Boardgame::fromArray($payload);
        self::assertSame('gear', $reread->findCard('p0:scope')?->namedValue(NamingVocabulary::CardType), 'schéma 1.104');
        self::assertEquals(
            new NamedChoice(NamingVocabulary::CardType, 'gear'),
            NamedChoice::fromArray(['vocabulary' => 'card_type', 'value' => 'gear']),
        );
    }

    private function guess(Boardgame $board, string $type): void
    {
        foreach ($this->action()->pendingNamings($board) as $name) {
            if ($name['value'] === $type) {
                $this->action()->chooseName($board, 1, (string) $name['id']);
            }
        }

        $this->action()->resumeResolution($board);
    }

    private function bottomOfDeck(Boardgame $board): ?string
    {
        return $board->player(0)->mainDeck->cards()[0]->instanceId ?? null;
    }

    /** `Scrutinizing Scope` activée, l'adversaire désigné, la résolution arrêtée sur la devinette. */
    private function activated(): Boardgame
    {
        $board = $this->board();
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
        $this->service(RiftboundActivateAction::class)->activate($board, 0, 'p0:scope', 0, $offer['activations']);

        foreach ($this->action()->pendingTargets($board) as $target) {
            $this->action()->chooseTarget($board, 0, (string) $target['id'], $this->service(RiftboundSeatOffer::class)->of($board, 0)['base']);
            break;
        }

        if ($board->chain()->oldestPending() !== null) {
            $this->service(RiftboundPaymentAction::class)->completeActivationCost($board);
        }

        $this->action()->resolve($board);
        self::assertNotSame([], $this->action()->pendingNamings($board), 'rule 760 : la résolution s’arrête sur la devinette');

        return $board;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-228-t4', 'Alice', 'Bo', rngSeed: 228, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->player(0)->base->add(new CardInstance('p0:scope', self::SCOPE, 0, 0, ZoneId::Base));
        // Le dessus du Main Deck est la DERNIÈRE carte de la zone (`Draw::fromMainDeck()`).
        $board->player(0)->mainDeck->add(new CardInstance('p0:next', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->mainDeck->add(new CardInstance('p0:top', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->setEnergy(5);

        return $board;
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::SCOPE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
