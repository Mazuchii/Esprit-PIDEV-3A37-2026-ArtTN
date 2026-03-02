<?php

namespace App\Service;

use App\Entity\Evenement;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Process\Process;

class PackAiGeneratorService
{
    public function __construct(
        private ParameterBagInterface $parameterBag
    ) {}

    /**
     * @return array{
     *   success: bool,
     *   packs?: array<int, array{nom_pack:string,montant_suggere:float,avantages:array<int,string>}>,
     *   error?: string
     * }
     */
    public function generateForEvent(Evenement $evenement, ?float $budgetOverride = null): array
    {
        $capacity = (int) ($evenement->getNbPlaces() ?? 0);
        $estimatedBudget = ($evenement->getPrix() ?? 0.0) * max(1, $capacity) * 0.35;
        $budget = $budgetOverride !== null && $budgetOverride > 0 ? $budgetOverride : $estimatedBudget;

        $payload = [
            'titre' => (string) ($evenement->getTitre() ?? ''),
            'categorie' => (string) ($evenement->getCategorie() ?? ''),
            'capacite' => $capacity,
            'budget' => round(max(1.0, (float) $budget), 2),
        ];

        $scriptPath = $this->getScriptPath();
        if (!is_file($scriptPath)) {
            return ['success' => false, 'error' => 'Script pack_generator.py introuvable.'];
        }

        $process = new Process([
            $this->getPythonBinary(),
            $scriptPath,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $this->getModelPath(),
        ]);
        $projectDirValue = $this->parameterBag->get('kernel.project_dir');
        $projectDir = is_scalar($projectDirValue) ? (string) $projectDirValue : '';
        $process->setWorkingDirectory($projectDir);
        $process->setTimeout(90);

        try {
            $process->run();
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Execution Python impossible: ' . $e->getMessage()];
        }

        if (!$process->isSuccessful()) {
            $error = trim($process->getErrorOutput() . "\n" . $process->getOutput());
            if ($error === '') {
                $error = 'Erreur IA inconnue.';
            }

            return ['success' => false, 'error' => $error];
        }

        $decoded = json_decode(trim($process->getOutput()), true);
        if (!is_array($decoded) || !($decoded['success'] ?? false) || !is_array($decoded['packs'] ?? null)) {
            return ['success' => false, 'error' => 'Reponse JSON invalide du generateur IA.'];
        }

        $packs = [];
        foreach ($decoded['packs'] as $row) {
            $packs[] = [
                'nom_pack' => (string) ($row['nom_pack'] ?? ''),
                'montant_suggere' => (float) ($row['montant_suggere'] ?? 0),
                'avantages' => array_values(array_filter((array) ($row['avantages'] ?? []), 'is_string')),
            ];
        }

        return [
            'success' => true,
            'packs' => $packs,
        ];
    }

    private function getPythonBinary(): string
    {
        $value = $_ENV['PYTHON_BINARY'] ?? $_SERVER['PYTHON_BINARY'] ?? getenv('PYTHON_BINARY') ?: 'python';
        $trimmed = trim((string) $value);
        return $trimmed !== '' ? $trimmed : 'python';
    }

    private function getScriptPath(): string
    {
        $projectDirValue = $this->parameterBag->get('kernel.project_dir');
        $projectDir = is_scalar($projectDirValue) ? (string) $projectDirValue : '';

        return $projectDir . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'pack_generator.py';
    }

    private function getModelPath(): string
    {
        $configured = $_ENV['PACK_AI_MODEL_PATH'] ?? $_SERVER['PACK_AI_MODEL_PATH'] ?? getenv('PACK_AI_MODEL_PATH') ?: '';
        $trimmed = trim((string) $configured);
        if ($trimmed !== '') {
            return $trimmed;
        }

        $projectDirValue = $this->parameterBag->get('kernel.project_dir');
        $projectDir = is_scalar($projectDirValue) ? (string) $projectDirValue : '';

        return $projectDir
            . DIRECTORY_SEPARATOR . 'var'
            . DIRECTORY_SEPARATOR . 'models'
            . DIRECTORY_SEPARATOR . 'pack_generator_model.joblib';
    }
}
