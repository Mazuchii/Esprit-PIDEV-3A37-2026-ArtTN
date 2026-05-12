<?php

namespace App\Service;

use App\Entity\DemandeJob;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Process\Process;

class AIModelService
{
    public function __construct(
        private ParameterBagInterface $parameterBag,
        private EntityManagerInterface $entityManager
    ) {}

    public function analyzeAndStore(DemandeJob $demandeJob): array
    {
        $cvName = trim((string) $demandeJob->getCvUrl());
        if ($cvName === '') {
            return ['success' => false, 'error' => 'Aucun CV fourni pour cette candidature.'];
        }

        $projectDir = (string) $this->parameterBag->get('kernel.project_dir');
        $cvPath = $projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'cv' . DIRECTORY_SEPARATOR . $cvName;
        if (!is_file($cvPath)) {
            return ['success' => false, 'error' => 'Le fichier CV est introuvable.'];
        }

        $offer = $demandeJob->getOffre();
        $targetProfile = trim((string) (($offer?->getTitre() ?? '') . ' ' . ($offer?->getDescription() ?? '')));
        if ($targetProfile === '') {
            $targetProfile = 'marketing sponsoring communication evenementielle';
        }

        $scriptPath = $projectDir . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'cv_classifier.py';
        if (!is_file($scriptPath)) {
            return ['success' => false, 'error' => 'Script cv_classifier.py introuvable.'];
        }

        $modelPath = trim((string) ($_ENV['CV_MODEL_PATH'] ?? $_SERVER['CV_MODEL_PATH'] ?? getenv('CV_MODEL_PATH') ?: ''));
        if ($modelPath === '') {
            $modelPath = $projectDir . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'cv_local_model.joblib';
        }

        if (!is_file($modelPath)) {
            return $this->analyzeWithFallbackScript($projectDir, $cvPath, (string) ($offer?->getTitre() ?? ''), (string) ($offer?->getDescription() ?? ''), $demandeJob);
        }

        $process = new Process([
            $this->resolvePythonBinary(),
            $scriptPath,
            '--model-path',
            $modelPath,
            '--cv-path',
            $cvPath,
            '--target-profile',
            $targetProfile,
        ]);
        $process->setWorkingDirectory($projectDir);
        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful()) {
            $error = trim($process->getErrorOutput() . "\n" . $process->getOutput());
            if ($error === '') {
                $error = 'Erreur inconnue pendant le calcul du score CV.';
            }

            return ['success' => false, 'error' => $error];
        }

        $decoded = json_decode($this->normalizeUtf8(trim($process->getOutput())), true);
        if (!is_array($decoded) || !($decoded['success'] ?? false)) {
            $message = is_array($decoded) ? (string) ($decoded['error'] ?? 'Sortie JSON invalide.') : 'Sortie JSON invalide.';
            return ['success' => false, 'error' => $message];
        }

        $score = max(0, min(100, (int) ($decoded['score'] ?? 0)));
        $demandeJob->setMatchingScore($score);
        $demandeJob->setMatchingUpdatedAt(new \DateTimeImmutable());
        $autoDeclined = false;
        $minimumScore = $this->getMinimumMatchingScore();
        if ($score < $minimumScore && $demandeJob->getStatus() !== 'accepted') {
            $demandeJob->setStatus('declined');
            $autoDeclined = true;
        }
        $this->entityManager->flush();

