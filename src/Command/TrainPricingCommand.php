<?php

namespace App\Command;

use App\Entity\Evenement;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Phpml\Regression\SVR;
use Phpml\SupportVectorMachine\Kernel;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:train-pricing',
    description: 'Entraîne le modèle IA de tarification dynamique',
)]
class TrainPricingCommand extends Command
{
    private string $modelPath;
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->modelPath = __DIR__ . '/../../var/ai/pricing_model.pkl';
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $io->title('💰 Entraînement du modèle IA - Tarification Dynamique');
        
        // Créer le répertoire si nécessaire
        $dir = dirname($this->modelPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        
        $io->section('Récupération des données historiques...');
        
        // CORRECTION: utiliser date_evenement (avec underscore) dans la requête DQL
        $reservations = $this->entityManager->createQueryBuilder()
            ->select('r, e')
            ->from(Reservation::class, 'r')
            ->join('r.evenement', 'e')
            ->where('r.statut = :statut')
            ->andWhere('r.prixTotal IS NOT NULL')
            ->andWhere('r.nbPlaces > 0')
            ->andWhere('e.date_evenement IS NOT NULL')
            ->setParameter('statut', 'acceptée')
            ->getQuery()
            ->getResult();

        if (count($reservations) < 10) {
            $io->warning('Pas assez de données pour entraîner le modèle.');
            $io->info('Nous allons créer des données synthétiques pour la démonstration.');
            
            // Créer des données synthétiques pour la démo
            $data = $this->generateSyntheticData($io);
            $samples = $data['samples'];
            $targets = $data['targets'];
        } else {
            $io->success(count($reservations) . ' réservations trouvées');
            
            // Extraire les features et targets
            $samples = [];
            $targets = [];
            
            foreach ($reservations as $reservation) {
                $evenement = $reservation->getEvenement();
                if ($evenement === null) {
                    continue;
                }
                
                // Feature 1: Jours avant l'événement
                // Utiliser getDateEvenement() comme défini dans l'entité
                $now = new \DateTime();
                $dateEvenement = $evenement->getDateEvenement();
                
                if ($dateEvenement === null || $dateEvenement <= $now) {
                    continue; // Événement passé ou date null
                }
                
                $joursRestants = (int) $dateEvenement->diff($now)->days;
                
                // Feature 2: Taux de remplissage au moment de la réservation
                $tauxRemplissage = $this->calculateTauxRemplissage($evenement);
                
                // Feature 3: Type d'événement (catégorie encodée)
                $typeEvenement = $this->encodeCategory($evenement->getCategorie());
                
                // Target: Prix par place
                $prixParPlace = $reservation->getPrixTotal() / $reservation->getNbPlaces();
                
                $samples[] = [$joursRestants, $tauxRemplissage, $typeEvenement];
                $targets[] = $prixParPlace;
            }
            
            $io->success(count($samples) . ' échantillons préparés');
        }

        // Vérifier et supprimer les doublons
        $io->section('Vérification des données...');
        $uniqueData = $this->removeDuplicates($samples, $targets);
        $samples = $uniqueData['samples'];
        $targets = $uniqueData['targets'];
        $io->info(count($samples) . ' échantillons uniques après déduplication');

        if (count($samples) < 5) {
            $io->error('Pas assez de données uniques pour entraîner le modèle.');
            return Command::FAILURE;
        }

        $io->section('Entraînement du modèle SVR (Support Vector Regression)...');
        
        try {
            // Utiliser SVR au lieu de LeastSquares - plus robuste face aux matrices singulières
            // SVR avec kernel RBF (Radial Basis Function)
            $regression = new SVR(Kernel::RBF);
            $regression->train($samples, $targets);
            
            // Sauvegarder le modèle avec serialize
            $serialized = serialize($regression);
            file_put_contents($this->modelPath, $serialized);
            
            $io->success('✅ Modèle SVR entraîné et sauvegardé avec succès!');
            
            $fileSize = round(filesize($this->modelPath) / 1024, 2);
            $io->table(['Métrique', 'Valeur'], [
                ['Échantillons', count($samples)],
                ['Modèle', 'SVR (Kernel RBF)'],
                ['Fichier', $this->modelPath],
                ['Taille', $fileSize . ' KB']
            ]);
            
            // Test de prédiction
            $io->section('Test de prédiction');
            $testSample = [7, 50, 50]; // 7 jours, 50% remplissage, catégorie moyenne
            $predictedPrice = $regression->predict($testSample);
            $io->info("Prix prédit pour 7 jours, 50% remplissage: " . round($predictedPrice, 2) . " TND");
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $io->error('❌ Erreur lors de l\'entraînement: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Supprime les doublons des échantillons
     */
    private function removeDuplicates(array $samples, array $targets): array
    {
        $uniqueSamples = [];
        $uniqueTargets = [];
        $seen = [];
        
        for ($i = 0; $i < count($samples); $i++) {
            $sampleKey = implode(',', $samples[$i]);
            
            if (!isset($seen[$sampleKey])) {
                $seen[$sampleKey] = true;
                $uniqueSamples[] = $samples[$i];
                $uniqueTargets[] = $targets[$i];
            }
        }
        
        return ['samples' => $uniqueSamples, 'targets' => $uniqueTargets];
    }

    /**
     * Calcule le taux de remplissage actuel
     */
    private function calculateTauxRemplissage(Evenement $evenement): float
    {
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
        
        if ($nbPlaces === 0) {
            return 0;
        }

        return round(($totalReserved / $nbPlaces) * 100, 2);
    }

    /**
     * Encode la catégorie en valeur numérique
     */
    private function encodeCategory(?string $categorie): int
    {
        if ($categorie === null) {
            return 50;
        }
        
        $hash = 0;
        $categorie = strtolower($categorie);
        
        for ($i = 0; $i < strlen($categorie); $i++) {
            $hash += ord($categorie[$i]);
        }
        
        return $hash % 100;
    }

    /**
     * Génère des données synthétiques avec variations aléatoires pour éviter la matrice singulière
     * Retourne un tableau avec 'samples' et 'targets'
     */
    private function generateSyntheticData(SymfonyStyle $io): array
    {
        $io->info('Génération de données synthétiques avec variations...');
        
        $samples = [];
        $targets = [];
        $basePrice = 50; // Prix de base
        
        // Générer plus d'échantillons avec des variations aléatoires
        $numSamples = 200; // Plus d'échantillons pour la diversité
        
        for ($i = 0; $i < $numSamples; $i++) {
            // Générer des features avec bruit aléatoire
            $jours = rand(1, 90);
            $taux = rand(5, 100);
            $categorie = rand(20, 80);
            
            // Ajouter du bruit aux features
            $joursBruit = $jours + rand(-5, 5);
            $tauxBruit = max(0, min(100, $taux + rand(-5, 5)));
            $categorieBruit = max(0, min(100, $categorie + rand(-10, 10)));
            
            // Calculer le prix selon les règles
            $multiplicateurTemps = 1;
            if ($joursBruit < 7) {
                $multiplicateurTemps = 1.3;
            } elseif ($joursBruit < 14) {
                $multiplicateurTemps = 1.15;
            } elseif ($joursBruit < 30) {
                $multiplicateurTemps = 1.05;
            } elseif ($joursBruit > 60) {
                $multiplicateurTemps = 0.9;
            }
            
            $multiplicateurRemplissage = 1 + ($tauxBruit / 100) * 0.5;
            $prixCalcule = $basePrice * $multiplicateurTemps * $multiplicateurRemplissage;
            
            // Ajouter du bruit au prix (±20%)
            $bruit = (rand(-200, 200) / 1000);
            $prixFinal = $prixCalcule * (1 + $bruit);
            
            // Prix minimum réaliste
            $prixFinal = max(15, min(200, $prixFinal));
            
            $samples[] = [
                (int)$joursBruit, 
                round($tauxBruit, 1), 
                (int)$categorieBruit
            ];
            $targets[] = round($prixFinal, 2);
        }
        
        // Supprimer les doublons
        $uniqueData = $this->removeDuplicates($samples, $targets);
        $samples = $uniqueData['samples'];
        $targets = $uniqueData['targets'];
        
        $io->success(count($samples) . ' échantillons synthétiques uniques générés');
        
        return ['samples' => $samples, 'targets' => $targets];
    }
}
