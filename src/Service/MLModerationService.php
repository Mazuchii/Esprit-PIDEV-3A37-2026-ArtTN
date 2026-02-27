<?php

namespace App\Service;

use Rubix\ML\Classifiers\RandomForest;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\Datasets\Labeled;
use Rubix\ML\Datasets\Unlabeled;

/**
 * Service de modération utilisant Machine Learning (Rubix ML)
 * Remplace les APIs externes (OpenAI, Google Perspective)
 */
class MLModerationService
{
    private string $modelPath;
    private array $blacklist;
    private array $toxicWords;
    
    public function __construct()
    {
        $this->modelPath = __DIR__ . '/../../var/models/moderation_ml.model';
        $this->blacklist = [
            'insulte1', 'insulte2', 'grosmot', 'merde', 'con', 'salope', 'pute', 'enculé',
            'fuck', 'shit', 'asshole', 'bitch', 'cunt', 'dick', 'pussy', 'nègre', 'bougnoule',
            'pd', 'pédé', 'salope', 'connard', 'connasse', 'enculé', 'fils de pute'
        ];
        $this->toxicWords = [
            'stupid', 'idiot', 'moron', 'dumb', 'hate', 'kill', 'die', 'death', 'violence',
            'attack', 'threat', 'harass', 'bully', 'abuse', 'offensive', 'discriminat'
        ];
    }
    
    /**
     * Entraîner le modèle ML avec des données d'exemple
     */
    public function train(): array
    {
        // Créer un dataset d'entraînement synthétique
        $trainingData = $this->generateTrainingData();
        
        $samples = [];
        $labels = [];
        
        foreach ($trainingData as $data) {
            $features = $this->extractFeatures($data['text']);
            $samples[] = $features;
            $labels[] = $data['label']; // 'safe' ou 'toxic'
        }
        
        $dataset = new Labeled($samples, $labels);
        
        // Créer et entraîner le modèle RandomForest
        $estimator = new RandomForest(new ClassificationTree(3), 50);
        $estimator->train($dataset);
        
        // Sauvegarder le modèle
        if (!is_dir(dirname($this->modelPath))) {
            mkdir(dirname($this->modelPath), 0755, true);
        }
        
        file_put_contents($this->modelPath, serialize($estimator));
        
        // �?valuer le modèle
        $predictions = $estimator->predict($dataset);
        $correct = 0;
        $total = count($labels);
        
        foreach ($predictions as $i => $prediction) {
            if ($prediction === $labels[$i]) {
                $correct++;
            }
        }
        
        return [
            'samples' => $total,
            'accuracy' => round(($correct / $total) * 100, 2),
            'model_path' => $this->modelPath
        ];
    }
    
    /**
     * Analyser le contenu et retourner un score de modération
     */
    public function analyze(string $content): array
    {
        if (!file_exists($this->modelPath)) {
            // Si pas de modèle, utiliser l'analyse basée sur les règles
            return $this->ruleBasedAnalysis($content);
        }
        
        try {
            $estimator = unserialize(file_get_contents($this->modelPath));
            
            $features = $this->extractFeatures($content);
            $dataset = new Unlabeled([$features]);
            
            $prediction = $estimator->predict($dataset)[0];
            $probabilities = $estimator->proba($dataset)[0];
            
            // Calculer le score (0-100)
            $toxicProbability = $probabilities['toxic'] ?? 0.5;
            $score = round((1 - $toxicProbability) * 100, 2);
            
            $flagged = ($prediction === 'toxic' || $toxicProbability > 0.5);
            
            return [
                'score' => $score,
                'flagged' => $flagged,
                'prediction' => $prediction,
                'toxic_probability' => round($toxicProbability * 100, 2),
                'method' => 'ml',
                'features' => $features
            ];
            
        } catch (\Exception $e) {
            // En cas d'erreur, utiliser l'analyse basée sur les règles
            return $this->ruleBasedAnalysis($content);
        }
    }
    
    /**
     * Analyse basée sur les règles (fallback)
     */
    private function ruleBasedAnalysis(string $content): array
    {
        $score = 100;
        $reasons = [];
        
        $lowerContent = strtolower($content);
        
        // 1. Détecter les mots interdits
        $toxicCount = 0;
        foreach ($this->blacklist as $word) {
            if (strpos($lowerContent, strtolower($word)) !== false) {
                $toxicCount++;
                $reasons[] = "Mot toxique détecté: $word";
            }
        }
        
        if ($toxicCount > 0) {
            $score -= min($toxicCount * 25, 75);
        }
        
        // 2. Détecter les mots toxiques anglais
        foreach ($this->toxicWords as $word) {
            if (strpos($lowerContent, $word) !== false) {
                $score -= 15;
                $reasons[] = "Mot toxique détecté: $word";
            }
        }
        
        // 3. Analyser les caractéristiques du texte
        $features = $this->extractFeatures($content);
        
        // Trop de majuscules (seulement si vraiment excessif)
        if ($features[3] > 0.8) {
            $score -= 10;
            $reasons[] = "Trop de majuscules";
        }

        
        // Trop de liens
        if ($features[4] > 2) {
            $score -= 15;
            $reasons[] = "Trop de liens";
        }
        
        // Texte trop court
        if ($features[0] < 5) {
            $score -= 30;
            $reasons[] = "Texte trop court";
        }
        
        // Répétitions excessives
        if ($features[5] > 0.3) {
            $score -= 10;
            $reasons[] = "Répétitions excessives";
        }
        
        $score = max(0, min(100, $score));
        $flagged = ($score < 50);
        
        return [
            'score' => $score,
            'flagged' => $flagged,
            'prediction' => $flagged ? 'toxic' : 'safe',
            'toxic_probability' => round((100 - $score) / 100, 2),
            'method' => 'rules',
            'reasons' => $reasons,
            'features' => $features
        ];
    }
    