        return [
            'success' => true,
            'score' => $score,
            'algorithm' => (string) ($decoded['algorithm'] ?? ''),
            'engine' => (string) ($decoded['engine'] ?? 'local_tfidf_model'),
            'minimum_score' => $minimumScore,
            'auto_declined' => $autoDeclined,
            'similarity' => isset($decoded['similarity']) ? (float) $decoded['similarity'] : null,
            'summary' => $this->buildSummary($score, (string) ($decoded['engine'] ?? 'local_tfidf_model')),
            'recommendation' => $this->buildRecommendation($score, $minimumScore),
            'strengths' => $this->buildStrengths($score, isset($decoded['similarity']) ? (float) $decoded['similarity'] : null),
            'weaknesses' => $this->buildWeaknesses($score, isset($decoded['similarity']) ? (float) $decoded['similarity'] : null),
            'details' => [
                'text_length' => (int) ($decoded['text_length'] ?? 0),
                'similarity' => isset($decoded['similarity']) ? round((float) $decoded['similarity'], 4) : null,
            ],
        ];
    }

    private function analyzeWithFallbackScript(string $projectDir, string $cvPath, string $jobTitle, string $jobDescription, DemandeJob $demandeJob): array
    {
        $fallbackScript = $projectDir . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'cv_analyzer.py';
        if (!is_file($fallbackScript)) {
            return ['success' => false, 'error' => 'Modele IA introuvable et script de secours cv_analyzer.py introuvable.'];
        }

        $process = new Process([
            $this->resolvePythonBinary(),
            $fallbackScript,
            '--cv',
            $cvPath,
            '--job-title',
            $jobTitle,
            '--job-description',
            $jobDescription,
        ]);
        $process->setWorkingDirectory($projectDir);
        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful()) {
            $error = trim($process->getErrorOutput() . "\n" . $process->getOutput());
            return ['success' => false, 'error' => $error !== '' ? $error : 'Erreur inconnue pendant le calcul du score CV.'];
        }

        $output = $this->normalizeUtf8(trim($process->getOutput()));
        if (preg_match('/__CV_JSON_START__(.*?)__CV_JSON_END__/s', $output, $matches) === 1) {
            $output = $matches[1];
        }

        $decoded = json_decode($output, true);
        if (!is_array($decoded) || !($decoded['success'] ?? false)) {
            $message = is_array($decoded) ? (string) ($decoded['error'] ?? 'Sortie JSON invalide.') : 'Sortie JSON invalide.';
            return ['success' => false, 'error' => $message];
        }

        $score = max(0, min(100, (int) ($decoded['score'] ?? 0)));
        $demandeJob->setMatchingScore($score);
        $demandeJob->setMatchingUpdatedAt(new \DateTimeImmutable());

        $autoDeclined = false;
        $minimumScore = $this->getMinimumMatchingScore();
        if ($score < $minimumScore && $demandeJob->getStatus() !== 'accepted') {
            $demandeJob->setStatus('declined');
            $autoDeclined = true;
        }

        $this->entityManager->flush();

        return [
            'success' => true,
            'score' => $score,
            'algorithm' => 'fallback_rules',
            'engine' => (string) ($decoded['engine'] ?? 'python_ai_model'),
            'minimum_score' => $minimumScore,
            'auto_declined' => $autoDeclined,
            'similarity' => isset($decoded['signals']['similarity']) ? (float) $decoded['signals']['similarity'] : null,
            'summary' => (string) ($decoded['summary'] ?? $this->buildSummary($score, (string) ($decoded['engine'] ?? 'python_ai_model'))),
            'recommendation' => (string) ($decoded['recommendation'] ?? $this->buildRecommendation($score, $minimumScore)),
            'strengths' => array_values(array_filter((array) ($decoded['strengths'] ?? $this->buildStrengths($score, null)), 'is_string')),
            'weaknesses' => array_values(array_filter((array) ($decoded['weaknesses'] ?? $this->buildWeaknesses($score, null)), 'is_string')),
            'details' => (array) ($decoded['details'] ?? []),
            'signals' => (array) ($decoded['signals'] ?? []),
        ];
    }

    public function needsRefresh(DemandeJob $demandeJob): bool
    {
        if ($demandeJob->getMatchingScore() === null) {
            return true;
        }

        $updatedAt = $demandeJob->getMatchingUpdatedAt();
        if ($updatedAt === null) {
            return true;
        }

        $cvName = trim((string) $demandeJob->getCvUrl());
        if ($cvName === '') {
            return false;
        }

        $projectDir = (string) $this->parameterBag->get('kernel.project_dir');
        $cvPath = $projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'cv' . DIRECTORY_SEPARATOR . $cvName;
        if (!is_file($cvPath)) {
            return false;
        }

        return filemtime($cvPath) > $updatedAt->getTimestamp();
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

    private function getMinimumMatchingScore(): int
    {
        $raw = $_ENV['CV_MATCHING_MIN_SCORE'] ?? $_SERVER['CV_MATCHING_MIN_SCORE'] ?? getenv('CV_MATCHING_MIN_SCORE') ?: '45';
        return max(0, min(100, (int) $raw));
    }

    private function buildSummary(int $score, string $engine): string
    {
        return 'Score calcule avec le moteur ' . $engine . ' a partir du CV et de l offre associee.';
    }

    private function buildRecommendation(int $score, int $minimumScore): string
    {
        if ($score >= 75) {
            return 'Profil solide, entretien recommande.';
        }

        if ($score >= max(55, $minimumScore)) {
            return 'Profil moyen, entretien possible selon les priorites du poste.';
        }

        return 'Profil faible pour ce poste, a revoir avant entretien.';
    }

    /**
     * @return string[]
     */
    private function buildStrengths(int $score, ?float $similarity): array
    {
        $strengths = [];

        if ($score >= 70) {
            $strengths[] = 'Score global eleve par rapport aux criteres du poste.';
        }
        if ($similarity !== null && $similarity >= 0.25) {
            $strengths[] = 'Similarite detectee entre le CV et la description de l offre.';
        }
        if ($score >= 45) {
            $strengths[] = 'Profil exploitable pour une analyse RH plus detaillee.';
        }

        return $strengths ?: ['Quelques elements du CV correspondent au poste cible.'];
    }

    /**
     * @return string[]
     */
    private function buildWeaknesses(int $score, ?float $similarity): array
    {
        $weaknesses = [];

        if ($score < 55) {
            $weaknesses[] = 'Score global inferieur au niveau attendu pour un matching fort.';
        }
        if ($similarity !== null && $similarity < 0.15) {
            $weaknesses[] = 'Similarite faible entre le vocabulaire du CV et celui de l offre.';
        }
        if ($score < 45) {
            $weaknesses[] = 'Le profil risque de manquer de competences visibles pour ce poste.';
        }

        return $weaknesses ?: ['Aucune faiblesse critique detectee automatiquement.'];
    }
}
