<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;

#[AsCommand(
    name: 'cyberpunk:native:serve',
    description: 'Build et lance le moteur natif C++ Cyberpunk (serveur HTTP local).',
)]
final class CyberpunkNativeServeCommand extends Command
{
    private const NATIVE_DIR = __DIR__ . '/../../../../native';

    protected function configure(): void
    {
        $this->addOption('port', null, InputOption::VALUE_REQUIRED, 'Port HTTP du serveur natif', '9100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $port = (int) $input->getOption('port');
        $binary = self::NATIVE_DIR . '/native-engine';

        if (!is_file($binary)) {
            $io->info('Build du moteur natif...');
            $build = new Process(['bash', self::NATIVE_DIR . '/build.sh', $binary]);
            $build->run();
            if (!$build->isSuccessful()) {
                $io->error('Build échoué : ' . $build->getErrorOutput());
                return Command::FAILURE;
            }
        }

        $io->info(sprintf('Lancement du moteur natif sur le port %d...', $port));
        $process = new Process([$binary, (string) $port]);
        $process->setTty(false);
        $process->start();

        // Attend que le serveur soit prêt
        $ready = false;
        for ($i = 0; $i < 20; $i++) {
            usleep(250000);
            $ch = curl_init(sprintf('http://127.0.0.1:%d/simulate', $port));
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => '{"state":{},"seed":1}',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 1,
            ]);
            curl_exec($ch);
            if (curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200) {
                $ready = true;
            }
            curl_close($ch);
            if ($ready) {
                break;
            }
        }

        if (!$ready) {
            $io->error('Le serveur natif ne répond pas.');
            $process->stop();
            return Command::FAILURE;
        }

        $io->success(sprintf('Moteur natif prêt sur http://127.0.0.1:%d', $port));

        // Suit le processus jusqu'à Ctrl+C
        $process->wait(function ($type, $buffer) use ($output) {
            $output->write($buffer);
        });

        return Command::SUCCESS;
    }
}
