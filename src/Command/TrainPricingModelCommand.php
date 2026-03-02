<?php

namespace App\Command;

use App\Entity\Evenement;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Phpml\Regression\LeastSquares;
use Phpml\ModelManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:train-pricing',
    description: 'Entraîne le modèle de régression pour prédire le prix optimal des sièges',
)]
class TrainPricingModelCommand extends Command
{
    private EntityManagerInterface $entityManager;
    private string $projectDir;

    public function __construct(EntityManagerInterface $entityManager, string $kernelProjectDir = null)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->projectDir = $kernelProjectDir ?? dirname(__DIR__, 2);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('🎯 Entraînement du modèle de tarification IA');

        // Récupérer les données historiques des réservations
        $io->section('📊 Récupération des données historiques...');
        
        $reservations = $this->entityManager->getRepository(Reservation::class)->findBy([
            'statut' => 'acceptée'
        ]);

        if (empty($reservations)) {
            $io->warning('Aucune réservation trouvée. Utilisation de données d\'entraînement par défaut.');
            $samples = [
                [30, 10], [20, 30], [10, 60], [5, 85], [1, 95], [15, 45], [7, 75], [3, 90]
            ];
            $targets = [20, 25, 35, 45, 50, 30, 40, 48];
        } else {
            $io->info(sprintf('%d réservations trouvées', count($reservations)));
            
            $samples = [];
            $targets = [];
            
            foreach ($reservations as $reservation) {
                $evenement = $reservation->getEvenement();
                if (!$evenement) continue;
                
                // Features: [nombre_jours_avant_evenement, taux_remplissage_actuel]
                $dateEvenement = $evenement->getDateEvenement();
                $dateReservation = $reservation->getDateReservation();
                
                if (!$dateEvenement || !$dateReservation) continue;
                
                $joursAvant = (int)(($dateEvenement->getTimestamp() - $dateReservation->getTimestamp()) / (24 * 60 * 60));
                
                // Calculer le taux de remplissage actuel de l'événement
                $totalReserved = $this->entityManager->createQueryBuilder()
                    ->select('SUM(r.nbPlaces)')
                    ->from(Reservation::class, 'r')
                    ->where('r.evenement = :evenement')
                    ->andWhere('r.statut = :statut')
                    ->setParameter('evenement', $evenement)
                    ->setParameter('statut', 'acceptée')
                    ->getQuery()
                    ->getSingleScalarResult() ?? 0;
                
                $nbPlaces = $evenement->getNbPlaces();
                if ($nbPlaces <= 0) continue;
                
                $tauxRemplissage = ($totalReserved / $nbPlaces) * 100;
                
                // Target: prix_final_paye (prix par place)
                $prixTotal = $reservation->getPrixTotal();
                $nbPlacesReservees = $reservation->getNbPlaces();
                
                if ($nbPlacesReservees <= 0) continue;
                
                $prixParPlace = $prixTotal / $nbPlacesReservees;
                
                // Filtrer les données aberrantes
                if ($joursAvant < 0 || $joursAvant > 365) continue;
                if ($tauxRemplissage < 0 || $tauxRemplissage > 100) continue;
                if ($prixParPlace < 0 || $prixParPlace > 10000) continue;
                
                $samples[] = [$joursAvant, $tauxRemplissage];
                $targets[] = $prixParPlace;
            }
            
            // Si pas assez de données, utiliser les données par défaut
            if (count($samples) < 5) {
                $io->warning('Pas assez de données valides. Utilisation de données d\'entraînement par défaut.');
                $samples = [
                    [30, 10], [20, 30], [10, 60], [5, 85], [1, 95], [15, 45], [7, 75], [3, 90]
                ];
                $targets = [20, 25, 35, 45, 50, 30, 40, 48];
            }
        }

        $io->success(sprintf('%d échantillons collectés pour l\'entraînement', count($samples)));

        // Entraîner le modèle de régression linéaire
        $io->section('🧠 Entraînement du modèle LeastSquares...');
        
        $regression = new LeastSquares();
        $regression->train($samples, $targets);
        
        $io->success('Modèle entraîné avec succès!');

        // Sauvegarder le modèle
        $io->section('💾 Sauvegarde du modèle...');
        
        $modelPath = $this->projectDir . '/var/ai/pricing_model.pkl';
        
        $modelManager = new ModelManager();
        $modelManager->saveToFile($regression, $modelPath);
        
        $io->success(sprintf('Modèle sauvegardé dans: %s', $modelPath));

        // Afficher quelques métriques
        $io->section('📈 Métriques du modèle');
        
        // Test simple sur quelques échantillons
        $testSamples = [
            [30, 20],  // 30 jours avant, 20% remplissage
            [10, 50],  // 10 jours avant, 50% remplissage
            [3, 80],   // 3 jours avant, 80% remplissage
        ];
        
        foreach ($testSamples as $sample) {
            $predictedPrice = $regression->predict($sample);
            $io->writeln(sprintf(
                'Jours: %d, Remplissage: %d%% ➜ Prix prédit: %.2f TND',
                $sample[0], $sample[1], $predictedPrice
            ));
        }

        $io->success('✅ Entraînement terminé avec succès!');

        return Command::SUCCESS;
    }
}
