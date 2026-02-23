<?php

namespace App\Command;

use App\Repository\DemandeJobRepository;
use App\Service\CvAnalysisService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:train-cv-model',
    description: 'Entraine le modele ML pour le scoring des CV',
)]
class TrainCvModelCommand extends Command
{
    public function __construct(
        private DemandeJobRepository $demandeJobRepository,
        private CvAnalysisService $cvAnalysisService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Entrainement du modele CV');

        $all = $this->demandeJobRepository->findAll();
        if (count($all) === 0) {
            $io->warning('Aucune candidature disponible en base.');
            return Command::FAILURE;
        }

        $result = $this->cvAnalysisService->trainCvModel($all);
        if (!($result['success'] ?? false)) {
            $io->error((string) ($result['error'] ?? 'Echec de l entrainement.'));
            $io->table(['Indicateur', 'Valeur'], [
                ['Echantillons utilises', (string) ($result['used_samples'] ?? 0)],
                ['Echantillons ignores', (string) ($result['skipped_samples'] ?? 0)],
            ]);
            return Command::FAILURE;
        }

        $io->success('Modele CV entraine avec succes.');
        $io->table(['Indicateur', 'Valeur'], [
            ['Echantillons utilises', (string) ($result['used_samples'] ?? 0)],
            ['Echantillons ignores', (string) ($result['skipped_samples'] ?? 0)],
            ['Train samples', (string) ($result['train_samples'] ?? 0)],
            ['Validation samples', (string) ($result['validation_samples'] ?? 0)],
            ['Accuracy (validation)', (string) (($result['accuracy'] ?? 0) . '%')],
            ['Precision (accepted)', (string) (($result['precision'] ?? 0) . '%')],
            ['Recall (accepted)', (string) (($result['recall'] ?? 0) . '%')],
            ['F1 (accepted)', (string) (($result['f1'] ?? 0) . '%')],
            ['Balanced accuracy', (string) (($result['balanced_accuracy'] ?? 0) . '%')],
            ['Seuil decision', (string) ($result['threshold'] ?? 0)],
            ['Fiabilite modele', (string) (($result['reliability_score'] ?? 0) . '/100')],
            ['Modele', (string) ($result['model_path'] ?? '')],
        ]);

        return Command::SUCCESS;
    }
}
