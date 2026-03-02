<?php

namespace App\Service;

use App\Entity\DemandeJob;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\Classifiers\RandomForest;
use Rubix\ML\Datasets\Labeled;
use Rubix\ML\Datasets\Unlabeled;

class CvAnalysisService
{
    private const MIN_RELIABLE_TRAIN_SAMPLES = 20;
    private const MIN_RELIABLE_VALIDATION_SAMPLES = 6;
    private const MIN_RELIABLE_SCORE = 70;

    public function __construct(
        private string $projectDir,
        private string $pythonBinary = 'python',
        private string $cvAnalyzerScript = ''
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function analyzeDemandeJob(DemandeJob $demandeJob): array
    {
        if (!$demandeJob->getCvUrl()) {
            return [
                'success' => false,
                'error' => 'Aucun CV trouve pour cette candidature.',
            ];
        }

        $cvPath = $this->projectDir . '/public/uploads/cv/' . $demandeJob->getCvUrl();
        if (!is_file($cvPath)) {
            return [
                'success' => false,
                'error' => 'Le fichier CV est introuvable.',
            ];
        }

        $offre = $demandeJob->getOffre();
        $jobTitle = $offre?->getTitre() ?? '';
        $jobDescription = $offre?->getDescription() ?? '';

        $extract = $this->extractTextFromPdf($cvPath);
        $extractText = $extract['text'];
        $cvText = is_string($extractText) ? trim($extractText) : '';
        if ($cvText === '') {
            $tools = $this->detectTools();
            $missing = [];
            if (!$tools['pdftotext']) {
                $missing[] = 'pdftotext';
            }
            if (!$tools['pdftoppm']) {
                $missing[] = 'pdftoppm';
            }
            if (!$tools['tesseract']) {
                $missing[] = 'tesseract';
            }

            $hint = '';
            if (!empty($missing)) {
                $hint = ' Outils manquants: ' . implode(', ', $missing) . '.';
            }

            return [
                'success' => false,
                'error' => 'Impossible d\'extraire le texte du CV (PDF/OCR).' . $hint,
                'extraction_method' => $extract['method'],
            ];
        }

        $prediction = $this->predictWithTrainedModel($cvText, $jobTitle, $jobDescription);
        if (!($prediction['success'] ?? false)) {
            return [
                'success' => false,
                'error' => (string) ($prediction['error'] ?? 'Modele CV non disponible.'),
                'hint' => 'Entrainez le modele: php bin/console app:train-cv-model',
                'extraction_method' => $extract['method'],
                'text_length' => mb_strlen($cvText),
            ];
        }

        return array_merge($prediction, [
            'success' => true,
            'extraction_method' => $extract['method'],
            'text_length' => mb_strlen($cvText),
            'engine' => 'cv_trained_model',
        ]);
    }

    /**
     * @param iterable<DemandeJob> $demandeJobs
     * @return array<string, mixed>
     */
    public function trainCvModel(iterable $demandeJobs): array
    {
        $samples = [];
        $labels = [];
        $used = 0;
        $skipped = 0;

        foreach ($demandeJobs as $demandeJob) {
            if (!$demandeJob instanceof DemandeJob) {
                $skipped++;
                continue;
            }

            $status = mb_strtolower(trim((string) $demandeJob->getStatus()));
            if (!in_array($status, ['accepted', 'declined'], true)) {
                $skipped++;
                continue;
            }

            $offre = $demandeJob->getOffre();
            $jobTitle = $offre?->getTitre() ?? '';
            $jobDescription = $offre?->getDescription() ?? '';

            $cvText = '';
            $cvUrl = trim((string) $demandeJob->getCvUrl());
            if ($cvUrl !== '') {
                $cvPath = $this->projectDir . '/public/uploads/cv/' . $cvUrl;
                if (is_file($cvPath)) {
                    $extract = $this->extractTextFromPdf($cvPath);
                    $cvText = trim((string) ($extract['text'] ?? ''));
                }
            }

            if ($cvText === '') {
                $letter = trim((string) $demandeJob->getLettreMotivation());
                if ($letter !== '') {
                    // Fallback training text when historical records have no stored CV file.
                    $cvText = $letter . ' ' . $jobTitle . ' ' . $jobDescription;
                }
            }

            if ($cvText === '') {
                $skipped++;
                continue;
            }

            $samples[] = $this->extractCvFeatures($cvText, $jobTitle, $jobDescription);
            $labels[] = $status === 'accepted' ? 'accepted' : 'declined';
            $used++;
        }

        if ($used < 10) {
            return [
                'success' => false,
                'error' => 'Pas assez de donnees etiquetees pour entrainer le modele CV.',
                'used_samples' => $used,
                'skipped_samples' => $skipped,
            ];
        }

        $classCounts = array_count_values($labels);
        $acceptedCount = (int) ($classCounts['accepted'] ?? 0);
        $declinedCount = (int) ($classCounts['declined'] ?? 0);
        if ($acceptedCount < 5 || $declinedCount < 5) {
            return [
                'success' => false,
                'error' => 'Dataset desequilibre: au moins 5 exemples accepted et 5 declined sont requis.',
                'used_samples' => $used,
                'skipped_samples' => $skipped,
                'class_distribution' => $classCounts,
            ];
        }

        [$trainSamples, $trainLabels, $validSamples, $validLabels] = $this->stratifiedSplit($samples, $labels, 0.25);
        $minTrainSamples = $used >= 16 ? 8 : 6;
        $minValidationSamples = $used >= 16 ? 4 : 2;
        if (count($trainLabels) < $minTrainSamples || count($validLabels) < $minValidationSamples) {
            return [
                'success' => false,
                'error' => sprintf(
                    'Pas assez de donnees apres split train/validation (min train=%d, min validation=%d).',
                    $minTrainSamples,
                    $minValidationSamples
                ),
                'used_samples' => $used,
                'skipped_samples' => $skipped,
                'train_samples' => count($trainLabels),
                'validation_samples' => count($validLabels),
            ];
        }

        [$balancedTrainSamples, $balancedTrainLabels] = $this->rebalanceSamples($trainSamples, $trainLabels);

        $trainDataset = new Labeled($balancedTrainSamples, $balancedTrainLabels);
        $trainDataset = $trainDataset->randomize();

        $estimator = new RandomForest(new ClassificationTree(5), 120);
        $estimator->train($trainDataset);

        $validationDataset = new Unlabeled($validSamples);
        $validationProbas = (array) $estimator->proba($validationDataset);
        $bestThreshold = $this->findBestThreshold($validationProbas, $validLabels);
        $validationPredictions = $this->predictFromProba($validationProbas, $bestThreshold);
        $metrics = $this->computeBinaryMetrics($validLabels, $validationPredictions);
        $baseReliability = ($metrics['f1'] * 0.5 + $metrics['balanced_accuracy'] * 0.5) * 100;
        $trainSampleCount = count($balancedTrainLabels);
        $validationSampleCount = count($validLabels);
        $trainFactor = min(1.0, $trainSampleCount / 40.0);
        $validationFactor = min(1.0, $validationSampleCount / 12.0);
        $reliabilityScore = (int) round(max(0, min(100, $baseReliability * $trainFactor * $validationFactor)));

        $modelPath = $this->getCvModelPath();
        $modelDir = dirname($modelPath);
        if (!is_dir($modelDir)) {
            @mkdir($modelDir, 0755, true);
        }

        $modelPayload = [
            'version' => 2,
            'estimator' => $estimator,
            'threshold' => $bestThreshold,
            'metrics' => $metrics,
            'reliability_score' => $reliabilityScore,
            'class_distribution' => $classCounts,
            'train_samples' => $trainSampleCount,
            'validation_samples' => $validationSampleCount,
            'trained_at' => date('c'),
        ];
        file_put_contents($modelPath, serialize($modelPayload));

        return [
            'success' => true,
            'used_samples' => $used,
            'skipped_samples' => $skipped,
            'accuracy' => round($metrics['accuracy'] * 100, 2),
            'precision' => round($metrics['precision'] * 100, 2),
            'recall' => round($metrics['recall'] * 100, 2),
            'f1' => round($metrics['f1'] * 100, 2),
            'balanced_accuracy' => round($metrics['balanced_accuracy'] * 100, 2),
            'threshold' => round($bestThreshold, 3),
            'reliability_score' => $reliabilityScore,
            'train_samples' => $trainSampleCount,
            'validation_samples' => $validationSampleCount,
            'class_distribution' => $classCounts,
            'model_path' => $modelPath,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCvModelStats(): array
    {
        $path = $this->getCvModelPath();
        if (!is_file($path)) {
            return ['trained' => false, 'model_path' => $path];
        }

        $stats = [
            'trained' => true,
            'model_path' => $path,
            'model_size' => round(filesize($path) / 1024, 2) . ' KB',
            'last_trained' => date('d/m/Y H:i', (($mtime = filemtime($path)) !== false) ? $mtime : time()),
        ];

        $raw = @file_get_contents($path);
        $stored = null;
        if (is_string($raw)) {
            $unserialized = @unserialize($raw);
            if ($unserialized !== false || $raw === 'b:0;') {
                $stored = $unserialized;
            }
        }
        if (is_array($stored)) {
            if (isset($stored['reliability_score'])) {
                $stats['reliability_score'] = (int) $stored['reliability_score'];
            }
            if (isset($stored['threshold'])) {
                $stats['threshold'] = (float) $stored['threshold'];
            }
            if (isset($stored['validation_samples'])) {
                $stats['validation_samples'] = (int) $stored['validation_samples'];
            }
            if (isset($stored['class_distribution']) && is_array($stored['class_distribution'])) {
                $stats['class_distribution'] = $stored['class_distribution'];
            }
        }

        return $stats;
    }

    // Analyse locale (sans appel API externe)
    /**
     * @return array{
     *   success: bool,
     *   score: int,
     *   summary: string,
     *   recommendation: string,
     *   strengths: string[],
     *   weaknesses: string[],
     *   engine: string
     * }
     */
    public function getAiScore(string $cvText, string $jobTitle = 'Developpeur Symfony'): array
    {
        $heuristic = $this->analyzeHeuristically($cvText, $jobTitle, '');

        return [
            'success' => true,
            'score' => (int) ($heuristic['score'] ?? 0),
            'summary' => (string) ($heuristic['summary'] ?? ''),
            'recommendation' => (string) ($heuristic['recommendation'] ?? ''),
            'strengths' => (array) ($heuristic['strengths'] ?? []),
            'weaknesses' => (array) ($heuristic['weaknesses'] ?? []),
            'engine' => 'local_heuristic',
        ];
    }

    // @phpstan-ignore-next-line
    private function analyzeWithPythonScript(string $cvPath, string $jobTitle, string $jobDescription): array
    {
        $python = $this->resolvePythonBinary();
        $script = $this->resolveAnalyzerScript();

        if ($python === null || $script === null) {
            return [
                'success' => false,
                'error' => 'Python ou script cv_analyzer.py introuvable.',
            ];
        }

        $tessdata = $this->getLocalTessdataDir() ?? '';

        $cmd = sprintf(
            '%s %s --cv %s --job-title %s --job-description %s %s',
            escapeshellarg($python),
            escapeshellarg($script),
            escapeshellarg($cvPath),
            escapeshellarg($jobTitle),
            escapeshellarg($jobDescription),
            $tessdata !== '' ? ('--tessdata-dir ' . escapeshellarg($tessdata)) : ''
        );

        $raw = $this->runCommand($cmd . ' 2>&1');
        if (!is_string($raw) || trim($raw) === '') {
            return [
                'success' => false,
                'error' => 'Aucune reponse du script Python.',
            ];
        }

        $raw = $this->normalizeToUtf8($raw);
        $decoded = $this->extractJsonObject($raw);
        if (!is_array($decoded)) {
            return [
                'success' => false,
                'error' => 'Sortie JSON invalide du script Python: ' . mb_substr(trim($raw), 0, 500),
            ];
        }

        if (!($decoded['success'] ?? false)) {
            return [
                'success' => false,
                'error' => (string) ($decoded['error'] ?? 'Analyse Python echouee.'),
            ];
        }

        return [
            'success' => true,
            'score' => max(0, min(100, (int) ($decoded['score'] ?? 0))),
            'summary' => (string) ($decoded['summary'] ?? ''),
            'recommendation' => (string) ($decoded['recommendation'] ?? ''),
            'strengths' => array_values(array_filter((array) ($decoded['strengths'] ?? []), 'is_string')),
            'weaknesses' => array_values(array_filter((array) ($decoded['weaknesses'] ?? []), 'is_string')),
            'details' => is_array($decoded['details'] ?? null) ? $decoded['details'] : [],
            'signals' => is_array($decoded['signals'] ?? null) ? $decoded['signals'] : [],
            'extraction_method' => (string) ($decoded['extraction_method'] ?? 'none'),
            'text_length' => (int) ($decoded['text_length'] ?? 0),
            'engine' => (string) ($decoded['engine'] ?? 'python_ai_model'),
        ];
    }

    private function resolveAnalyzerScript(): ?string
    {
        if ($this->cvAnalyzerScript !== '' && is_file($this->cvAnalyzerScript)) {
            return $this->cvAnalyzerScript;
        }

        $default = $this->projectDir . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'cv_analyzer.py';
        return is_file($default) ? $default : null;
    }

    private function resolvePythonBinary(): ?string
    {
        $candidates = [];
        if ($this->pythonBinary !== '') {
            $configured = trim($this->pythonBinary, " \t\n\r\0\x0B\"'");
            $configured = str_replace('\\', DIRECTORY_SEPARATOR, $configured);
            if (is_file($configured)) {
                return $configured;
            }
            $candidates[] = $configured;
        }
        $candidates[] = 'python';
        $candidates[] = 'py';

        foreach ($candidates as $candidate) {
            $found = $this->findCommandPath($candidate);
            if ($found !== null) {
                return $found;
            }

            if ($candidate === 'py') {
                return 'py';
            }
            if ($candidate === 'python') {
                return 'python';
            }
        }

        return null;
    }

    /**
     * @return array{text: string, method: string}
     */
    private function extractTextFromPdf(string $pdfPath): array
    {
        $text = '';
        $method = 'none';
        $toolPaths = $this->detectToolPaths();

        if ($toolPaths['pdftotext']) {
            $cmd = sprintf('%s -layout -enc UTF-8 %s -', escapeshellarg($toolPaths['pdftotext']), escapeshellarg($pdfPath));
            $raw = $this->runCommand($cmd);
            if (is_string($raw) && mb_strlen(trim($raw)) > 80) {
                $text = $raw;
                $method = 'pdftotext';
            }
        }

        if ($text === '') {
            $rawPdfText = $this->extractTextFromPdfRaw($pdfPath);
            if (mb_strlen(trim($rawPdfText)) > 80) {
                $text = $rawPdfText;
                $method = 'pdf_raw';
            }
        }

        if ($text === '' && $toolPaths['pdftoppm'] && $toolPaths['tesseract']) {
            $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cv_ocr_' . uniqid('', true);
            @mkdir($tmpDir, 0777, true);
            $tessdataDir = $this->getLocalTessdataDir();

            $prefix = $tmpDir . DIRECTORY_SEPARATOR . 'page';
            $cmdRender = sprintf(
                '%s -f 1 -l 3 -r 200 -png %s %s',
                escapeshellarg($toolPaths['pdftoppm']),
                escapeshellarg($pdfPath),
                escapeshellarg($prefix)
            );
            $this->runCommand($cmdRender);

            $images = glob($tmpDir . DIRECTORY_SEPARATOR . 'page-*.png');
            if (!is_array($images)) {
                $images = [];
            }
            $chunks = [];
            foreach ($images as $img) {
                $tessdataArg = $tessdataDir ? ' --tessdata-dir ' . escapeshellarg($tessdataDir) : '';
                $ocrCmd = sprintf('%s%s %s stdout -l fra+eng', escapeshellarg($toolPaths['tesseract']), $tessdataArg, escapeshellarg($img));
                $ocr = $this->runCommand($ocrCmd);
                if (!is_string($ocr) || trim($ocr) === '') {
                    $ocrCmd = sprintf('%s%s %s stdout -l eng', escapeshellarg($toolPaths['tesseract']), $tessdataArg, escapeshellarg($img));
                    $ocr = $this->runCommand($ocrCmd);
                }
                if (is_string($ocr) && trim($ocr) !== '') {
                    $chunks[] = $ocr;
                }
            }

            foreach ($images as $img) {
                @unlink($img);
            }
            @rmdir($tmpDir);

            if (!empty($chunks)) {
                $text = implode("\n", $chunks);
                $method = 'ocr_tesseract';
            }
        }

        return [
            'text' => $text,
            'method' => $method,
        ];
    }

    private function extractTextFromPdfRaw(string $pdfPath): string
    {
        $content = @file_get_contents($pdfPath);
        if (!is_string($content) || $content === '') {
            return '';
        }

        $chunks = [];

        if (preg_match_all('/stream\\r?\\n(.*?)\\r?\\nendstream/s', $content, $m)) {
            foreach ($m[1] as $stream) {
                $decoded = $this->decodePdfStream($stream);
                if ($decoded !== '') {
                    $chunks[] = $this->extractPdfTextTokens($decoded);
                }
            }
        }

        $chunks[] = $this->extractPdfTextTokens($content);

        $joined = trim(implode("\n", array_filter($chunks)));
        $joined = preg_replace('/\\s+/', ' ', $joined);
        if (!is_string($joined)) {
            $joined = '';
        }

        return trim($joined);
    }

    private function decodePdfStream(string $stream): string
    {
        $stream = ltrim($stream, "\r\n");
        $decoded = @gzuncompress($stream);
        if (is_string($decoded) && $decoded !== '') {
            return $decoded;
        }

        $decoded = @gzinflate($stream);
        if (is_string($decoded) && $decoded !== '') {
            return $decoded;
        }

        if (strlen($stream) > 2) {
            $decoded = @gzinflate(substr($stream, 2));
            if (is_string($decoded) && $decoded !== '') {
                return $decoded;
            }
        }

        return '';
    }

    private function extractPdfTextTokens(string $input): string
    {
        $parts = [];

        if (preg_match_all('/\\(([^\\)]{2,})\\)\\s*Tj/s', $input, $m1)) {
            $parts = array_merge($parts, $m1[1]);
        }

        if (preg_match_all('/\\[(.*?)\\]\\s*TJ/s', $input, $m2)) {
            foreach ($m2[1] as $arrToken) {
                if (preg_match_all('/\\(([^\\)]{2,})\\)/s', $arrToken, $inner)) {
                    $parts = array_merge($parts, $inner[1]);
                }
            }
        }

        $clean = [];
        foreach ($parts as $p) {
            $replaced = str_replace(['\\(', '\\)', '\\n', '\\r', '\\t'], ['(', ')', ' ', ' ', ' '], $p);
            $t = preg_replace('/\\\\[0-7]{1,3}/', ' ', $replaced);
            if (!is_string($t)) {
                $t = '';
            }
            $t = trim($t);
            if (mb_strlen($t) >= 2) {
                $clean[] = $t;
            }
        }

        return implode(' ', $clean);
    }

    /**
     * @return array{
     *   score: int,
     *   summary: string,
     *   recommendation: string,
     *   strengths: string[],
     *   weaknesses: string[]
     * }
     */
    private function analyzeHeuristically(string $cvText, string $jobTitle, string $jobDescription): array
    {
        $text = mb_strtolower($cvText);
        $job = mb_strtolower($jobTitle . ' ' . $jobDescription);

        /** @var string[] $keywords */
        $keywords = [
            'php', 'symfony', 'mysql', 'postgresql', 'sql', 'api', 'rest',
            'javascript', 'typescript', 'react', 'vue', 'html', 'css',
            'figma', 'ux', 'ui', 'analytics', 'marketing', 'seo',
            'testing', 'qa', 'automation', 'communication', 'leadership',
        ];

        $hits = 0;
        $jobRelevantHits = 0;
        foreach ($keywords as $kw) {
            $inCv = mb_strpos($text, $kw) !== false;
            $inJob = mb_strpos($job, $kw) !== false;
            if ($inCv) {
                $hits++;
            }
            if ($inCv && $inJob) {
                $jobRelevantHits++;
            }
        }

        $wordCount = max(1, str_word_count(strip_tags($cvText)));
        $score = 35;
        $score += min(20, (int) floor($wordCount / 60));
        $score += min(30, $hits * 2);
        $score += min(15, $jobRelevantHits * 3);
        $score = max(0, min(100, $score));

        $strengths = [];
        if ($jobRelevantHits >= 4) {
            $strengths[] = 'Bon alignement des competences avec le poste cible.';
        }
        if ($wordCount >= 250) {
            $strengths[] = 'CV suffisamment detaille.';
        }
        if ($hits >= 6) {
            $strengths[] = 'Presence de competences techniques ou metier variees.';
        }
        if (empty($strengths)) {
            $strengths[] = 'Profil exploitable avec potentiel d\'amelioration.';
        }

        $weaknesses = [];
        if ($jobRelevantHits < 2) {
            $weaknesses[] = 'Competences peu ciblees par rapport a l\'offre.';
        }
        if ($wordCount < 160) {
            $weaknesses[] = 'CV trop court, manque de details concrets.';
        }
        if ($hits < 4) {
            $weaknesses[] = 'Peu de mots-cles metier detectes.';
        }
        if (empty($weaknesses)) {
            $weaknesses[] = 'Aucune faiblesse critique detectee automatiquement.';
        }

        $recommendation = $score >= 75
            ? 'Profil solide, entretien recommande.'
            : ($score >= 55 ? 'Profil moyen, entretien possible selon priorite.' : 'Profil faible pour ce poste.');

        return [
            'score' => (int) $score,
            'summary' => 'Evaluation automatique basee sur la structure du CV, les mots-cles et la pertinence vis-a-vis de l\'offre.',
            'recommendation' => $recommendation,
            'strengths' => $strengths,
            'weaknesses' => $weaknesses,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function predictWithTrainedModel(string $cvText, string $jobTitle, string $jobDescription): array
    {
        $modelPath = $this->getCvModelPath();
        if (!is_file($modelPath)) {
            return [
                'success' => false,
                'error' => 'Le modele CV n\'est pas encore entraine.',
            ];
        }

        try {
            $rawModel = @file_get_contents($modelPath);
            if (!is_string($rawModel) || $rawModel === '') {
                return [
                    'success' => false,
                    'error' => 'Impossible de lire le modele CV.',
                ];
            }

            $stored = @unserialize($rawModel);
            if ($stored === false && $rawModel !== 'b:0;') {
                return [
                    'success' => false,
                    'error' => 'Modele CV invalide ou corrompu.',
                ];
            }

            $estimator = $stored;
            $threshold = 0.5;
            $reliabilityScore = null;
            /** @var array<string, float> $validationMetrics */
            $validationMetrics = [];
            $trainSamples = 0;
            $validationSamples = 0;
            if (is_array($stored) && isset($stored['estimator'])) {
                $estimator = $stored['estimator'];
                $threshold = (float) ($stored['threshold'] ?? 0.5);
                $threshold = max(0.25, min(0.8, $threshold));
                $reliabilityScore = isset($stored['reliability_score']) ? (int) $stored['reliability_score'] : null;
                $validationMetrics = is_array($stored['metrics'] ?? null) ? $stored['metrics'] : [];
                $trainSamples = (int) ($stored['train_samples'] ?? 0);
                $validationSamples = (int) ($stored['validation_samples'] ?? 0);
            }

            $isReliable = $reliabilityScore !== null
                && $reliabilityScore >= self::MIN_RELIABLE_SCORE
                && $trainSamples >= self::MIN_RELIABLE_TRAIN_SAMPLES
                && $validationSamples >= self::MIN_RELIABLE_VALIDATION_SAMPLES;
            if (!$isReliable) {
                return [
                    'success' => false,
                    'error' => sprintf(
                        'Modele CV pas assez fiable pour une decision automatique (fiabilite=%s, train=%d, validation=%d).',
                        $reliabilityScore === null ? 'n/a' : (string) $reliabilityScore,
                        $trainSamples,
                        $validationSamples
                    ),
                    'hint' => sprintf(
                        'Relancez l entrainement avec plus de donnees (cible: >=%d train et >=%d validation).',
                        self::MIN_RELIABLE_TRAIN_SAMPLES,
                        self::MIN_RELIABLE_VALIDATION_SAMPLES
                    ),
                ];
            }

            $features = $this->extractCvFeatures($cvText, $jobTitle, $jobDescription);
            $dataset = new Unlabeled([$features]);

            $probaRows = $estimator->proba($dataset);
            $proba = [];
            if (is_array($probaRows) && isset($probaRows[0]) && is_array($probaRows[0])) {
                $proba = $probaRows[0];
            }
            $acceptedProba = (float) ($proba['accepted'] ?? 0.0);
            if ($acceptedProba <= 0.0 && isset($proba[1])) {
                $acceptedProba = (float) $proba[1];
            }
            $prediction = $acceptedProba >= $threshold ? 'accepted' : 'declined';

            $score = max(0, min(100, (int) round($acceptedProba * 100)));
            $signals = $this->extractCvSignals($cvText, $jobTitle, $jobDescription);
            $matchedKeywords = (array) ($signals['matched_job_keywords'] ?? []);
            $experienceYears = (int) ($signals['experience_years_detected'] ?? 0);
            $languages = (array) ($signals['languages_detected'] ?? []);
            $education = (array) ($signals['education_signals'] ?? []);

            $strengths = [];
            if ($acceptedProba >= $threshold) {
                $strengths[] = 'Probabilite elevee de profil accepte selon le modele entraine.';
            }
            if (count($matchedKeywords) >= 5) {
                $strengths[] = 'Bon recouvrement des mots-cles entre CV et offre.';
            }
            if ($experienceYears >= 3) {
                $strengths[] = 'Experience professionnelle detectee suffisante.';
            }
            if (count($languages) >= 2) {
                $strengths[] = 'Profil linguistique diversifie.';
            }
            if (count($education) >= 1) {
                $strengths[] = 'Signaux de formation academique detectes.';
            }
            if (empty($strengths)) {
                $strengths[] = 'Aucun signal fort detecte par le modele.';
            }

            $weaknesses = [];
            if ($acceptedProba < $threshold) {
                $weaknesses[] = 'Probabilite d acceptation inferieure au seuil du modele.';
            }
            if (count($matchedKeywords) < 3) {
                $weaknesses[] = 'Faible correspondance des mots-cles avec l offre.';
            }
            if ($experienceYears === 0) {
                $weaknesses[] = 'Experience explicite non detectee dans le CV.';
            }
            if (count($education) === 0) {
                $weaknesses[] = 'Peu de signaux de formation detectes.';
            }
            if (empty($weaknesses)) {
                $weaknesses[] = 'Aucune faiblesse critique detectee par le modele.';
            }

            return [
                'success' => true,
                'score' => $score,
                'summary' => 'Score calcule via modele entraine sur vos candidatures historisees.',
                'recommendation' => $score >= 75
                    ? 'Profil solide, entretien recommande.'
                    : ($score >= 55 ? 'Profil moyen, entretien possible selon priorite.' : 'Profil faible pour ce poste.'),
                'strengths' => $strengths,
                'weaknesses' => $weaknesses,
                'details' => [
                    'prediction' => $prediction,
                    'accepted_probability' => round($acceptedProba * 100, 2),
                    'decision_threshold' => round($threshold * 100, 2),
                    'reliability_score' => $reliabilityScore,
                    'validation_metrics' => $validationMetrics,
                    'model_path' => $modelPath,
                    'languages_detected' => $signals['languages_detected'],
                    'education_signals' => $signals['education_signals'],
                    'experience_years_detected' => $signals['experience_years_detected'],
                    'experience_mentions' => $signals['experience_mentions'],
                ],
                'signals' => [
                    'cv_fingerprint' => $signals['cv_fingerprint'],
                ],
                'warning' => $reliabilityScore !== null && $reliabilityScore < 60
                    ? 'Fiabilite du modele moyenne (<60). Ameliorer le dataset pour des decisions robustes.'
                    : null,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => 'Erreur lors du chargement/prediction du modele CV: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * @return float[]
     */
    private function extractCvFeatures(string $cvText, string $jobTitle, string $jobDescription): array
    {
        $text = mb_strtolower($cvText);
        $job = mb_strtolower(trim($jobTitle . ' ' . $jobDescription));

        preg_match_all('/\b[\p{L}\p{N}\+\#\.\-_]{2,}\b/u', $text, $cvMatches);
        preg_match_all('/\b[\p{L}\p{N}\+\#\.\-_]{2,}\b/u', $job, $jobMatches);
        $cvTokens = $cvMatches[0];
        $jobTokens = $jobMatches[0];

        $cvFreq = [];
        foreach ($cvTokens as $token) {
            $cvFreq[$token] = ($cvFreq[$token] ?? 0) + 1;
        }
        $jobFreq = [];
        foreach ($jobTokens as $token) {
            $jobFreq[$token] = ($jobFreq[$token] ?? 0) + 1;
        }

        $cvSet = array_fill_keys(array_keys($cvFreq), true);
        $jobSet = array_fill_keys(array_keys($jobFreq), true);
        $overlap = array_intersect_key($cvSet, $jobSet);
        $coverage = count($jobSet) > 0 ? (count($overlap) / count($jobSet)) : 0.0;

        /** @var string[] $keywords */
        $keywords = [
            'php', 'symfony', 'mysql', 'postgresql', 'sql', 'api', 'rest',
            'javascript', 'typescript', 'react', 'vue', 'html', 'css',
            'figma', 'ux', 'ui', 'analytics', 'marketing', 'seo',
            'testing', 'qa', 'automation', 'communication', 'leadership',
            'docker', 'kubernetes', 'python', 'java', 'git',
        ];

        $skillHits = 0;
        foreach ($keywords as $kw) {
            if (isset($cvSet[$kw])) {
                $skillHits++;
            }
        }

        $dot = 0.0;
        $normCv = 0.0;
        $normJob = 0.0;
        foreach ($cvFreq as $token => $val) {
            $normCv += $val * $val;
            $dot += $val * ($jobFreq[$token] ?? 0);
        }
        foreach ($jobFreq as $val) {
            $normJob += $val * $val;
        }
        $similarity = 0.0;
        if ($normCv > 0.0 && $normJob > 0.0) {
            $similarity = $dot / (sqrt($normCv) * sqrt($normJob));
        }

        preg_match_all('/(\d{1,2})\s*(ans|an|years|year)/iu', $text, $expMatches);
        $experienceYears = 0;
        if (!empty($expMatches[1])) {
            $experienceYears = max(array_map('intval', $expMatches[1]));
        }

        $wordCount = count($cvTokens);

        return [
            round($similarity, 6),
            round($coverage, 6),
            min(1.0, $skillHits / 12),
            min(1.0, $wordCount / 900),
            min(1.0, $experienceYears / 15),
            min(1.0, count($overlap) / 40),
            min(1.0, count($jobTokens) / 300),
        ];
    }

    private function getCvModelPath(): string
    {
        return $this->projectDir . '/var/models/cv_analysis_ml.model';
    }

    /**
     * @param array<int, mixed> $samples
     * @param string[] $labels
     * @return array{
     *   0: array<int, mixed>,
     *   1: string[],
     *   2: array<int, mixed>,
     *   3: string[]
     * }
     */
    private function stratifiedSplit(array $samples, array $labels, float $validationRatio): array
    {
        $byClass = [];
        foreach ($labels as $i => $label) {
            $byClass[$label][] = $i;
        }

        $trainIdx = [];
        $validIdx = [];
        foreach ($byClass as $indices) {
            shuffle($indices);
            $count = count($indices);
            $valCount = (int) max(1, floor($count * $validationRatio));
            $valClass = array_slice($indices, 0, $valCount);
            $trainClass = array_slice($indices, $valCount);
            if (empty($trainClass) && !empty($valClass)) {
                $trainClass[] = array_pop($valClass);
            }
            $validIdx = array_merge($validIdx, $valClass);
            $trainIdx = array_merge($trainIdx, $trainClass);
        }

        $trainSamples = [];
        $trainLabels = [];
        foreach ($trainIdx as $i) {
            $trainSamples[] = $samples[$i];
            $trainLabels[] = $labels[$i];
        }

        $validSamples = [];
        $validLabels = [];
        foreach ($validIdx as $i) {
            $validSamples[] = $samples[$i];
            $validLabels[] = $labels[$i];
        }

        return [$trainSamples, $trainLabels, $validSamples, $validLabels];
    }

    /**
     * @param array<int, mixed> $samples
     * @param string[] $labels
     * @return array{0: array<int, mixed>, 1: string[]}
     */
    private function rebalanceSamples(array $samples, array $labels): array
    {
        $byClass = [];
        foreach ($labels as $i => $label) {
            $byClass[$label][] = $samples[$i];
        }

        $maxClass = 0;
        foreach ($byClass as $classSamples) {
            $maxClass = max($maxClass, count($classSamples));
        }

        $balancedSamples = [];
        $balancedLabels = [];
        foreach ($byClass as $label => $classSamples) {
            $count = count($classSamples);
            if ($count === 0) {
                continue;
            }

            for ($i = 0; $i < $maxClass; $i++) {
                $picked = $classSamples[$i % $count];
                $balancedSamples[] = $picked;
                $balancedLabels[] = $label;
            }
        }

        return [$balancedSamples, $balancedLabels];
    }

    /**
     * @param array<int, array<string|int, float|int>> $validationProbas
     * @param string[] $trueLabels
     */
    private function findBestThreshold(array $validationProbas, array $trueLabels): float
    {
        $bestThreshold = 0.5;
        $bestF1 = -1.0;
        for ($step = 35; $step <= 70; $step += 2) {
            $threshold = $step / 100.0;
            $predictions = $this->predictFromProba($validationProbas, $threshold);
            $metrics = $this->computeBinaryMetrics($trueLabels, $predictions);
            if ($metrics['f1'] > $bestF1) {
                $bestF1 = $metrics['f1'];
                $bestThreshold = $threshold;
            }
        }

        return $bestThreshold;
    }

    /**
     * @param array<int, array<string|int, float|int>> $probas
     * @return string[]
     */
    private function predictFromProba(array $probas, float $threshold): array
    {
        $predictions = [];
        foreach ($probas as $row) {
            $acceptedProba = (float) (($row['accepted'] ?? $row[1] ?? 0.0));
            $predictions[] = $acceptedProba >= $threshold ? 'accepted' : 'declined';
        }

        return $predictions;
    }

    /**
     * @param string[] $yTrue
     * @param string[] $yPred
     * @return array<string, float>
     */
    private function computeBinaryMetrics(array $yTrue, array $yPred): array
    {
        $tp = 0;
        $tn = 0;
        $fp = 0;
        $fn = 0;
        foreach ($yTrue as $i => $true) {
            $pred = (string) ($yPred[$i] ?? 'declined');
            $isPosTrue = $true === 'accepted';
            $isPosPred = $pred === 'accepted';
            if ($isPosTrue && $isPosPred) {
                $tp++;
            } elseif (!$isPosTrue && !$isPosPred) {
                $tn++;
            } elseif (!$isPosTrue && $isPosPred) {
                $fp++;
            } else {
                $fn++;
            }
        }

        $total = max(1, $tp + $tn + $fp + $fn);
        $accuracy = ($tp + $tn) / $total;
        $precision = $tp / max(1, ($tp + $fp));
        $recall = $tp / max(1, ($tp + $fn));
        $specificity = $tn / max(1, ($tn + $fp));
        $f1 = ($precision + $recall) > 0 ? (2 * $precision * $recall) / ($precision + $recall) : 0.0;
        $balancedAccuracy = ($recall + $specificity) / 2.0;

        return [
            'accuracy' => $accuracy,
            'precision' => $precision,
            'recall' => $recall,
            'f1' => $f1,
            'balanced_accuracy' => $balancedAccuracy,
            'tp' => $tp,
            'tn' => $tn,
            'fp' => $fp,
            'fn' => $fn,
        ];
    }

    /**
     * @return array{
     *   languages_detected: string[],
     *   education_signals: string[],
     *   experience_years_detected: int,
     *   experience_mentions: string[],
     *   matched_job_keywords: string[],
     *   cv_fingerprint: string
     * }
     */
    private function extractCvSignals(string $cvText, string $jobTitle, string $jobDescription): array
    {
        $text = mb_strtolower($cvText);
        $job = mb_strtolower(trim($jobTitle . ' ' . $jobDescription));

        preg_match_all('/\b[\p{L}\p{N}\+\#\.\-_]{2,}\b/u', $text, $cvMatches);
        preg_match_all('/\b[\p{L}\p{N}\+\#\.\-_]{2,}\b/u', $job, $jobMatches);
        $cvTokens = $cvMatches[0];
        $jobTokens = $jobMatches[0];
        $cvSet = array_fill_keys($cvTokens, true);
        $jobSet = array_fill_keys($jobTokens, true);
        $overlap = array_keys(array_intersect_key($cvSet, $jobSet));
        sort($overlap);

        /** @var string[] $languagesCatalog */
        $languagesCatalog = ['francais', 'français', 'anglais', 'english', 'arabe', 'arabic', 'allemand', 'german', 'espagnol', 'spanish'];
        /** @var string[] $educationCatalog */
        $educationCatalog = ['licence', 'master', 'ingenieur', 'bachelor', 'doctorat', 'phd', 'universite', 'ecole', 'formation'];

        $languagesDetected = [];
        foreach ($languagesCatalog as $lang) {
            if (isset($cvSet[$lang])) {
                $languagesDetected[] = $lang;
            }
        }

        $educationSignals = [];
        foreach ($educationCatalog as $term) {
            if (isset($cvSet[$term])) {
                $educationSignals[] = $term;
            }
        }

        preg_match_all('/(\d{1,2})\s*(ans|an|years|year)/iu', $text, $expMatches);
        $experienceMentions = [];
        $experienceYears = 0;
        if (!empty($expMatches[1])) {
            $experienceYears = max(array_map('intval', $expMatches[1]));
            foreach ($expMatches[1] as $n) {
                $experienceMentions[] = $n . ' ans';
            }
            $experienceMentions = array_values(array_unique(array_slice($experienceMentions, 0, 8)));
        }

        return [
            'languages_detected' => array_values(array_unique($languagesDetected)),
            'education_signals' => array_values(array_unique($educationSignals)),
            'experience_years_detected' => $experienceYears,
            'experience_mentions' => $experienceMentions,
            'matched_job_keywords' => array_slice($overlap, 0, 30),
            'cv_fingerprint' => substr(sha1(mb_substr($cvText, 0, 5000)), 0, 12),
        ];
    }

    private function commandExists(string $command): bool
    {
        return $this->findCommandPath($command) !== null;
    }

    /**
     * @return array{pdftotext: bool, pdftoppm: bool, tesseract: bool}
     */
    private function detectTools(): array
    {
        return [
            'pdftotext' => $this->commandExists('pdftotext'),
            'pdftoppm' => $this->commandExists('pdftoppm'),
            'tesseract' => $this->commandExists('tesseract'),
        ];
    }

    /**
     * @return array{pdftotext: ?string, pdftoppm: ?string, tesseract: ?string}
     */
    private function detectToolPaths(): array
    {
        return [
            'pdftotext' => $this->findCommandPath('pdftotext'),
            'pdftoppm' => $this->findCommandPath('pdftoppm'),
            'tesseract' => $this->findCommandPath('tesseract'),
        ];
    }

    private function findCommandPath(string $command): ?string
    {
        $isWin = strtoupper(substr(PHP_OS_FAMILY, 0, 3)) === 'WIN';
        $check = $isWin
            ? sprintf('where %s 2>NUL', $command)
            : sprintf('command -v %s 2>/dev/null', escapeshellarg($command));

        $result = $this->runCommand($check);
        if (is_string($result)) {
            $firstLine = strtok($result, PHP_EOL);
            $line = is_string($firstLine) ? trim($firstLine) : '';
            if ($line !== '' && is_file($line)) {
                return $line;
            }
        }

        if ($isWin) {
            $windowsCandidates = [];

            if ($command === 'tesseract') {
                $windowsCandidates[] = 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe';
            }

            $localAppData = $_SERVER['LOCALAPPDATA'] ?? getenv('LOCALAPPDATA') ?: '';
            if ($localAppData !== '' && ($command === 'pdftotext' || $command === 'pdftoppm')) {
                $matches = glob($localAppData . '\\Microsoft\\WinGet\\Packages\\oschwartz10612.Poppler_*\\poppler-*\\Library\\bin\\' . $command . '.exe');
                if (is_array($matches)) {
                    $windowsCandidates = array_merge($windowsCandidates, $matches);
                }
            }

            foreach ($windowsCandidates as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    private function runCommand(string $command): ?string
    {
        $output = @shell_exec($command);
        return is_string($output) ? $output : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractJsonObject(string $text): ?array
    {
        $trim = trim($text);

        if (preg_match('/__CV_JSON_START__(\{.*?\})__CV_JSON_END__/s', $trim, $m)) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $decoded = json_decode($trim, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match_all('/\{.*?\}/s', $trim, $matches)) {
            foreach ($matches[0] as $candidate) {
                $decoded = json_decode($candidate, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        if (preg_match('/\{.*\}/s', $trim, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function normalizeToUtf8(string $text): string
    {
        if (mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        $converted = @mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        if (is_string($converted) && mb_check_encoding($converted, 'UTF-8')) {
            return $converted;
        }

        $converted = @mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        return is_string($converted) ? $converted : $text;
    }

    private function getLocalTessdataDir(): ?string
    {
        $dir = $this->projectDir . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'tessdata';
        if (!is_dir($dir)) {
            return null;
        }

        $fra = $dir . DIRECTORY_SEPARATOR . 'fra.traineddata';
        $eng = $dir . DIRECTORY_SEPARATOR . 'eng.traineddata';
        if (is_file($fra) && is_file($eng)) {
            return $dir;
        }

        return null;
    }
}
