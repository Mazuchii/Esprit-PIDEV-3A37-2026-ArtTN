<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class FraudDetectionService
{
    private const DISPOSABLE_DOMAINS = [
        '10minutemail.com',
        'yopmail.com',
        'tempmail.com',
        'mailinator.com',
        'guerrillamail.com',
        'trashmail.com',
        'throwawaymail.com',
        'temp-mail.org',
        'fake-mail.net',
        'spam.com',
        'jetable.org',
        'guerrillamail.org',
        'guerrillamail.net',
        'guerrillamail.biz',
        'mailnator.com',
        'temp-mail.com',
    ];

    private const WEAK_PASSWORDS = [
        '123456',
        'password',
        '123456789',
        '12345',
        'qwerty',
        'abc123',
        'admin',
        'welcome',
    ];

    private string $projectDir;
    private string $pythonBinary;
    private string $predictScript;
    private string $trainScript;
    private string $modelPath;

    public function __construct(?string $projectDir = null, ?string $pythonBinary = null)
    {
        $this->projectDir = $projectDir ?? dirname(__DIR__, 2);
        $this->pythonBinary = $pythonBinary ?? ($_ENV['PYTHON_BINARY'] ?? $_SERVER['PYTHON_BINARY'] ?? 'python');
        $this->predictScript = $this->projectDir . '/ml/predict.py';
        $this->trainScript = $this->projectDir . '/ml/train_model.py';
        $this->modelPath = $this->projectDir . '/ml/models/fraud_model.pkl';
    }

    public function train(): array
    {
        if (!is_file($this->trainScript)) {
            throw new \RuntimeException(sprintf('Python training script not found: %s', $this->trainScript));
        }

        $process = new Process([$this->pythonBinary, $this->trainScript], $this->projectDir);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        return [
            'samples' => 'python',
            'accuracy' => $this->parseAccuracy($process->getOutput()),
            'output' => trim($process->getOutput()),
        ];
    }

    public function predict(User $user, ?string $plainPassword = null): array
    {
        $inputs = $this->buildPythonInputs($user, $plainPassword);
        $features = $this->extractFeatures($inputs);
        $heuristicScore = $this->calculateHeuristicScore($features);
        $mlProbability = $this->predictWithPython($inputs);

        $finalScore = min(100.0, round(($mlProbability * 100 * 0.7) + ($heuristicScore * 0.3), 2));
        $level = $this->classifyLevel($finalScore);
        $isFraud = $finalScore >= 40.0;

        return [
            'score' => $finalScore,
            'level' => $level,
            'is_fraud' => $isFraud,
            'prediction' => $isFraud ? '1' : '0',
            'probabilities' => [
                'legit' => round(1 - $mlProbability, 4),
                'fraud' => round($mlProbability, 4),
            ],
            'ml_probability' => round($mlProbability, 4),
            'heuristic_score' => $heuristicScore,
            'features' => $features,
            'details' => [
                'email' => $inputs['email'],
                'username' => $inputs['username'],
                'full_name' => $inputs['full_name'],
                'created_at' => $inputs['created_at'],
                'has_profile_picture' => $inputs['has_profile_picture'],
            ],
        ];
    }

    public function getStats(): array
    {
        return [
            'trained' => is_file($this->modelPath),
            'model_size' => is_file($this->modelPath) ? round(filesize($this->modelPath) / 1024, 2) . ' KB' : null,
            'last_trained' => is_file($this->modelPath) ? date('d/m/Y H:i', filemtime($this->modelPath)) : null,
            'model_path' => $this->modelPath,
            'predict_script' => $this->predictScript,
        ];
    }

    public function testPrediction(array $testData): array
    {
        $user = new User();
        $plainPassword = $testData['password'] ?? null;

        if (isset($testData['email'])) {
            $user->setEmail($testData['email']);
        }

        if (isset($testData['nom'])) {
            $user->setNom($testData['nom']);
        } elseif (isset($testData['full_name'])) {
            $user->setNom($testData['full_name']);
        }

        if (isset($testData['prenom'])) {
            $user->setPrenom($testData['prenom']);
        } elseif (isset($testData['username'])) {
            $user->setPrenom($testData['username']);
        }

        if (isset($testData['profile_picture'])) {
            $user->setProfilePicture($testData['profile_picture']);
        } elseif (isset($testData['has_profile_picture'])) {
            $user->setProfilePicture((int) $testData['has_profile_picture'] === 1 ? 'profile.jpg' : null);
        }

        if (isset($testData['created_at'])) {
            $user->setCreatedAt(new \DateTime($testData['created_at']));
        }

        return $this->predict($user, $plainPassword);
    }

    public function extractFeatures(array $inputs): array
    {
        $email = strtolower($inputs['email']);
        $username = strtolower($inputs['username']);
        $fullName = strtolower($inputs['full_name']);
        $password = strtolower($inputs['password']);
        $accountAgeDays = $this->getAccountAgeDays($inputs['created_at']);

        return [
            'email_disposable' => $this->isDisposableEmail($email) ? 1 : 0,
            'email_suspicious_format' => $this->isSuspiciousEmailFormat($email) ? 1 : 0,
            'name_suspect' => $this->isSuspiciousName($fullName) ? 1 : 0,
            'username_suspect' => $this->isSuspiciousUsername($username) ? 1 : 0,
            'password_weak' => $this->isWeakPassword($password) ? 1 : 0,
            'account_recent' => $accountAgeDays < 7 ? 1 : 0,
            'account_today' => $accountAgeDays < 1 ? 1 : 0,
            'no_profile_picture' => (int) $inputs['has_profile_picture'] === 0 ? 1 : 0,
            'account_age_normalized' => min(1.0, max(0.0, $accountAgeDays / 365)),
        ];
    }

    private function buildPythonInputs(User $user, ?string $plainPassword): array
    {
        return [
            'email' => (string) ($user->getEmail() ?? ''),
            'username' => (string) ($user->getPrenom() ?? ''),
            'full_name' => (string) ($user->getNom() ?? ''),
            'password' => 'hidden',
            'created_at' => $this->formatDate($user->getCreatedAt()),
            'has_profile_picture' => $user->getProfilePicture() ? 1 : 0,
        ];
    }

    private function predictWithPython(array $inputs): float
    {
        if (!is_file($this->predictScript)) {
            return $this->calculateHeuristicScore($this->extractFeatures($inputs)) / 100;
        }

        $process = new Process([
            $this->pythonBinary,
            $this->predictScript,
            $inputs['email'],
            $inputs['username'],
            $inputs['full_name'],
            $inputs['password'],
            $inputs['created_at'],
            (string) $inputs['has_profile_picture'],
        ], $this->projectDir);

        $process->setTimeout(15);
        $process->run();

        if (!$process->isSuccessful()) {
            return $this->calculateHeuristicScore($this->extractFeatures($inputs)) / 100;
        }

        if (!preg_match('/PROBABILITY:([0-9]*\.?[0-9]+)/', $process->getOutput(), $matches)) {
            return $this->calculateHeuristicScore($this->extractFeatures($inputs)) / 100;
        }

        return min(1.0, max(0.0, (float) $matches[1]));
    }

    private function calculateHeuristicScore(array $features): int
    {
        $score = 0;
        $score += $features['email_disposable'] === 1 ? 30 : 0;
        $score += $features['name_suspect'] === 1 ? 25 : 0;
        $score += $features['username_suspect'] === 1 ? 20 : 0;
        $score += $features['no_profile_picture'] === 1 ? 10 : 0;
        $score += $features['account_today'] === 1 ? 15 : ($features['account_recent'] === 1 ? 10 : 0);

        return min(100, $score);
    }

    private function classifyLevel(float $score): string
    {
        if ($score >= 60.0) {
            return 'CRITIQUE';
        }

        if ($score >= 35.0) {
            return 'SUSPECT';
        }

        return 'LEGITIME';
    }

    private function isDisposableEmail(string $email): bool
    {
        $parts = explode('@', $email);
        if (count($parts) < 2) {
            return false;
        }

        return in_array($parts[1], self::DISPOSABLE_DOMAINS, true);
    }

    private function isSuspiciousEmailFormat(string $email): bool
    {
        $localPart = explode('@', $email)[0] ?? '';

        return str_contains($email, '+') || strlen($localPart) > 20;
    }

    private function isSuspiciousName(string $fullName): bool
    {
        return $fullName === ''
            || strlen($fullName) <= 3
            || (strlen($fullName) >= 4 && count(array_unique(str_split($fullName))) === 1)
            || str_contains($fullName, 'test')
            || str_contains($fullName, 'admin')
            || str_contains($fullName, 'fake')
            || str_contains($fullName, 'user')
            || str_contains($fullName, 'temp')
            || str_contains($fullName, 'aaa')
            || str_contains($fullName, 'bbb')
            || str_contains($fullName, 'xxx');
    }

    private function isSuspiciousUsername(string $username): bool
    {
        return $username === ''
            || strlen($username) <= 3
            || (strlen($username) >= 4 && count(array_unique(str_split($username))) === 1)
            || preg_match('/^[0-9]+$/', $username) === 1
            || str_starts_with($username, 'user')
            || str_starts_with($username, 'test')
            || str_starts_with($username, 'admin')
            || str_starts_with($username, 'temp')
            || str_starts_with($username, 'new')
            || str_starts_with($username, 'guest');
    }

    private function isWeakPassword(string $password): bool
    {
        return $password === ''
            || strlen($password) < 6
            || in_array($password, self::WEAK_PASSWORDS, true);
    }

    private function getAccountAgeDays(string $createdAt): int
    {
        try {
            $created = new \DateTimeImmutable($createdAt);
            $now = new \DateTimeImmutable();

            return max(0, (int) $created->diff($now)->format('%a'));
        } catch (\Exception) {
            return 30;
        }
    }

    private function formatDate(?\DateTimeInterface $date): string
    {
        return ($date ?? new \DateTimeImmutable())->format('Y-m-d H:i:s');
    }

    private function parseAccuracy(string $output): string
    {
        if (preg_match('/ACCURACY:([0-9]*\.?[0-9]+)/', $output, $matches)) {
            return (string) round(((float) $matches[1]) * 100, 2);
        }

        return 'n/a';
    }
}
