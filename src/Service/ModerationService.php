<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * Service de modération IA pour analyser le contenu des commentaires
 * 
 * Combine l'analyse basée sur des règles et le Machine Learning (Rubix ML) pour une modération plus efficace
 */
class ModerationService
{
    /** @var array<string, mixed> */
    private array $config;
    private ?MLModerationService $mlModeration;

    public function __construct(
        ParameterBagInterface $parameterBag,
        ?MLModerationService $mlModeration = null
    ) {

        // Configuration par défaut si pas de fichier config
        $this->config = [
            'thresholds' => [
                'auto_approve' => 65,
                'auto_reject' => 25,
            ],
            'blacklist' => [
                'insulte1', 'insulte2', 'grosmot', 'merde', 'con', 'salope', 'pute', 'enculé',
                'fuck', 'shit', 'asshole', 'bitch', 'cunt', 'dick', 'pussy',
                'raciste', 'homophobe', 'fasciste', 'nazi', 'hitler',
                'imbécile', 'idiot', 'stupide', 'débile', 'crétin',
                'ta mère', 'ta-grand-mère', 'enfant de pute',
                'bite', 'chatte', 'nu', 'nue', 'sexe'
            ],
            'spam' => [
                'max_links' => 1,
                'min_length' => 7,
                'max_repetition' => 2,
            ],
            // Nouvelle option pour utiliser l'IA
            'use_ai' => true,
            'ai_weight' => 0.5, // Poids de l'IA dans le score final (0-1)
        ];

        // Charger la config depuis les paramètres si disponible
        try {
            /** @var array<string, mixed>|null $moderationConfig */
            $moderationConfig = $parameterBag->get('moderation');
            if ($moderationConfig && is_array($moderationConfig)) {
                $this->config = array_replace_recursive($this->config, $moderationConfig);
            }
        } catch (\Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException $e) {
            // Parameter doesn't exist, use default config
        }

        // Initialiser le service de modération ML
        $this->mlModeration = $mlModeration;
    }


    /**
     * Analyse le contenu d'un commentaire et retourne le score et le statut
     *
     * @param string $content Le contenu du commentaire
     * @return array{score: float, status: string, reasons: list<string>}
     */
    public function analyze(string $content): array
    {
        $score = 100; // Commence à 100 (bon)
        $reasons = [];

        // 1. Vérifier la longueur minimale
        if (strlen($content) < ($this->config['spam']['min_length'] ?? 7)) {
            $score -= 50;
            $reasons[] = 'Commentaire trop court';
        }

        // 2. Détecter les mots interdits
        $blacklistMatches = $this->detectBlacklistWords($content);
        if (!empty($blacklistMatches)) {
            $score -= count($blacklistMatches) * 50;
            $reasons[] = 'Mots interdits détectés: ' . implode(', ', $blacklistMatches);
        }

        // 3. Détecter le spam par liens
        $linkCount = $this->countLinks($content);
        $maxLinks = $this->config['spam']['max_links'] ?? 1;
        if ($linkCount > $maxLinks) {
            $score -= ($linkCount - $maxLinks) * 15;
            $reasons[] = 'Trop de liens (' . $linkCount . ')';
        }

        // 4. Détecter les répétitions de caractères (amélioré)
        $repetitionScore = $this->detectCharacterRepetition($content);
        if ($repetitionScore > 0) {
            $score -= $repetitionScore;
            $reasons[] = 'Répétitions de caractères excessives';
        }

        // 5. NOUVEAU: Détecter les mots répétés comme "spam spam spam"
        $wordRepetitionPenalty = $this->detectWordRepetition($content);
        if ($wordRepetitionPenalty > 0) {
            $score -= $wordRepetitionPenalty;
            $reasons[] = 'Mots répétés excessivement';
        }

        // 6. NOUVEAU: Détecter les patterns identiques répétés
        $identicalPatternPenalty = $this->detectIdenticalPatterns($content);
        if ($identicalPatternPenalty > 0) {
            $score -= $identicalPatternPenalty;
            $reasons[] = 'Contenu répétitif détecté';
        }

        // 7. Détecter les majuscules excessives
        $uppercaseRatio = $this->calculateUppercaseRatio($content);
        if ($uppercaseRatio > 0.5) {
            $score -= ($uppercaseRatio - 0.5) * 100;
            $reasons[] = 'Majuscules excessives (' . round($uppercaseRatio * 100) . '%)';
        }

        // 8. Détecter les patterns de spam courants
        $spamPatterns = $this->detectSpamPatterns($content);
        if (!empty($spamPatterns)) {
            $score -= count($spamPatterns) * 10;
            $reasons = array_merge($reasons, $spamPatterns);
        }

        // S'assurer que le score reste entre 0 et 100
        $score = max(0, min(100, $score));

        // Déterminer le statut basé sur le score
        $status = $this->determineStatus($score);

        return [
            'score' => round($score, 2),
            'status' => $status,
            'reasons' => $reasons
        ];
    }

