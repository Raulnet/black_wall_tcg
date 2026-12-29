<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Cyberpunk E15/3.3 — the combos of a campaign over HTTP: served one position at a time and unchanged, left out of the
 * campaign itself, and named by the comparison when they cannot be compared. Nothing is played: the synthesis is the one of
 * the engine's own test, the example of `document/engine/combos.md`.
 */
final class SimulationCampaignCombosTest extends WebTestCase
{
    use SimulationRoutes {
        setUp as private connect;
    }

    private const string PATH = '/api/cyberpunk/simulation-campaigns';

    private const string CAMPAIGNS = '/api/cyberpunk_tcg/simulation-campaigns';

    protected function setUp(): void
    {
        $this->connect();
    }

    public function test_one_position_is_served_as_it_is_stored_and_the_campaign_without_its_rows(): void
    {
        // A synthesis stored in a former format is served as it is too.
        $former = self::vector('campaign-format-2-0.json');
        self::assertSame(
            $former['synthesis']['opponents'][0]['first']['combos'],
            $this->call(200, 'GET', self::PATH . "/{$this->store($former)}/combos?opponent=bbg&position=first")['combos'],
        );

        $vector = self::vector();
        $id = $this->store($vector);
        foreach (['first', 'second'] as $position) {
            self::assertSame(
                [
                    'opponent' => 'bbg',
                    'position' => $position,
                    'combos' => $vector['synthesis']['opponents'][0][$position]['combos'],
                ],
                $this->call(200, 'GET', self::PATH . "/{$id}/combos?opponent=bbg&position={$position}"),
            );
        }

        $shown = $vector['synthesis'];
        foreach (['first', 'second'] as $position) {
            unset(
                $shown['opponents'][0][$position]['combos']['deck'],
                $shown['opponents'][0][$position]['combos']['opponent'],
            );
        }
        self::assertSame($shown, $this->call(200, 'GET', self::CAMPAIGNS . '/' . $id)['synthesis']);
    }

    public function test_a_campaign_that_did_not_count_them_answers_null_which_is_not_a_refusal(): void
    {
        $id = $this->store(self::without());

        self::assertNull($this->call(200, 'GET', self::PATH . "/{$id}/combos?opponent=bbg&position=first")['combos']);
    }

    public function test_what_cannot_be_served_is_named(): void
    {
        $id = $this->store(self::vector());
        $created = $this->store(self::vector(), SimulationCampaignStatus::Created);

        foreach ([
            [404, '/999999999/combos?opponent=bbg&position=first', 'UNKNOWN_CAMPAIGN'],
            [409, "/{$created}/combos?opponent=bbg&position=first", 'NO_SYNTHESIS'],
            [422, "/{$id}/combos?opponent=yyy&position=first", 'UNKNOWN_OPPONENT'],
            [422, "/{$id}/combos?position=first", 'UNKNOWN_OPPONENT'],
            [422, "/{$id}/combos?opponent=bbg&position=third", 'INVALID_POSITION'],
            [422, "/{$id}/combos?opponent=bbg", 'INVALID_POSITION'],
        ] as [$status, $path, $code]) {
            self::assertSame($code, $this->call($status, 'GET', self::PATH . $path)['code'], $path);
        }

        $this->client->getCookieJar()->clear();
        $tokens = static::getContainer()->get('security.untracked_token_storage');
        \assert($tokens instanceof TokenStorageInterface);
        $tokens->setToken(null);
        $refused = $this->call(401, 'GET', self::PATH . "/{$id}/combos?opponent=bbg&position=first");
        self::assertSame('UNAUTHENTICATED', $refused['code']);
    }

    public function test_the_comparison_names_them_when_they_do_not_compare_and_never_counts_them(): void
    {
        $points = self::vector();
        foreach (['first', 'second'] as $position) {
            $points['synthesis']['opponents'][0][$position]['combos']['points']['power'] = 2;
        }
        $one = $this->store(self::vector());
        $cases = [
            [self::vector(), []],
            [self::without(), ['combos']],
            [$points, ['combos']],
            [self::vector('campaign-format-2-0.json'), ['combos']],
        ];
        foreach ($cases as [$other, $expected]) {
            $query = \sprintf('/comparison?one=%d&other=%d', $one, $this->store($other));
            $comparison = $this->call(200, 'GET', self::CAMPAIGNS . $query)['comparison'];
            self::assertSame($expected, $comparison['notCompared']);
            self::assertSame([], preg_grep('/combos/', array_keys($comparison['counts'])));
        }
    }

    /** @param array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $campaign */
    private function store(
        array $campaign,
        SimulationCampaignStatus $status = SimulationCampaignStatus::Finished,
    ): int {
        $game = $this->manager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        \assert($game instanceof Game);
        $stored = (new SimulationCampaign($game, $campaign['configuration'], 819))->setStatus($status);
        if (SimulationCampaignStatus::Finished === $status) {
            $stored->setGames($campaign['synthesis']['games'])->setSynthesis($campaign['synthesis']);
        }
        $this->manager()->persist($stored);
        $this->manager()->flush();

        return $stored->getId() ?? self::fail('Not stored.');
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function without(): array
    {
        $campaign = self::vector();
        $campaign['configuration']['synthesis'] = ['measures'];
        $campaign['synthesis']['format'] = '1.1';
        foreach (['first', 'second'] as $position) {
            unset($campaign['synthesis']['opponents'][0][$position]['combos']);
        }

        return $campaign;
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function vector(string $name = 'campaign-combos-vector.json'): array
    {
        $file = __DIR__ . '/../../native/cyberpunk/tests/' . $name;

        /** @var array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector */
        $vector = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);

        return ['configuration' => $vector['configuration'], 'synthesis' => $vector['synthesis']];
    }
}
