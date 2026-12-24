<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\NativeGameEngineInterface;
use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Entity\CyberpunkDeclarationRow;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkDeclarationRowRepository;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournal;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournalSteps;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkProjection;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustCall;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustDeclarations;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustJournal;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustJournalSteps;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustJournalWindow;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustProjection;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustReader;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustStep;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionEngine;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepReplay;
use App\Plugin\CyberpunkTCG\Service\Native\MemoryDeclarations;
use App\Plugin\CyberpunkTCG\Service\Native\NativeViewGame;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\HttpClient;

/**
 * One game held in memory, read by the PHP engine and by the Rust service — cyberpunk E12/4.2: what the routes of a
 * session serve of a rank and of the journal, under each setting, as the bytes the route writes.
 */
final readonly class CyberpunkTwoReaders
{
    private CyberpunkProjection $php;
    private CyberpunkRustProjection $rust;
    private CyberpunkJournal $phpJournal;
    private CyberpunkRustJournal $rustJournal;

    public function __construct(
        private NativeViewGame $game,
        ?Declaration $declaration,
        CyberpunkCards $cards,
        NativeGameEngineInterface $native,
    ) {
        [$snapshots, $decisions] = [$game->snapshots, $game->decisions];
        $declarations = new MemoryDeclarations($declaration);
        $engine = new CyberpunkSessionEngine($snapshots, $declarations, $cards);
        $this->php = new CyberpunkProjection(
            new CyberpunkStepReplay($snapshots, $decisions, $engine, $cards),
            $cards,
            new CyberpunkJournalSteps($snapshots, $decisions, $engine),
        );
        $this->phpJournal = new CyberpunkJournal($snapshots, $cards);
        $reader = new CyberpunkRustReader(new CyberpunkRustCall($native, new GameStateSchema()), new CyberpunkRustDeclarations(
            self::rows($declaration),
            $decisions,
        ));
        $window = new CyberpunkRustJournalWindow(
            $snapshots,
            new ArrayAdapter(),
            new NativeEngineClient(HttpClient::create()),
        );
        $this->rust = new CyberpunkRustProjection(
            $reader,
            new CyberpunkRustStep($snapshots, $decisions, $reader, $cards->printed()),
            new CyberpunkRustJournalSteps($snapshots, $decisions, $reader, $window),
            $cards->printed(),
        );
        $this->rustJournal = new CyberpunkRustJournal($snapshots, $reader, $window, $cards->printed());
    }

    /**
     * @param int $told the first rank PHP tells the imposed steps of ([the window](../../../../../src/Plugin/CyberpunkTCG/Service/Native/MemorySnapshots.php#la-fenetre))
     *
     * @return array{0: string, 1: string} the projection of a rank, by PHP then by Rust
     */
    public function projections(int $rank, ?int $seat, int $told = 0): array
    {
        $snapshot = $this->game->snapshots->rank($rank);
        $this->game->snapshots->from($told);
        $php = self::bytes($this->php->project($this->game->session, $snapshot, $seat));
        $this->game->snapshots->from(0);

        return [$php, self::bytes($this->rust->project($this->game->session, $snapshot, $seat))];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{0: string, 1: string} the journal served, by PHP then by Rust
     */
    public function journals(array $rows, ?int $seat): array
    {
        $this->game->snapshots->from(0);

        return [
            self::bytes($this->phpJournal->serve($this->game->session, $rows, $seat)),
            self::bytes($this->rustJournal->serve($this->game->session, $rows, $seat)),
        ];
    }

    /** The line a declared session has in base, without one. */
    private static function rows(?Declaration $declaration): CyberpunkDeclarationRowRepository
    {
        return new class ($declaration) extends CyberpunkDeclarationRowRepository {
            public function __construct(private readonly ?Declaration $declaration)
            {
                // the parent's constructor asks for the registry of the database: there is none
            }

            public function findOfSession(GameSession $session): ?CyberpunkDeclarationRow
            {
                return null === $this->declaration
                    ? null
                    : new CyberpunkDeclarationRow($session, $this->declaration->toArray());
            }
        };
    }

    /** @param array<mixed> $served */
    private static function bytes(array $served): string
    {
        return json_encode($served, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }
}