    /**
     * Analyse le texte avec les nouvelles règles de modération
     * Combine l'analyse basée sur des règles et le Machine Learning (Rubix ML)
     * Priorité aux règles pour les mots toxiques (blacklist)
     *
     * @param string $text Le texte à analyser
     * @param string|null $context Contexte optionnel (titre du post pour les commentaires)
     * @return array<string, mixed>
     */
    public function analyzeText(string $text, ?string $context = null): array
    {
        $score = 100; // Score de départ
        $reasons = [];
        $mlAnalysis = null;

        // 1. V?RIFICATION PRIORITAIRE: Mots interdits (blacklist)
        $blacklistMatches = $this->detectBlacklistWords($text);
        if (!empty($blacklistMatches)) {
            // Si mots interdits trouvés, rejet immédiat
            $score = 10; // Score très bas
            $reasons[] = 'Mots interdits détectés: ' . implode(', ', $blacklistMatches);
            
            return [
                'score' => $score,
                'status' => 'rejected',
                'reasons' => $reasons,
                'ml_analysis' => null,
                'rule_based_score' => $score,
            ];
        }

        // 2. Détection de la toxicité (autres règles)
        $toxicityPenalty = $this->detectToxicity($text);
        if ($toxicityPenalty > 0) {
            $score -= $toxicityPenalty;
            $reasons[] = 'Toxicité détectée (règles)';
        }

        // 3. Détection du spam (règles)
        $spamPenalty = $this->detectSpam($text);
        if ($spamPenalty > 0) {
            $score -= $spamPenalty;
            $reasons[] = 'Spam détecté (règles)';
        }

        // 4. Détection hors-sujet (pour commentaires uniquement)
        if ($context !== null) {
            $offTopicPenalty = $this->detectOffTopic($text, $context);
            if ($offTopicPenalty > 0) {
                $score -= $offTopicPenalty;
                $reasons[] = 'Hors-sujet';
            }
        }

        // 5. Analyse ML (Rubix ML) - si configurée et activée
        $ruleBasedScore = $score;
        
        if ($this->mlModeration !== null && ($this->config['use_ai'] ?? true)) {
            try {
                $mlResult = $this->mlModeration->analyze($text);
                
                $mlScore = $mlResult['score'];
                $mlAnalysis = [
                    'score' => $mlScore,
                    'flagged' => $mlResult['flagged'],
                    'prediction' => $mlResult['prediction'],
                    'method' => $mlResult['method'],
                    'toxic_probability' => $mlResult['toxic_probability'] ?? null,
                ];
                
                // Combiner les scores (règles + ML) seulement si pas de mots interdits
                $aiWeight = $this->config['ai_weight'] ?? 0.5;
                $score = ($ruleBasedScore * (1 - $aiWeight)) + ($mlScore * $aiWeight);
                
                // Ajouter les raisons du ML si du contenu a été détecté comme toxique
                if ($mlResult['flagged'] && !empty($mlResult['reasons'])) {
                    $reasons = array_merge($reasons, $mlResult['reasons']);
                } elseif ($mlResult['flagged']) {
                    $reasons[] = 'ML détecté: contenu toxique (' . $mlResult['prediction'] . ')';
                }
                
            } catch (\Exception $e) {
                // En cas d'exception, on continue avec le score des règles
                $mlAnalysis = ['error' => $e->getMessage()];
            }
        }

        // S'assurer que le score reste entre 0 et 100
        $score = max(0, min(100, $score));

        // Déterminer le statut basé sur le score
        $status = $this->determineStatus($score);

        return [
            'score' => round($score, 2),
            'status' => $status,
            'reasons' => $reasons,
            'ml_analysis' => $mlAnalysis,
            'rule_based_score' => round($ruleBasedScore, 2),
        ];
    }



    /**
     * Détecte la toxicité dans le texte
     */
    private function detectToxicity(string $text): int
    {
        $penalty = 0;
        $lowerText = strtolower($text);
        $toxicWords = [];

        /** @var list<string> $blacklist */
        $blacklist = $this->config['blacklist'] ?? [];
        
        foreach ($blacklist as $word) {
            if (strpos($lowerText, strtolower($word)) !== false) {
                $toxicWords[] = $word;
            }
        }

        $toxicCount = count($toxicWords);

        if ($toxicCount >= 1) {
            $penalty += 40; // -40 pour 1 mot toxique
        }
        if ($toxicCount >= 2) {
            $penalty += 20; // -60 total pour 2+ mots toxiques
        }

        // Mots très graves (raciste, homophobe)
        $graveWords = ['nègre', 'bougnoule', 'sale race', 'pd', 'pédé'];
        foreach ($graveWords as $graveWord) {
            if (strpos($lowerText, $graveWord) !== false) {
                $penalty = max($penalty, 80); // -80 pour mots graves
                break;
            }
        }

        return $penalty;
    }

