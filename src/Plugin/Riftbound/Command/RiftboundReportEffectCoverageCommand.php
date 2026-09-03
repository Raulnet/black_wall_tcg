<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:effects:coverage` — **quelles cartes ce moteur sait réellement
 * jouer**, et pourquoi il refuse toutes les autres.
 *
 * <a id="pendant"></a>
 * ## Le pendant runtime de `report-gaps`
 *
 * Le pipeline hors ligne a trois rapports qui disent ce que la grammaire perd en **entrant** dans
 * les artefacts. Celui-ci dit ce que le moteur perd en **sortant** : un artefact peut représenter
 * une carte parfaitement et le moteur ne rien savoir en faire. Sans cette mesure, la seule façon
 * de connaître la liste des cartes jouables serait de la déclarer quelque part — et une liste
 * déclarée dérive au premier set, en silence, comme les « cinq unités vanilla » de la task-03 dont
 * un test affirmait la mesure sans jamais la faire.
 *
 * **Observé, jamais déclaré**, même discipline que `riftbound:kpi:coverage` : les 1 180 artefacts
 * passent par le compilateur réel, celui-là même que `RiftboundPlayableCards` interroge pour offrir
 * une carte. Une carte comptée jouable ici est une carte que le moteur jouera.
 *
 * ```bash
 * php bin/console riftbound:effects:coverage
 * php bin/console riftbound:effects:coverage --refusal=targeting_effect   # les 24 cartes que la 355.8 débloquerait
 * php bin/console riftbound:effects:coverage --format=json --output=var/effects-coverage.json
 * ```
 *
 * <a id="lire"></a>
 * ## Comment lire les deux tableaux
 *
 * Le premier croise le **vocabulaire fermé des effets** (`EffectDictionary.json`, 41 entrées) avec
 * les handlers écrits (`ExecutableEffect`, six) : chaque `effectId` y est *exécutable*, *écrit mais
 * inatteignable* — le handler existe et la 355.8 n'a pas de producteur, donc aucun sort ne peut être
 * compilé dessus — ou *sans handler*.
 *
 * Le second compte les **cartes**, par motif de refus. C'est celui qui dit quoi écrire ensuite :
 * un motif à 24 cartes qui se ferme d'un seul producteur ne vaut pas un motif à 740 cartes qui
 * demande six tranches. Le nombre doit **descendre**, et un motif ne se supprime jamais pour
 * rendre le rapport vert — la règle que `report-gaps` applique une couche plus bas.
 */
#[AsCommand(
    name: 'riftbound:effects:coverage',
    description: 'Which corpus cards this engine can actually play, and why it refuses the rest',
)]
final class RiftboundReportEffectCoverageCommand extends Command
{
    private const CORPUS = '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
    private const DICTIONARY = '/src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json';

    /**
     * Le journal, écrit à **chaque** passage — même contrat que `var/kpi-coverage-run.json` et
     * `var/cardast-run.json` : un écran lit une mesure, il n'en recalcule jamais une. Balayer
     * 1 180 artefacts n'a rien à faire dans le rendu d'une page.
     *
     * **IL A UN LECTEUR DEPUIS LA TASK-49 (2026-08-30)**, et il valait la peine de le dire :
     * la phrase ci-dessus était écrite pour un lecteur qui n'était jamais venu — aucun service,
     * aucun écran ne l'ouvrait. L'accueil en tire désormais le tableau des motifs de refus
     * (`EffectsCoverageRefusals`).
     *
     * **La forme du journal ne bouge pas d'une clef**, et c'est ce qui rendait la task petite :
     * `measuredAt`, `totals`, `playable`, `refusals` (motif → sous-motif → nombre de CARTES) et
     * `inert` portaient déjà tout ce qu'un tableau demande. Ce qui a changé est qu'on le lit.
     */
    private const JOURNAL = '/var/effects-coverage-run.json';

    public function __construct(
        private readonly RiftboundEffectCompiler $compiler,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table or json', 'table')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the report to a file')
            ->addOption('refusal', null, InputOption::VALUE_REQUIRED, 'List the cards refused for one reason')
            ->addOption('fail-on-drop', null, InputOption::VALUE_NONE, 'Exit non-zero if no card is playable at all')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $cards = $this->corpus();
        if ($cards === []) {
            $io->error('Corpus normalisé illisible — `php bin/console app:riftbound:cards:normalize` d’abord.');

            return Command::FAILURE;
        }

        $measure = $this->measure($cards);

        if ($measure['playable'] === [] && $measure['effectFree'] === []) {
            // Aucune carte compilée du tout : les artefacts sont gitignorés, donc c'est presque
            // toujours qu'ils n'ont pas été générés — un diagnostic, pas un résultat.
            $io->warning('Aucune carte exécutable. Les artefacts CardAst sont-ils générés ?');
        }

        $report = $input->getOption('format') === 'json'
            ? (string) json_encode($measure, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE)
            : $this->render($io, $measure, $input->getOption('refusal'));

        $this->write($io, $input->getOption('output'), $report);
        $this->journal($measure);

        return $measure['playable'] === [] && $input->getOption('fail-on-drop') === true
            ? Command::FAILURE
            : Command::SUCCESS;
    }

    /**
     * @param list<array<string, mixed>> $cards
     *
     * @return array{
     *     effects: list<array{id: string, status: string, rule: string|null}>,
     *     playable: list<array{cardId: string, name: string, type: string, steps: list<string>}>,
     *     effectFree: list<string>,
     *     refusals: array<string, array<string, int>>,
     *     refusedCards: array<string, list<string>>,
     *     inert: array<string, array<string, int>>,
     *     inertCards: array<string, list<string>>,
     *     totals: array{corpus: int, playable: int, effectFree: int, refused: int, inert: int}
     * }
     */
    private function measure(array $cards): array
    {
        $playable = [];
        $effectFree = [];
        $refusals = [];
        $refusedCards = [];
        $inert = [];
        $inertCards = [];

        foreach ($cards as $card) {
            $cardId = (string) ($card['id'] ?? '');
            $compilation = $this->compiler->compile($cardId);

            if (!$compilation->isExecutable) {
                $reason = (string) $compilation->refusal?->value;
                $detail = (string) $compilation->detail;
                $refusals[$reason][$detail] = ($refusals[$reason][$detail] ?? 0) + 1;
                $refusedCards[$reason][] = $cardId;

                continue;
            }

            foreach ($compilation->inertTriggers as $neutralised) {
                $case = $neutralised->producer->value;
                $event = $neutralised->event->value;
                $inert[$case][$event] = ($inert[$case][$event] ?? 0) + 1;

                if (!in_array($cardId, $inertCards[$case] ?? [], true)) {
                    $inertCards[$case][] = $cardId;
                }
            }

            // 355.3 — une carte MODALE compile un effet ; lequel est une décision de son
            // contrôleur à l'étape 2 (`ModeQuestion`). La compter « exécutable sans rien exécuter »
            // dirait qu'elle n'a rien à faire, ce qui est faux : elle en a plusieurs, et cette
            // colonne compte des COMPILATIONS, qui ne dépendent d'aucun plateau.
            if ($compilation->effect === null && $compilation->mode === null) {
                $effectFree[] = $cardId;

                continue;
            }

            // Les modes s'impriment `mode:0(return)`, dans l'ordre où la carte les écrit : ce sont
            // les instructions de CHAQUE branche, et rien n'y est aplati en une seule liste — un
            // lecteur qui sommerait les pas d'une carte modale compterait un effet qu'elle
            // n'exécute jamais en entier.
            $steps = $compilation->mode !== null
                ? array_map(
                    static fn (int $rank, array $labels): string => 'mode:' . $rank . '(' . implode(',', $labels) . ')',
                    array_keys($compilation->mode->modes),
                    $compilation->mode->modes,
                )
                : array_map(
                    static fn (object $step): string => $step->effect->label(),
                    $compilation->effect->steps,
                );

            $playable[] = [
                'cardId' => $cardId,
                'name' => (string) ($card['name'] ?? $cardId),
                'type' => implode('+', array_column($card['classification']['cardTypes'] ?? [], 'id')),
                'steps' => $steps,
            ];
        }

        foreach ($refusals as &$details) {
            arsort($details);
        }
        unset($details);
        ksort($refusals);

        foreach ($inert as &$events) {
            arsort($events);
        }
        unset($events);
        ksort($inert);
        ksort($inertCards);

        return [
            'effects' => $this->effectStatuses(),
            'playable' => $playable,
            'effectFree' => $effectFree,
            'refusals' => $refusals,
            'refusedCards' => $refusedCards,
            'inert' => $inert,
            'inertCards' => $inertCards,
            'totals' => [
                'corpus' => count($cards),
                'playable' => count($playable),
                'effectFree' => count($effectFree),
                'refused' => count($cards) - count($playable) - count($effectFree),
                'inert' => count(array_unique(array_merge(...array_values($inertCards ?: [[]])))),
            ],
        ];
    }

    /**
     * Le vocabulaire fermé croisé avec les handlers — voir `#lire`.
     *
     * **Trois états et non deux.** « Écrit mais inatteignable » est ce qui distingue un handler
     * manquant d'un producteur manquant : `DealDamage` est écrit et testé, et aucun sort ne peut
     * être compilé dessus tant que la 355.8 n'a pas de producteur. Les fondre ferait croire qu'il
     * reste vingt-quatre handlers à écrire là où il en reste zéro et un choix de cible à offrir.
     *
     * @return list<array{id: string, status: string, rule: string|null}>
     */
    private function effectStatuses(): array
    {
        $rows = [];

        foreach ($this->dictionaryIds() as $effectId) {
            $handler = ExecutableEffect::handlerFor($effectId);

            $rows[] = [
                'id' => $effectId,
                'status' => match (true) {
                    $handler === null => 'sans handler',
                    $handler->needsTarget() => 'écrit, inatteignable (355.8)',
                    default => 'exécutable',
                },
                'rule' => $handler?->rule(),
            ];
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function dictionaryIds(): array
    {
        $decoded = json_decode((string) @file_get_contents($this->projectDir . self::DICTIONARY), true);
        $effects = is_array($decoded) && is_array($decoded['effects'] ?? null) ? $decoded['effects'] : [];

        $ids = [];
        foreach ($effects as $effect) {
            if (is_array($effect) && is_string($effect['id'] ?? null)) {
                $ids[] = $effect['id'];
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function corpus(): array
    {
        $decoded = json_decode((string) @file_get_contents($this->projectDir . self::CORPUS), true);

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, is_array(...)));
    }

    /**
     * @param array<string, mixed> $measure
     */
    private function render(SymfonyStyle $io, array $measure, mixed $refusal): string
    {
        /** @var array{corpus: int, playable: int, effectFree: int, refused: int, inert: int} $totals */
        $totals = $measure['totals'];

        $io->title('Couverture des effets');
        $io->text(sprintf(
            '%d cartes du corpus : <info>%d jouables avec effet</info>, %d exécutables sans effet, %d refusées'
            . ' — dont %d exécutables parce qu’un déclencheur est inerte.',
            $totals['corpus'],
            $totals['playable'],
            $totals['effectFree'],
            $totals['refused'],
            $totals['inert'],
        ));

        /** @var list<array{id: string, status: string, rule: string|null}> $effects */
        $effects = $measure['effects'];
        $io->section('Le vocabulaire fermé, effet par effet');
        $io->table(['effectId', 'état', 'règle'], array_map(
            static fn (array $row): array => [$row['id'], $row['status'], $row['rule'] ?? '—'],
            $effects,
        ));

        /** @var list<array{cardId: string, name: string, type: string, steps: list<string>}> $playable */
        $playable = $measure['playable'];
        $io->section('Les cartes jouables, avec ce qu’elles exécutent');
        $io->table(['cardId', 'nom', 'type', 'instructions'], array_map(
            static fn (array $row): array => [$row['cardId'], $row['name'], $row['type'], implode(' → ', $row['steps'])],
            $playable,
        ));

        /** @var array<string, array<string, int>> $refusals */
        $refusals = $measure['refusals'];
        $io->section('Les refus, par motif — le nombre doit descendre');
        $rows = [];
        foreach ($refusals as $reason => $details) {
            $rows[] = [$reason, array_sum($details), $this->headOf($details)];
        }
        $io->table(['motif', 'cartes', 'en tête'], $rows);

        $this->renderInert($io, $measure);

        if (is_string($refusal)) {
            $this->renderOneRefusal($io, $measure, $refusal);
        }

        return $io->getFormatter()->format('') ?? '';
    }

    /**
     * **Les déclencheurs neutralisés** — ce qui a changé de colonne au lieu de disparaître.
     *
     * Le tableau des refus ci-dessus ne compte que ce qui bloque une carte. Depuis la décision du
     * 2026-08-16 (`EventProducer` `#grain`), une capacité qui ne peut pas partir ne bloque plus rien
     * — et si rien ne la comptait, une carte redeviendrait jouable en silence, exactement ce que le
     * motif `unemitted_event` existait pour empêcher.
     *
     * **Ce compte n'a pas à descendre, il a à être RELU.** Un `no_producer` est daté du moteur qui
     * l'a rendu : écrire le handler `stun` (423) ou un émetteur de combat (task-18) fait exister le
     * fait, donc ces cartes redeviennent refusées. Le nombre qui doit descendre est celui des refus.
     *
     * @param array<string, mixed> $measure
     */
    private function renderInert(SymfonyStyle $io, array $measure): void
    {
        /** @var array<string, array<string, int>> $inert */
        $inert = $measure['inert'];

        if ($inert === []) {
            return;
        }

        $io->section('Les déclencheurs neutralisés — à relire à chaque chantier d’émetteurs');
        $rows = [];
        foreach ($inert as $case => $events) {
            $rows[] = [$case, array_sum($events), $this->headOf($events)];
        }
        $io->table(['cas', 'capacités', 'en tête'], $rows);
    }

    /**
     * @param array<string, mixed> $measure
     */
    private function renderOneRefusal(SymfonyStyle $io, array $measure, string $refusal): void
    {
        if (EffectCompilationRefusal::tryFrom($refusal) === null) {
            $io->warning(sprintf('"%s" n’est pas un motif de refus connu.', $refusal));

            return;
        }

        /** @var array<string, list<string>> $refusedCards */
        $refusedCards = $measure['refusedCards'];
        $cards = $refusedCards[$refusal] ?? [];

        $io->section(sprintf('Les %d cartes refusées pour « %s »', count($cards), $refusal));
        $io->listing(array_slice($cards, 0, 200));
    }

    /**
     * @param array<string, int> $details
     */
    private function headOf(array $details): string
    {
        $head = [];
        foreach (array_slice($details, 0, 4, true) as $detail => $count) {
            $head[] = sprintf('%s ×%d', $detail, $count);
        }

        return implode(', ', $head);
    }

    private function write(SymfonyStyle $io, mixed $path, string $report): void
    {
        if (!is_string($path)) {
            if ($report !== '') {
                $io->writeln($report);
            }

            return;
        }

        file_put_contents($path, $report);
        $io->success(sprintf('Rapport écrit dans %s', $path));
    }

    /**
     * @param array<string, mixed> $measure
     */
    private function journal(array $measure): void
    {
        // Le journal porte les comptes et les motifs, jamais la liste complète des cartes
        // refusées : 1 147 identifiants dans un fichier que personne ne lit ligne à ligne n'est
        // pas une mesure, c'est un dump. `--refusal` les sort à la demande.
        file_put_contents($this->projectDir . self::JOURNAL, (string) json_encode([
            'measuredAt' => date(\DATE_ATOM),
            'totals' => $measure['totals'],
            'playable' => $measure['playable'],
            'refusals' => $measure['refusals'],
            // Même raison que `refusals` : ce sont des comptes, et ils doivent être relus par qui
            // livre un émetteur — un `no_producer` qui gagne un producteur referme des cartes.
            'inert' => $measure['inert'],
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE));
    }
}
