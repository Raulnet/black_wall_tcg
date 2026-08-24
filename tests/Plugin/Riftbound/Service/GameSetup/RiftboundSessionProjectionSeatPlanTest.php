<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`seats[i].plan` traverse la projection** — le lecteur que `.agent/plan-de-deck.md` réclame
 * depuis la task-15 (⚖️ n°1 de la tranche 8, Raulnet 2026-08-24).
 *
 * `RiftboundSeatPlanViewTest` tient la **décision** (qui a un plan, qui n'en a pas) sur un
 * répertoire temporaire ; celui-ci tient le **trajet**, contre les playbooks réellement dérivés du
 * dépôt : la clef arrive jusqu'au payload que le tiroir de journal lit, et elle est **absente**
 * quand le siège n'en suit aucun.
 *
 * **Aucune assertion sur la VALEUR de `version`**, et c'est délibéré : elle est l'empreinte du
 * contenu dérivé, donc elle bouge dès qu'une re-dérivation déplace le plan — ce qui est exactement
 * le mouvement que la tranche 8 existe pour rendre visible. Un test qui la figerait rougirait au
 * moment précis où le dépôt fait ce qu'on lui demande.
 */
final class RiftboundSessionProjectionSeatPlanTest extends KernelTestCase
{
    /** Une liste du corpus dont le dériveur écrit le playbook (26 sur 36 en portent un). */
    private const DECK_WITH_PLAN = 'Zed Lex 1';

    /**
     * Le siège CPU par défaut sert `{slug, version}` — et le siège humain d'en face n'a pas la clef.
     *
     * Les deux dans la même réponse, parce que c'est la seule façon de montrer que l'absence est un
     * fait du siège et non de la requête.
     */
    public function test_a_default_cpu_seat_serves_its_plan_and_a_human_seat_does_not(): void
    {
        $session = new GameSession();
        $session->addSeat($this->seat(0, SeatController::Cpu, RiftboundSeatPolicyResolver::DEFAULT));
        $session->addSeat($this->seat(1, SeatController::Human, null));

        $seats = $this->project($session)['seats'];

        self::assertArrayHasKey('plan', $seats[0], 'le siège CPU suit le plan dérivé de son deck');
        self::assertSame('zed_lex_1', $seats[0]['plan']['slug']);
        self::assertArrayHasKey(
            'version',
            $seats[0]['plan'],
            'la version est ce que le tiroir compare — sa valeur bouge avec la dérivation',
        );

        self::assertArrayNotHasKey(
            'plan',
            $seats[1],
            'un humain décide lui-même : la question ne se pose pas, donc la clef n’existe pas',
        );
    }

    /** Une partie sans siège du tout — `{jeu}:game:init` en écrit, la projection n'en exige pas. */
    public function test_a_session_without_seats_serves_no_plan_at_all(): void
    {
        foreach ($this->project(new GameSession())['seats'] as $seat) {
            self::assertArrayNotHasKey('plan', $seat);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function project(GameSession $session): array
    {
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        $board = Boardgame::newDuel('m-plan', 'Alice', 'Bo', rngSeed: 7);
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        return $projection->project($session, (new GameSnapshot())->setSequence(0)->setState($state), 0);
    }

    private function seat(int $position, SeatController $controller, ?string $behaviour): GameSessionSeat
    {
        return (new GameSessionSeat())
            ->setPosition($position)
            ->setController($controller)
            ->setBehaviour($behaviour)
            ->setDeck((new Deck())->setName(self::DECK_WITH_PLAN));
    }
}