    /**
     * Détecte le spam dans le texte
     */
    private function detectSpam(string $text): int
    {
        $penalty = 0;

        // Nombre de liens URL
        $linkCount = preg_match_all('/https?:\/\/[^\s]+/i', $text, $matches);
        $linkCount = is_int($linkCount) ? $linkCount : 0;
        
        $maxLinks = $this->config['spam']['max_links'] ?? 1;
        if ($linkCount > $maxLinks) {
            $penalty += 40;
        }

        // Répétitions de caractères (amélioré pour détecter "ssss" ou "aaaa")
        if (preg_match('/(.)\1{2,}/', $text)) {
            $penalty += 35;
        }

        // NOUVEAU: Détecter les mots répétés comme "spam spam spam"
        $wordRepetitionPenalty = $this->detectWordRepetition($text);
        if ($wordRepetitionPenalty > 0) {
            $penalty += $wordRepetitionPenalty;
        }

        // NOUVEAU: Détecter les patterns de spam courants (tous identiques ou quasi-identiques)
        $identicalPatternPenalty = $this->detectIdenticalPatterns($text);
        if ($identicalPatternPenalty > 0) {
            $penalty += $identicalPatternPenalty;
        }

        // Majuscules excessives (seulement si vraiment excessif)
        $uppercaseRatio = $this->calculateUppercaseRatio($text);
        if ($uppercaseRatio > 0.7) {
            $penalty += 15;
        }

        // Texte trop court
        $minLength = $this->config['spam']['min_length'] ?? 7;
        if (strlen($text) < $minLength) {
            $penalty += 50;
        }

        // Contenu répétitif
        if ($this->isRepetitiveContent($text)) {
            $penalty += 35;
        }

        return $penalty;
    }

    /**
     * Détecte les mots répétés comme "spam spam spam"
     */
    private function detectWordRepetition(string $text): int
    {
        $penalty = 0;
        
        // Extraire les mots
        $matches = @preg_match_all('/\b(\w+)\b/', strtolower($text), $pregMatches);
        
        if ($matches === false || $matches === 0 || count($pregMatches) < 2) {
            return 0;
        }
        
        $words = $pregMatches[1];
        
        if (count($words) < 3) {
            return 0;
        }
        
        // Compter les répétitions consécutives de mots identiques
        $consecutiveRepeats = 0;
        $maxConsecutive = 0;
        
        for ($i = 1; $i < count($words); $i++) {
            if ($words[$i] === $words[$i-1]) {
                $consecutiveRepeats++;
                $maxConsecutive = max($maxConsecutive, $consecutiveRepeats);
            } else {
                $consecutiveRepeats = 0;
            }
        }
        
        // Si un mot est répété 3+ fois consécutivement
        if ($maxConsecutive >= 2) {
            $penalty += 50;
        }
        
        // Compter les occurrences totales de chaque mot
        $wordCounts = array_count_values($words);
        $totalWords = count($words);
        
        // Si un seul mot représente plus de 50% du texte
        foreach ($wordCounts as $word => $count) {
            if ($count / $totalWords > 0.5 && strlen($word) > 2) {
                $penalty += 40;
                break;
            }
        }
        
        return $penalty;
    }

    /**
     * Détecte les patterns identiques ou quasi-identiques répétés
     */
    private function detectIdenticalPatterns(string $text): int
    {
        $penalty = 0;
        
        // Découper en mots
        $matches = @preg_match_all('/\b(\w+)\b/', strtolower($text), $pregMatches);
        
        if ($matches === false || $matches === 0 || count($pregMatches) < 2) {
            return 0;
        }
        
        $words = $pregMatches[1];
        
        if (count($words) < 3) {
            return 0;
        }
        
        // Si le texte entier ou presque est composé d'un seul mot répété
        $uniqueWords = array_unique($words);
        $ratio = count($uniqueWords) / count($words);
        
        // Si moins de 20% des mots sont uniques, c'est du spam
        if ($ratio < 0.2 && count($words) >= 5) {
            $penalty += 50;
        }
        
        // Détecter les patterns courts répétés (comme "spam spam")
        $shortWords = array_filter($words, fn($w) => strlen($w) >= 3 && strlen($w) <= 6);
        
        if (!empty($shortWords)) {
            $shortWordCounts = array_count_values($shortWords);
            foreach ($shortWordCounts as $word => $count) {
                // Si un mot de 3-6 lettres apparaît 5+ fois
                if ($count >= 5) {
                    $penalty += 30;
                }
                // Si un mot de 3-6 lettres apparaît 8+ fois
                if ($count >= 8) {
                    $penalty += 20; // Bonus
                }
            }
        }
        
        return $penalty;
    }

