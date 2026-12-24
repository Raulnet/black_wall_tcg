<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkBoard;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkHiddenCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkProjection;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * What cyberpunk E9/5.25.1 adds to the projection so that the screen counts and composes nothing: the phrases of the
 * buttons of VOS GESTES (`acts`, ADR 0826, ADR 0827), the reason a Unit cannot attack in words
 * (`bodies[].cannotAttackReason`, ADR 0830) and the label of a step that draws (`step.label`, ADR 0823) — each read
 * at the points of the recorded fixture games, and each shown to name nothing a seat does not see. The projection is
 * the service of the routes, on a snapshot of rank 0 built in memory (its step is `origin`): no base is written.
 */
final class CyberpunkGesturesServedTest extends KernelTestCase
{
    private const string FIXTURES = __DIR__ . '/../../../../../tests/js/e2e/fixtures/';

    /** ADR 0826: the count and the phrase of each gesture, read from the offer served at `main-phase`. */
    public function test_the_gestures_of_the_main_phase_serve_their_count_and_phrase(): void
    {
        $acts = $this->project('cyberpunk-turn', 'main-phase', 0)['acts'];

        self::assertSame(['count' => 6, 'text' => '6 jouables dans votre main'], $acts['play']);
        self::assertSame(['count' => 1, 'text' => '1 fois par tour · 1 carte à Sell Tag'], $acts['sell']);
        self::assertSame(['cost' => 1, 'text' => '1 €$ · retourner une Legend face cachée'], $acts['call']);
        self::assertSame(
            ['count' => 1, 'cards' => ['s0-m04'], 'text' => '1 prête sans Lag : Augmented Negotiators'],
            $acts['attack'],
        );
        self::assertSame([], $acts['effects'], 'no activate offer at this point');
    }

    /** The phrases follow the offer: a gesture with no offer of its kinds is `null`, a request not posed no `acts`. */
    public function test_acts_are_served_to_the_seat_asked_the_main_phase_only(): void
    {
        self::assertNull($this->project('cyberpunk-turn', 'main-phase', 1)['acts'], 'the other seat');
        self::assertNull($this->project('cyberpunk-turn', 'main-phase', null)['acts'], 'no seat');
        self::assertNull($this->project('cyberpunk-turn', 'roll-in', 0)['acts'], 'another request');
        $refused = $this->project('cyberpunk-board', 'refused', 0)['acts'];
        self::assertSame(
            ['play' => null, 'sell' => null, 'call' => null, 'attack' => null, 'effects' => []],
            $refused,
            'nothing to play, sell, call or attack with: the Main Phase is still asked',
        );
    }

    /** ADR 0827: one entry per `activate` offer — its card, « Effet {cost} · name », and the text of its line. */
    public function test_each_activate_offer_serves_its_card_label_and_text(): void
    {
        $projection = $this->project('cyberpunk-effects', 'activate', 0);

        self::assertSame([[
            'id' => 'activate:s0-l1,l2',
            'card' => 's0-l1',
            'line' => 2,
            'label' => 'Effet {Spend} · Muamar Reyes',
            'text' => 'Adjust a Gig by 1.',
        ]], $projection['acts']['effects']);
        self::assertContains('activate:s0-l1,l2', array_column($projection['legalActions'], 'id'));
    }

    /** No phrase of `acts` names a card the seat does not see: a face-down Legend of `call_legend` stays unnamed. */
    public function test_acts_name_nothing_hidden_to_the_seat(): void
    {
        foreach ([['cyberpunk-turn', 'main-phase'], ['cyberpunk-effects', 'activate']] as [$slug, $point]) {
            $state = self::state($slug, $point);
            $json = (string) json_encode($this->project($slug, $point, 0)['acts'], JSON_UNESCAPED_UNICODE);
            self::assertNotEmpty(self::hidden($state, 0), 'the Rival\'s hand at least');
            foreach (self::hidden($state, 0) as $id) {
                self::assertStringNotContainsString('"' . $id . '"', $json, $slug . ' ' . $point . ': ' . $id);
            }
        }
    }

