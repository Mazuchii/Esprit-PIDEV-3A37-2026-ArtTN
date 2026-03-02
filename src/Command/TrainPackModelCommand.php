<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Process\Process;

#[AsCommand(
    name: 'app:train-pack-model',
    description: 'Entraine le modele local de generation de packs de sponsoring',
)]
class TrainPackModelCommand extends Command
{
    public function __construct(
        private ParameterBagInterface $parameterBag
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Entrainement du modele Pack IA');

        $projectDir = (string) $this->parameterBag->get('kernel.project_dir');
        $script = $projectDir . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'pack_generator.py';
        $model = $projectDir . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'pack_generator_model.joblib';

        if (!is_file($script)) {
            $io->error('Script introuvable: ' . $script);
            return Command::FAILURE;
        }

        $process = new Process([
            $this->resolvePythonBinary(),
            $script,
            '--train-only',
            $model,
        ]);
        $process->setWorkingDirectory($projectDir);
        $process->setTimeout(180);
        $process->run();

        if (!$process->isSuccessful()) {
            $io->error('Echec de l entrainement du modele.');
            $io->writeln(trim($process->getErrorOutput() . "\n" . $process->getOutput()));
            return Command::FAILURE;
        }

        $decoded = json_decode(trim($process->getOutput()), true);
        if (!is_array($decoded) || !($decoded['success'] ?? false)) {
            $io->error('Reponse JSON invalide du script de training.');
            $io->writeln($process->getOutput());
            return Command::FAILURE;
        }

        $io->success('Modele entraine avec succes.');
        $io->table(['Indicateur', 'Valeur'], [
            ['Type modele', (string) ($decoded['model_type'] ?? 'RandomForestRegressor')],
            ['Chemin modele', (string) ($decoded['model_path'] ?? $model)],
        ]);

        return Command::SUCCESS;
    }

    private function resolvePythonBinary(): string
    {
        $value = $_ENV['PYTHON_BINARY'] ?? $_SERVER['PYTHON_BINARY'] ?? getenv('PYTHON_BINARY') ?: 'python';
        $trimmed = trim((string) $value);
        return $trimmed !== '' ? $trimmed : 'python';
    }
}
