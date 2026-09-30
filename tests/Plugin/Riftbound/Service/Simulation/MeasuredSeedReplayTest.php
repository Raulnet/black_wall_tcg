<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\SeatRequest;
use App\Core\Simulation\Service\GameSimulatorService;
use App\Core\Simulation\SimulationRequest;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Les graines que la MESURE a trouvées et qu'aucun test ne voyait** (task-147, ADR 0010 ; task-178).
 *
 * Le test de scénario rejouable de l'ADR 0010 est « *graine + decks → état final* » ; celui-ci en
 * est la forme la plus directe : les deux paires du corpus, les deux graines où
 * `riftbound:game:measure` levait ou gelait, rejouées par le simulateur SANS BASE — le même
 * `advance()` que la mesure (`RiftboundGameSimulator` `#le-meme-advance`). Chaque graine tient un
 * site :
 *
 * | Paire | Graine | Ce qui se passait | Site |
 * |---|---|---|---|
 * | `Jinx Champion Deck Origin` / `Lee Sin Champion Deck` | 3 | `LogicException: Rule 392` | une capacité RETARDÉE qui CIBLE à son étape 2 (`Targon's Peak`) — `SuspendedResolution` `#sans-source` |
 * | `Renekton Draft` / `Zed Look At The Moves` | 17 | un GEL au tour 16 : un item finalisé sur la Chain, personne n'a Priority | un RETRAIT (383.3.b.1) qui laisse la Chain non vide — `ChainProcess` `#la-parole-apres-un-depart` |
 * | `Jinx Champion Deck Origin` / `Lee Sin Champion Deck` | 16 | le même GEL, une fois la graine 3 réparée : `Targon's Peak` finalisé sous un `[Deathknell]` retiré | le même site |
 * | `Lux Proving Grounds` / `Jinx Champion Deck Origin` | 18 | `LogicException: Rule 444` : `Brazen Buccaneer` Pending sur un pool qui le couvre, sa défausse payée redemandée à la relecture | `RiftboundPlayableCards::declaredOnlyTotal()` `#un-cout-deja-paye` (task-178, entrée 5) |
 *
 * **Les decks sont importés depuis `Resources/Decks/` dans une transaction qu'on annule** : la base
 * de test ne porte aucune liste du corpus, et l'importeur est celui de `make db`, donc l'ordre des
 * lignes — ce que le mélange lit — est celui de la partie mesurée.
 */
final class MeasuredSeedReplayTest extends KernelTestCase
{
    private const DECKS = '/src/Plugin/Riftbound/Resources/Decks/';

    /** @return iterable<string, array{string, string, int}> */
    public static function measuredSeeds(): iterable
    {
        yield 'la retardée qui cible (392, 355.5.b)' => ['jinx_champion_deck_origin', 'lee_sin_champion_deck', 3];
        yield 'le retrait qui rend la parole (383.3.b.1, 337.4)' => ['renekton_draft', 'zed_look_at_the_moves', 17];
        yield 'le même retrait, sous un Conquer adverse' => ['jinx_champion_deck_origin', 'lee_sin_champion_deck', 16];
        yield 'le coût additionnel payé relu (356.4.f.1, task-178)' => ['lux_proving_grounds', 'jinx_champion_deck_origin', 18];
    }

    #[DataProvider('measuredSeeds')]
    public function test_the_measured_seed_plays_to_its_end(string $deckOne, string $deckTwo, int $seed): void
    {
        $game = $this->game();
        $entityManager = $this->entityManager();
        $entityManager->beginTransaction();

        try {
            [$one, $two] = $this->import($game, $deckOne, $deckTwo);

            $match = $this->simulator()->simulate(new SimulationRequest(
                $game,
                [
                    0 => SeatRequest::cpu(0, RiftboundSeatPolicyResolver::DEFAULT, $one, 'Seat zero'),
                    1 => SeatRequest::cpu(1, RiftboundSeatPolicyResolver::DEFAULT, $two, 'Seat one'),
                ],
                $seed,
            ));
        } finally {
            $entityManager->rollback();
            $entityManager->clear();
        }

        // 469 / 472 — la partie se CONCLUT : un gel rend `advance() === null` sur un plateau que
        // personne ne peut faire avancer, exactement comme une victoire, et seul ce drapeau les
        // sépare (`.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel`).
        self::assertTrue($match->finished, sprintf('graine %d : la partie doit se conclure', $seed));
        self::assertNotNull($match->winnerIndex, sprintf('graine %d : quelqu’un gagne', $seed));
    }

    /** @return array{Deck, Deck} */
    private function import(Game $game, string $deckOne, string $deckTwo): array
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(is_string($projectDir));
        $root = $projectDir . self::DECKS;
        $importer = static::getContainer()->get(RiftboundDeckImporter::class);
        \assert($importer instanceof RiftboundDeckImporter);

        $report = $importer->import([$root . $deckOne . '.txt', $root . $deckTwo . '.txt'], $game);
        self::assertSame([], $report->failures, 'les deux listes du corpus se lisent');

        $this->entityManager()->flush();

        $decks = [];
        foreach ([$deckOne, $deckTwo] as $slug) {
            $deck = $this->entityManager()->getRepository(Deck::class)->findOneBy([
                'game' => $game,
                // Le nom que l'importeur écrit, par le MÊME chemin — jamais une seconde dérivation.
                'name' => (new RiftboundDeckListParser())->deckNameFromPath($slug . '.txt'),
            ]);
            self::assertInstanceOf(Deck::class, $deck, $slug);
            $decks[] = $deck;
        }

        return [$decks[0], $decks[1]];
    }

    private function game(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Aucun jeu Riftbound en base — lancer `make db-test`.');
        }

        return $game;
    }

    private function simulator(): GameSimulatorService
    {
        $simulator = static::getContainer()->get(GameSimulatorService::class);
        \assert($simulator instanceof GameSimulatorService);

        return $simulator;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
