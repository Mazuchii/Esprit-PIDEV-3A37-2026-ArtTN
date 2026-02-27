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
}
