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
    name: 'app:train-cv-model',
    description: 'Entraine le modele local CV (TF-IDF + centroid/KNN)',
)]
class TrainCvModelCommand extends Command
{
    public function __construct(
        private ParameterBagInterface $parameterBag
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Entrainement du modele CV local');

        $projectDirValue = $this->parameterBag->get('kernel.project_dir');
        $projectDir = is_scalar($projectDirValue) ? (string) $projectDirValue : '';
        if ($projectDir === '') {
            $io->error('Parametre kernel.project_dir manquant ou invalide.');
            return Command::FAILURE;
        }
        $script = $projectDir . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'trainer.py';
        $trainingDir = trim((string) ($_ENV['CV_TRAINING_DATA_DIR'] ?? $_SERVER['CV_TRAINING_DATA_DIR'] ?? getenv('CV_TRAINING_DATA_DIR') ?: ''));
        if ($trainingDir === '') {
            $trainingDir = $projectDir . DIRECTORY_SEPARATOR . 'training_data';
        }

        $modelPath = trim((string) ($_ENV['CV_MODEL_PATH'] ?? $_SERVER['CV_MODEL_PATH'] ?? getenv('CV_MODEL_PATH') ?: ''));
        if ($modelPath === '') {
            $modelPath = $projectDir . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'cv_local_model.joblib';
        }

        if (!is_file($script)) {
            $io->error('Script trainer.py introuvable: ' . $script);
            return Command::FAILURE;
        }

        $algorithm = trim((string) ($_ENV['CV_MODEL_ALGO'] ?? $_SERVER['CV_MODEL_ALGO'] ?? getenv('CV_MODEL_ALGO') ?: 'centroid'));
        if (!in_array($algorithm, ['centroid', 'knn'], true)) {
            $algorithm = 'centroid';
        }

        $process = new Process([
            $this->resolvePythonBinary(),
            $script,
            '--training-dir',
            $trainingDir,
            '--model-path',
            $modelPath,
            '--algorithm',
            $algorithm,
        ]);
        $process->setWorkingDirectory($projectDir);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            $io->error('Echec de l entrainement CV.');
            $io->writeln(trim($process->getErrorOutput() . "\n" . $process->getOutput()));
            return Command::FAILURE;
        }

        $decoded = json_decode($this->normalizeUtf8(trim($process->getOutput())), true);
        if (!is_array($decoded) || !($decoded['success'] ?? false)) {
            $io->error('Reponse JSON invalide du trainer.');
            $io->writeln($process->getOutput());
            return Command::FAILURE;
        }

        $io->success('Modele CV entraine avec succes.');
        $io->table(['Indicateur', 'Valeur'], [
            ['Modele', (string) ($decoded['algorithm'] ?? $algorithm)],
            ['Documents', (string) ($decoded['documents_count'] ?? 0)],
            ['Labels', implode(', ', (array) ($decoded['labels'] ?? []))],
            ['Sortie', (string) ($decoded['model_path'] ?? $modelPath)],
        ]);

        return Command::SUCCESS;
    }

    private function resolvePythonBinary(): string
    {
        $value = $_ENV['PYTHON_BINARY'] ?? $_SERVER['PYTHON_BINARY'] ?? getenv('PYTHON_BINARY') ?: 'python';
        $trimmed = trim((string) $value);
        return $trimmed !== '' ? $trimmed : 'python';
    }

    private function normalizeUtf8(string $value): string
    {
        if (mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        $converted = @mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
        if (is_string($converted) && mb_check_encoding($converted, 'UTF-8')) {
            return $converted;
        }

        $converted = @mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
        return is_string($converted) ? $converted : $value;
    }
}