    /**
     * Détecte si le commentaire est hors-sujet
     */
    private function detectOffTopic(string $commentContent, string $postTitle): int
    {
        // Calcul de similarité simple basée sur les mots communs
        $commentWordsResult = str_word_count(strtolower($commentContent), 1);
        $commentWords = is_array($commentWordsResult) ? $commentWordsResult : [];
        
        $titleWordsResult = str_word_count(strtolower($postTitle), 1);
        $titleWords = is_array($titleWordsResult) ? $titleWordsResult : [];
        
        $commentWords = array_unique($commentWords);
        $titleWords = array_unique($titleWords);

        $commonWords = array_intersect($commentWords, $titleWords);
        $similarity = count($commonWords) / max(count($titleWords), 1);

        if ($similarity < 0.2) {
            return 15; // -15 points si similarité < 20%
        }

        return 0;
    }

    /**
     * Vérifie si le contenu est répétitif
     */
    private function isRepetitiveContent(string $text): bool
    {
        $sentences = preg_split('/[.!?]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($sentences === false) {
            return false;
        }
        $trimmedSentences = [];
        foreach ($sentences as $sentence) {
            $trimmed = trim($sentence);
            if ($trimmed !== '') {
                $trimmedSentences[] = $trimmed;
            }
        }
        $uniqueSentences = array_unique($trimmedSentences);

        return count($trimmedSentences) > count($uniqueSentences) * 2;
    }

    /**
     * Détecte les mots de la blacklist (legacy)
     *
     * @return list<string>
     */
    private function detectBlacklistWords(string $content): array
    {
        $matches = [];
        $lowerContent = strtolower($content);

        /** @var list<string> $blacklist */
        $blacklist = $this->config['blacklist'] ?? [];
        
        foreach ($blacklist as $word) {
            if (strpos($lowerContent, strtolower($word)) !== false) {
                $matches[] = $word;
            }
        }

        return $matches;
    }

    /**
     * Compte le nombre de liens dans le contenu
     */
    private function countLinks(string $content): int
    {
        $pattern = '/https?:\/\/[^\s]+/i';
        $result = preg_match_all($pattern, $content, $matches);
        return is_int($result) ? $result : 0;
    }

    /**
     * Détecte les répétitions de caractères
     */
    private function detectCharacterRepetition(string $content): int
    {
        $score = 0;

        // Répétitions de 4 caractères identiques ou plus
        if (preg_match('/(.)\1{3,}/', $content)) {
            $score += 20;
        }

        // Répétitions de 3 caractères identiques
        if (preg_match('/(.)\1{2,}/', $content)) {
            $score += 10;
        }

        return $score;
    }

    /**
     * Calcule le ratio de majuscules
     */
    private function calculateUppercaseRatio(string $content): float
    {
        if (empty($content)) {
            return 0;
        }

        $uppercaseCount = 0;
        $totalLetters = 0;

        for ($i = 0; $i < strlen($content); $i++) {
            $char = $content[$i];
            if (ctype_alpha($char)) {
                $totalLetters++;
                if (ctype_upper($char)) {
                    $uppercaseCount++;
                }
            }
        }

        return $totalLetters > 0 ? $uppercaseCount / $totalLetters : 0;
    }

    /**
     * Détecte les patterns de spam courants
     *
     * @return list<string>
     */
    private function detectSpamPatterns(string $content): array
    {
        $patterns = [];

        // Détecter les numéros de téléphone
        if (preg_match('/\b\d{3}[-.]?\d{3}[-.]?\d{4}\b/', $content)) {
            $patterns[] = 'Numéro de téléphone détecté';
        }

        // Détecter les emails
        if (preg_match('/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b/', $content)) {
            $patterns[] = 'Adresse email détectée';
        }

        // Détecter les URLs courtes suspectes
        if (preg_match('/\b(bit\.ly|tinyurl\.com|goo\.gl|t\.co|is\.gd)\b/i', $content)) {
            $patterns[] = 'URL courte suspecte';
        }

        return $patterns;
    }

    /**
     * Détermine le statut basé sur le score
     */
    private function determineStatus(float $score): string
    {
        $autoApprove = $this->config['thresholds']['auto_approve'] ?? 65;
        $autoReject = $this->config['thresholds']['auto_reject'] ?? 25;
        
        if ($score >= $autoApprove) {
            return 'approved';
        } elseif ($score <= $autoReject) {
            return 'rejected';
        } else {
            return 'pending';
        }
    }

    /**
     * Met à jour la configuration
     *
     * @param array<string, mixed> $newConfig
     */
    public function updateConfig(array $newConfig): void
    {
        $this->config = array_merge($this->config, $newConfig);
    }

    /**
     * Obtient la configuration actuelle
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        return $this->config;
    }
}
