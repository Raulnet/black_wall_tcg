<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Repository;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Entity\CyberpunkComboPerformance;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ManagerRegistry;

/**
 * The performances of the combos. A combo is read as entities; a campaign is written and compared as plain rows, by
 * column but `id`, `game_id` and `campaign_id`: thousands of lines the entity manager has no use for, and whose refusal
 * must not close it.
 *
 * @extends ServiceEntityRepository<CyberpunkComboPerformance>
 *
 * @phpstan-type Row array<string, int|string>
 */
class CyberpunkComboPerformanceRepository extends ServiceEntityRepository
{
    private const string TABLE = 'cyberpunk_combo_performances';

    /** The lines of one INSERT: PostgreSQL takes 65 535 parameters at most. */
    private const int BATCH = 500;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CyberpunkComboPerformance::class);
    }

    /** @return list<CyberpunkComboPerformance> every line of this combo, the first campaign stored first */
    public function ofCombo(Game $game, string $combo): array
    {
        return $this->findBy(['game' => $game, 'combo' => $combo], ['campaign' => 'ASC', 'id' => 'ASC']);
    }

    /** @return list<Row> in the order they were written */
    public function rowsOf(int $campaignId): array
    {
        $rows = $this->connection()->fetchAllAssociative(
            'SELECT * FROM '.self::TABLE.' WHERE campaign_id = ? ORDER BY id',
            [$campaignId],
        );

        return array_map(
            static fn (array $row): array => array_diff_key($row, ['id' => 0, 'game_id' => 0, 'campaign_id' => 0]),
            $rows,
        );
    }

    /**
     * The lines of a campaign become these ones, all or none.
     *
     * @param list<Row> $rows
     */
    public function replace(int $gameId, int $campaignId, array $rows): void
    {
        $this->connection()->transactional(static function (Connection $connection) use (
            $gameId,
            $campaignId,
            $rows,
        ): void {
            $connection->delete(self::TABLE, ['campaign_id' => $campaignId]);
            foreach (array_chunk($rows, self::BATCH) as $batch) {
                $columns = ['game_id', 'campaign_id', ...array_keys($batch[0])];
                $line = '('.implode(', ', array_fill(0, \count($columns), '?')).')';
                $connection->executeStatement(
                    \sprintf(
                        'INSERT INTO %s (%s) VALUES %s',
                        self::TABLE,
                        implode(', ', $columns),
                        implode(', ', array_fill(0, \count($batch), $line)),
                    ),
                    array_merge(...array_map(
                        static fn (array $row): array => [$gameId, $campaignId, ...array_values($row)],
                        $batch,
                    )),
                );
            }
        });
    }

    private function connection(): Connection
    {
        return $this->getEntityManager()->getConnection();
    }
}