    /**
     * Extraire les caractéristiques du texte pour le ML
     */
    private function extractFeatures(string $text): array
    {
        $lowerText = strtolower($text);
        
        // 1. Longueur du texte
        $length = strlen($text);
        
        // 2. Nombre de mots
        $wordCount = str_word_count($text);
        
        // 3. Nombre de mots toxiques
        $toxicWordCount = 0;
        foreach (array_merge($this->blacklist, $this->toxicWords) as $word) {
            $toxicWordCount += substr_count($lowerText, strtolower($word));
        }
        
        // 4. Ratio de majuscules
        $uppercaseCount = 0;
        $totalLetters = 0;
        for ($i = 0; $i < strlen($text); $i++) {
            $char = $text[$i];
            if (ctype_alpha($char)) {
                $totalLetters++;
                if (ctype_upper($char)) {
                    $uppercaseCount++;
                }
            }
        }
        $uppercaseRatio = $totalLetters > 0 ? $uppercaseCount / $totalLetters : 0;
        
        // 5. Nombre de liens
        $linkCount = preg_match_all('/https?:\/\/[^\s]+/i', $text);
        
        // 6. Ratio de caractères spéciaux répétés
        $repetitionScore = 0;
        if (preg_match('/(.)\1{3,}/', $text)) {
            $repetitionScore = 0.5;
        } elseif (preg_match('/(.)\1{2,}/', $text)) {
            $repetitionScore = 0.3;
        }
        
        // 7. Nombre de points d'exclamation
        $exclamationCount = substr_count($text, '!');
        
        // 8. Nombre de mots en majuscules
        $allCapsWords = preg_match_all('/\b[A-Z]{3,}\b/', $text);
        
        return [
            $length,
            $wordCount,
            $toxicWordCount,
            $uppercaseRatio,
            $linkCount,
            $repetitionScore,
            $exclamationCount,
            $allCapsWords
        ];
    }
    
    /**
     * Générer des données d'entraînement synthétiques
     */
    private function generateTrainingData(): array
    {
        $safeExamples = [
            'Bonjour, merci pour cette information très utile !',
            'J\'adore cette �"uvre d\'art, elle est magnifique.',
            'Pouvez-vous m\'expliquer comment fonctionne ce technique ?',
            'Super article, très bien écrit et informatif.',
            'Merci beaucoup pour votre aide, c\'est très gentil.',
            'Cette exposition est vraiment intéressante, je recommande.',
            'Bravo pour ce travail remarquable !',
            'J\'ai appris beaucoup de choses grâce à vous.',
            'Quelle belle créativité, félicitations !',
            'Le musée est ouvert jusqu\'à 18h ce weekend.',
            'J\'aimerais participer à cet atelier de peinture.',
            'Les couleurs de ce tableau sont sublimes.',
            'Merci pour cette critique constructive.',
            'Cette sculpture est impressionnante.',
            'Je vais visiter cette galerie demain.',
            'Le ART moderne est fascinant',
            'J\'aime beaucoup le ART abstrait',
            'Le ART contemporain évolue constamment',
            'Cette �"uvre de ART est remarquable',
            'Le ART digital est l\'avenir',
            'J\'étudie le ART à l\'université',
            'Le ART baroque est magnifique',
            'Cette galerie expose du ART moderne',
            'Le ART de rue est très populaire',
            'J\'admire le ART impressionniste',
        ];

        
        $toxicExamples = [
            'C\'est de la merde ce site, tous des cons !',
            'Va te faire foutre espèce d\'idiot !',
            'SALOPE TU SAIS RIEN FAIRE',
            'fuck shit asshole bitch',
            'Tu es vraiment stupide et ignorant',
            'CONNARD VA MOURIR',
            'Cette �"uvre est nulle comme son créateur',
            'PUTE DE MERDE JE VAIS TE TUER',
            'Idiot du village, retourne à l\'école',
            'Gros naze, personne ne t\'aime',
            'Fils de pute, va te faire enculer',
            'Sale race, tu ne mérites pas de vivre',
            'PD de merde, casse-toi',
            'Bougnoule va, retourne dans ton pays',
            'Connasse, t\'es trop conne pour comprendre',
        ];
        
        $data = [];
        
        foreach ($safeExamples as $text) {
            $data[] = ['text' => $text, 'label' => 'safe'];
        }
        
        foreach ($toxicExamples as $text) {
            $data[] = ['text' => $text, 'label' => 'toxic'];
        }
        
        // Ajouter des variations
        for ($i = 0; $i < 5; $i++) {
            foreach ($safeExamples as $text) {
                $data[] = ['text' => $text . ' !', 'label' => 'safe'];
            }
            foreach ($toxicExamples as $text) {
                $data[] = ['text' => strtoupper($text), 'label' => 'toxic'];
            }
        }
        
        return $data;
    }
    
    /**
     * Vérifier si le modèle est entraîné
     */
    public function isTrained(): bool
    {
        return file_exists($this->modelPath);
    }
    
    /**
     * Obtenir les statistiques du modèle
     */
    public function getStats(): array
    {
        if (!file_exists($this->modelPath)) {
            return [
                'trained' => false,
                'message' => 'Le modèle n\'est pas encore entraîné. Exécutez: php bin/console app:train-moderation'
            ];
        }
        
        return [
            'trained' => true,
            'model_size' => round(filesize($this->modelPath) / 1024, 2) . ' KB',
            'last_trained' => date('d/m/Y H:i', filemtime($this->modelPath)),
            'model_path' => $this->modelPath
        ];
    }
}
