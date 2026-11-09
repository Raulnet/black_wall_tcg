<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassifier;
use App\Plugin\Riftbound\Ast\Index\Classification\NormalizedCards;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePowerReader;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSourceReader;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\EffectZoneMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\InteractionIndexBuilder;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:index:build` — l'index inversé `provides`/`requires` du pool
 * entier, en une passe (étape 12).
 *
 * **L'artefact est généré, jamais écrit à la main, et non versionné** — même statut que
 * `Resources/Knowledge/CardAst/`, et pour la même raison : il dérive intégralement des
 * artefacts et des deux tables de règles, donc le versionner créerait une seconde source de
 * vérité qui divergerait au premier `riftbound:ast:generate`.
 *
 * ```bash
 * php bin/console riftbound:index:build
 * php bin/console riftbound:index:build --show-keys=12   # les clefs les plus peuplées
 * php bin/console riftbound:index:build --unclassified   # et la liste des cartes que rien ne classe
 * ```
 *
 * **Les comptes par verbe de la facette sont publiés à chaque passage** (task-234, `MechanicFacet#facette`), avec en
 * regard l'union des clefs `fills:{verbe}:*` quand le verbe en a : l'invariant de non-perte se LIT ici, verbe par
 * verbe, avant d'être tenu par `InteractionIndexTest`.
 *
 * <a id="classification"></a>
 * **La classification est publiée à chaque passage, après les blocs précédents** (E2 4.1) : la version, la médiane de
 * coût, le compte de cartes par famille (décroissant, puis alphabétique) et le nombre de non classées sur les cartes
 * de la section. Les nombres sont ceux du fichier **qui vient d'être écrit**, relu par {@see InteractionIndex} —
 * la commande publie ce qu'elle a écrit, jamais un second calcul. `--unclassified` ajoute la liste des non classées
 * (`#extrait`). La discipline est celle de `riftbound:effects:coverage` : ce que la chaîne met de côté se compte et
 * se nomme.
 *
 * Le câblage est fait à la main ici, comme `GenerateCardAstCommand` : la chaîne hors ligne
 * reste portable, sans dépendre d'un conteneur de services.
 */
#[AsCommand(
    name: 'riftbound:index:build',
    description: 'Builds the provides/requires interaction index over the whole card pool',
)]
final class RiftboundBuildInteractionIndexCommand extends Command
{
    private const KNOWLEDGE = '/src/Plugin/Riftbound/Resources/Knowledge';

    /** `#extrait` — la longueur maximale, en caractères, de l'extrait d'une carte non classée. */
    private const EXCERPT = 60;

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('show-keys', null, InputOption::VALUE_REQUIRED, 'Print the N most populated keys', '0');
        $this->addOption('unclassified', null, InputOption::VALUE_NONE, 'List the unclassified cards');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $knowledge = $this->projectDir . self::KNOWLEDGE;
        $corpus = new NormalizedCards($knowledge . '/../Cards/cards.normalized.json');

        $builder = new InteractionIndexBuilder(
            $knowledge . '/CardAst',
            new EffectEventMap($knowledge . '/EffectEventMap.json'),
            new EffectZoneMap($knowledge . '/EffectZoneMap.json'),
            new NodeEffect(),
            new CardTypes($knowledge . '/../Cards/cards.normalized.json'),
            new ReplayRoute(new NodeEffect()),
            new CardClassifier(
                $knowledge . '/EffectDictionary.json',
                new ResourceSourceReader(
                    $knowledge . '/EffectDictionary.json',
                    new EffectZoneMap($knowledge . '/EffectZoneMap.json'),
                ),
                new ReplaceablePowerReader(),
                new RiftboundGroupResolver(),
            ),
            $corpus,
        );

        $index = $builder->build();

        if ($index['cards'] === 0) {
            $io->error('Aucun artefact CardAst — lancer `php bin/console riftbound:ast:generate` d\'abord.');

            return Command::FAILURE;
        }

        $path = $knowledge . '/InteractionIndex.json';
        file_put_contents($path, json_encode(
            $index,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES,
        ) . "\n");

        $io->success(sprintf(
            '%d cartes indexées : %d clefs `provides`, %d clefs `requires`.',
            $index['cards'],
            \count($index['provides']),
            \count($index['requires']),
        ));
        $io->comment(sprintf('Index écrit dans %s', $path));