    /** ADR 0830: the Lag in its word, the prohibition with its printed card, beside the rule; the same for each seat. */
    public function test_a_unit_that_cannot_attack_serves_its_reason_in_words(): void
    {
        $points = new BoardPoints();
        $gear = BoardPoints::state('cyberpunk-board', 'play-gear');
        $seat = $gear->seat(0);
        $lagging = $gear->withSeat($seat->withCards(ZoneKind::Field, array_map(
            static fn (CardInstance $card): CardInstance => 's0-m04' === $card->id ? $card->withLag(true) : $card,
            $seat->cards(ZoneKind::Field),
        )));
        $board = CyberpunkBoard::of($lagging, $points->cards->reader(), $points->cards->abilities());
        $reasons = array_column($board['seats'][0]['bodies'], 'cannotAttackReason', 'id');

        self::assertSame([
            's0-m01' => ['cause' => 'prohibition', 'card' => 'corpo-security',
                'text' => 'ne peut pas attaquer · Corpo Security'],
            's0-m04' => ['cause' => 'lag', 'card' => null, 'text' => 'LAG'],
            's0-l1' => null,
        ], $reasons);
        self::assertSame(
            ['cause' => 'prohibition', 'card' => 'jacked-in-voodoo-boy',
                'text' => 'ne peut pas attaquer · Jacked-In Voodoo Boy'],
            $board['seats'][1]['bodies'][0]['cannotAttackReason'],
        );
        foreach ($board['seats'] as $index => $served) {
            foreach ($served['bodies'] as $body) {
                self::assertSame(null === $body['cannotAttack'], null === $body['cannotAttackReason'], $body['id']);
            }
            foreach ([0, 1] as $viewer) {
                $masked = CyberpunkSeatMask::board($board, $lagging, $viewer, $points->cards->abilities());
                self::assertSame(
                    array_column($served['bodies'], 'cannotAttackReason'),
                    array_column($masked['seats'][$index]['bodies'], 'cannotAttackReason'),
                    'nothing of a reason is hidden to seat ' . $viewer,
                );
            }
        }
    }

    /** ADR 0823: a step that draws serves « Pioche N », a count only, the same for both seats. */
    public function test_a_step_that_draws_serves_its_label(): void
    {
        $points = new BoardPoints();
        $origin = Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', 7);
        $referee = Referee::for($origin, null, $points->cards->reader(), $points->cards->abilities());
        $labels = [];
        $state = $origin;
        for ($rank = 0; $rank < 120 && \count($labels) < 2; ++$rank) {
            $step = $referee->advance($state);
            if (null === $step) {
                $offer = $referee->offer($state);
                self::assertNotNull($offer);
                $state = $referee->answer($state, $offer->request->seat, $offer->actions[0]->id)->state;
                continue;
            }
            $view = CyberpunkStepView::imposed($step, $state);
            if (\in_array($view['step'], ['shuffle_and_draw', 'draw'], true)) {
                $masked = [0 => CyberpunkSeatMask::step($view, $state, $step->state, 0),
                    1 => CyberpunkSeatMask::step($view, $state, $step->state, 1)];
                $labels[$view['step']] ??= [$view['label'], $masked[0]['label'], $masked[1]['label'], $view['drawn']];
            }
            if ('ready' === $view['step']) {
                self::assertArrayNotHasKey('label', $view, 'a step that draws nothing serves no label');
            }
            $state = $step->state;
        }

        [$label, $zero, $one, $drawn] = $labels['shuffle_and_draw'] ?? [null, null, null, []];
        $hand = \count($drawn[0]['cards'] ?? []);
        self::assertSame(2, \count($drawn), 'both hands are drawn');
        self::assertGreaterThan(0, $hand);
        self::assertSame(array_fill(0, 3, sprintf('Pioche %d', $hand)), [$label, $zero, $one]);
        self::assertSame(['Pioche 1', 'Pioche 1', 'Pioche 1'], \array_slice($labels['draw'] ?? [], 0, 3));
    }

    /** @return array<string, mixed> */
    private function project(string $slug, string $point, ?int $seat): array
    {
        $file = E2eFixtureFile::read(self::FIXTURES . $slug . '.json');
        foreach ($file->record()['points'] as $named) {
            if ($point === $named['name']) {
                $snapshot = (new GameSnapshot())->setSequence(0)->setSchemaVersion($named['schemaVersion'])
                    ->setState($named['state']);
                $projection = self::getContainer()->get(CyberpunkProjection::class);
                self::assertInstanceOf(CyberpunkProjection::class, $projection);

                return $projection->project(new GameSession(), $snapshot, $seat);
            }
        }
        throw new \LogicException(sprintf('No point %s in %s.', $point, $slug));
    }

    private static function state(string $slug, string $point): GameState
    {
        foreach (E2eFixtureFile::read(self::FIXTURES . $slug . '.json')->record()['points'] as $named) {
            if ($point === $named['name']) {
                return GameStateVersion::read($named['schemaVersion'], $named['state']);
            }
        }
        throw new \LogicException(sprintf('No point %s in %s.', $point, $slug));
    }

    /** @return list<string> the identity of each card hidden to `$viewer` */
    private static function hidden(GameState $state, int $viewer): array
    {
        $hidden = CyberpunkHiddenCards::for($state, $viewer);
        $found = [];
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cardZones() as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    if ($hidden->hides($card->id)) {
                        $found[] = $card->id;
                    }
                }
            }
        }

        return $found;
    }
}
