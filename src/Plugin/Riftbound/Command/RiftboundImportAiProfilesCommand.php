<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\AI\Entity\AiProfile;
use App\Core\AI\Entity\HeuristicWeight;
use App\Core\AI\Repository\AiProfileRepository;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Game\Decision\Scoring\DesignedProfiles;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:ai:profiles:import` — **le premier écrivain qu'`ai_profiles` et
 * `heuristic_weights` aient jamais eu.**
 *
 * <a id="derivee-comme-le-reglement"></a>
 * ## Deux tables entièrement DÉRIVÉES, la discipline de `game_rules`
 *
 * Rien n'est saisi à la main ici : la source est `DesignedProfiles`, un fichier de code, et cette
 * commande la reconstruit à l'identique à chaque passage. C'est ce qui rend les poids sûrs à relire
 * — le contraire exact de `card_legality` et de `Card::$banned`, dont la donnée source ne dit rien et
 * que **jamais aucun importeur n'écrit** (`.agent/database.md`).
 *
 * **Idempotente**, et pas seulement en insertion : elle **retire** les poids qu'un profil ne déclare
 * plus. Un poids qui survivrait à sa source se lirait comme un poids courant, et
 * `RiftboundSeatWeights` ne saurait pas faire la différence — c'est le défaut exact que
 * `riftbound:playbook:derive` a payé une fois (« *un fichier généré qui survit à sa dérivation se lit
 * exactement comme un fichier courant* »).
 *
 * <a id="apres-game-create"></a>
 * **Câblée dans `make db` APRÈS `riftbound:game:create`**, et l'ordre n'est pas décoratif : un profil
 * porte un `game_id` (`.agent/database.md`), donc il n'a nulle part où aller tant que le jeu n'existe
 * pas. C'est la place de `rules-import` et de `decks-import`, pour la même raison.
 */
#[AsCommand(
    name: 'riftbound:ai:profiles:import',
    description: 'Reconstruit ai_profiles et heuristic_weights depuis DesignedProfiles (idempotent)',
)]
final class RiftboundImportAiProfilesCommand extends Command
{
    private const GAME_SLUG = 'riftbound';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $games,
        private readonly AiProfileRepository $profiles,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $game = $this->games->findOneBy(['slug' => self::GAME_SLUG]);
        if (!$game instanceof Game) {
            $io->error(sprintf('Le jeu « %s » n’existe pas : lancez `riftbound:game:create` d’abord.', self::GAME_SLUG));

            return Command::FAILURE;
        }

        $rows = [];
        foreach (DesignedProfiles::all() as $declared) {
            $rows[] = $this->sync($game, $declared);
        }

        $this->entityManager->flush();

        $io->table(['profil', 'provenance', 'poids', 'lectures'], $rows);
        $io->success(sprintf('%d profils reconstruits pour « %s ».', count($rows), self::GAME_SLUG));

        return Command::SUCCESS;
    }

    /**
     * Un profil, écrit ou remis d'aplomb — **jamais dupliqué** : la contrainte unique
     * `(game_id, name)` le garantit en base, et cette lecture le garantit avant.
     *
     * @param array{name: string, label: string, description: string, provenance: \App\Core\AI\WeightProvenance, weights: array<string, float>} $declared
     *
     * @return list<string>
     */
    private function sync(Game $game, array $declared): array
    {
        $profile = $this->profiles->findNamed($game, $declared['name']) ?? new AiProfile();
        $profile
            ->setGame($game)
            ->setName($declared['name'])
            ->setLabel($declared['label'])
            ->setDescription($declared['description'])
        ;
        $this->entityManager->persist($profile);

        $existing = [];
        foreach ($profile->getWeights() as $weight) {
            $feature = $weight->getFeature();
            if ($feature !== null) {
                $existing[$feature] = $weight;
            }
        }

        foreach ($declared['weights'] as $feature => $value) {
            $row = $existing[$feature] ?? new HeuristicWeight();
            $row
                ->setGame($game)
                ->setFeature($feature)
                ->setWeight($value)
                ->setProvenance($declared['provenance'])
            ;
            $profile->addWeight($row);
            $this->entityManager->persist($row);
            unset($existing[$feature]);
        }

        // Ce que la source ne déclare plus s'en va (`#derivee-comme-le-reglement`).
        foreach ($existing as $orphan) {
            $profile->removeWeight($orphan);
            $this->entityManager->remove($orphan);
        }

        return [
            $declared['name'],
            $declared['provenance']->value,
            (string) count($declared['weights']),
            implode(', ', array_keys($declared['weights'])),
        ];
    }
}