        $this->showVerbs($io, $index);
        $this->showKeys($io, $index, (int) $input->getOption('show-keys'));
        $this->showClassification(
            $io,
            new InteractionIndex($path),
            $corpus,
            (bool) $input->getOption('unclassified'),
        );

        return Command::SUCCESS;
    }

    /**
     * Le compte de cartes par verbe de la facette, et celui des clefs `fills:` du même verbe — l'égalité est attendue.
     *
     * @param array{provides: array<string, list<string>>, mechanics: array<string, mixed>} $index
     */
    private function showVerbs(SymfonyStyle $io, array $index): void
    {
        $fills = [];
        foreach ($index['provides'] as $key => $cards) {
            if (str_starts_with($key, 'fills:')) {
                $verb = explode(':', $key)[1];
                $fills[$verb] = array_unique([...$fills[$verb] ?? [], ...$cards]);
            }
        }

        $rows = [];
        foreach ($index['mechanics']['byVerb'] ?? [] as $verb => $cards) {
            $rows[] = [$verb, (string) \count($cards), isset($fills[$verb]) ? (string) \count($fills[$verb]) : '—'];
        }

        $io->section(sprintf('Facette de mécanique — %d verbes', \count($rows)));
        $io->table(['Verbe', 'Cartes', 'fills:{verbe}:*'], $rows);
    }

    /**
     * @param array{provides: array<string, list<string>>, requires: array<string, list<string>>} $index
     */
    private function showKeys(SymfonyStyle $io, array $index, int $limit): void
    {
        if ($limit <= 0) {
            return;
        }

        foreach (['provides', 'requires'] as $facet) {
            $counts = array_map(\count(...), $index[$facet]);
            arsort($counts);

            $io->section($facet);
            $io->table(
                ['Clef', 'Cartes'],
                array_map(
                    static fn (string $key, int $count): array => [$key, (string) $count],
                    array_keys(\array_slice($counts, 0, $limit, true)),
                    \array_slice($counts, 0, $limit, true),
                ),
            );
        }
    }

    /**
     * `#classification` — la section du fichier QUI VIENT D'ÊTRE ÉCRIT, relue : jamais un second calcul.
     */
    private function showClassification(
        SymfonyStyle $io,
        InteractionIndex $index,
        NormalizedCards $corpus,
        bool $listUnclassified,
    ): void {
        $unclassified = $index->unclassified();
        $byFamily = $index->byFamily();
        uksort(
            $byFamily,
            static fn (string $a, string $b): int => [$byFamily[$b], $a] <=> [$byFamily[$a], $b],
        );

        $io->section('Classification');
        $io->table(['', ''], [
            ['Version', (string) ($index->classificationVersion() ?? '—')],
            ['Médiane de coût (énergie)', (string) ($index->medianEnergy() ?? '—')],
            ['Non classées', sprintf('%d / %d', \count($unclassified), $index->classifiedCards())],
        ]);
        $io->table(
            ['Famille', 'Cartes'],
            array_map(
                static fn (string $family, int $count): array => [$family, (string) $count],
                array_keys($byFamily),
                array_values($byFamily),
            ),
        );

        if ($listUnclassified) {
            $this->listUnclassified($io, $unclassified, $corpus);
        }
    }

    /**
     * `#extrait` — identifiant, nom et extrait, triés par identifiant. L'extrait est la PREMIÈRE LIGNE du texte de
     * règles (`rules.text`), coupée à {@see self::EXCERPT} caractères : ses 59 premiers suivis de « … » quand elle est
     * plus longue. « — » quand la carte n'a pas de texte de règles.
     *
     * @param list<string> $cardIds
     */
    private function listUnclassified(SymfonyStyle $io, array $cardIds, NormalizedCards $corpus): void
    {
        sort($cardIds, \SORT_STRING);
        $rows = [];
        foreach ($cardIds as $cardId) {
            $card = $corpus->of($cardId);
            $line = trim(explode("\n", (string) $card?->getRulesText())[0]);
            if (mb_strlen($line) > self::EXCERPT) {
                $line = mb_substr($line, 0, self::EXCERPT - 1) . '…';
            }
            $rows[] = [$cardId, $card?->getName() ?? '—', '' === $line ? '—' : $line];
        }

        $io->section(sprintf('Cartes non classées — %d', \count($rows)));
        $io->table(['Carte', 'Nom', 'Extrait'], $rows);
    }
}
