<?php

namespace App\Command;

use App\Service\FraudDetectionService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:train-fraud-detector',
    description: 'Entraîne le modèle IA de détection de fraude',
)]
class TrainFraudDetectorCommand extends Command
{
    public function __construct(
        private FraudDetectionService $fraudDetectionService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $io->title('�Y�� Entraînement du modèle IA - Détection de fraude');
        
        $io->section('Chargement du dataset...');
        
        try {
            $result = $this->fraudDetectionService->train();
            
            $io->success('�o. Modèle entraîné avec succès !');
            $io->table(['Métrique', 'Valeur'], [
                ['Exemples', $result['samples']],
                ['Précision', $result['accuracy'] . '%']
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $io->error('�O Erreur : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}