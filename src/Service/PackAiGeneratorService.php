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
        $price = (float) ($evenement->getPrix() ?? 0.0);
        $estimatedBudget = $price * max(1, $capacity) * 0.35;
        $budget = $budgetOverride !== null && $budgetOverride > 0 ? $budgetOverride : $estimatedBudget;

        $payload = [
            'titre' => (string) ($evenement->getTitre() ?? ''),
            'categorie' => (string) ($evenement->getCategorie() ?? ''),
            'capacite' => $capacity,
            'nbPlaces' => $capacity,
            'prix' => $price,
            'lieu' => (string) ($evenement->getLieu() ?? $evenement->getAdresse() ?? ''),
            'adresse' => (string) ($evenement->getAdresse() ?? ''),
            'dateEvenement' => $evenement->getDateEvenement()?->format('Y-m-d'),
            'budget' => round(max(1.0, (float) $budget), 2),
        ];

        $scriptPath = $this->getScriptPath();
        if (!is_file($scriptPath)) {
            return $this->generateWithLocalRules($evenement);
        }

        $process = new Process([
            $this->getPythonBinary(),
            $scriptPath,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $this->getModelPath(),
        ]);
        $process->setWorkingDirectory((string) $this->parameterBag->get('kernel.project_dir'));
        $process->setTimeout(90);

        try {
            $process->run();
        } catch (\Throwable $e) {
            return $this->generateWithLocalRules($evenement);
        }

        if (!$process->isSuccessful()) {
            return $this->generateWithLocalRules($evenement);
        }

        $decoded = json_decode(trim($process->getOutput()), true);
        if (!is_array($decoded) || !($decoded['success'] ?? false) || !is_array($decoded['packs'] ?? null)) {
            return $this->generateWithLocalRules($evenement);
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

    /**
     * @return array{success: bool, packs: array<int, array{nom_pack:string,montant_suggere:float,avantages:array<int,string>}>}
     */
    private function generateWithLocalRules(Evenement $evenement): array
    {
        $title = $this->safe($evenement->getTitre(), 'Evenement');
        $category = $this->safe($evenement->getCategorie(), 'general');
        $capacity = max(0, (int) ($evenement->getNbPlaces() ?? 0));
        $price = max(0.0, (float) ($evenement->getPrix() ?? 0.0));

        $levels = ['Standard', 'Premium', 'Signature', 'Or', 'Argent', 'Platine', 'VIP', 'Elite', 'Exclusif'];
        shuffle($levels);
        $level = $levels[0];

        return [
            'success' => true,
            'packs' => [[
                'nom_pack' => sprintf('Pack %s - %s', $level, $title),
                'montant_suggere' => $this->calculateSuggestedAmount($price, $capacity, $category),
                'avantages' => $this->buildBenefits($evenement, $level, $category),
            ]],
        ];
    }

    private function calculateSuggestedAmount(float $price, int $capacity, string $category): float
    {
        $base = max(450.0, ($price * max(1, $capacity) * 0.22));
        $category = strtolower($category);

        if (str_contains($category, 'mus') || str_contains($category, 'vip') || str_contains($category, 'chant')) {
            $base *= 1.35;
        } elseif (str_contains($category, 'sport')) {
            $base *= 1.25;
        } elseif (str_contains($category, 'thea') || str_contains($category, 'th')) {
            $base *= 1.15;
        } else {
            $base *= 1.08;
        }

        $visibilityBoost = 1.0 + min($capacity, 4000) / 4000 * 0.35;
        $randomFactor = random_int(94, 108) / 100;

        return round($base * $visibilityBoost * $randomFactor, 1);
    }

    /**
     * @return string[]
     */
    private function buildBenefits(Evenement $evenement, string $level, string $category): array
    {
        $title = $this->safe($evenement->getTitre(), "l'evenement");
        $place = $this->safe($evenement->getLieu(), $this->safe($evenement->getAdresse(), ''));

        $pool = [
            sprintf('Visibilite du logo sur les supports officiels de %s', $title),
            'Mention du sponsor sur les publications reseaux sociaux et le teaser',
            sprintf('Logo present sur les billets et affiches de %s', $title),
            'Insertion de flyers ou d echantillons dans les sacs remis aux participants',
            'Stand d activation dedie pour rencontrer le public',
            'Acces exclusif aux coulisses ou zones VIP',
            'Invitation a la soiree de lancement ou de cloture',
            'Prise de parole lors de l inauguration de l evenement',
            'Remise d un prix special au nom du sponsor pendant un moment cle',
            'Droits d utilisation de l image de l evenement pour vos campagnes',
        ];

        if ($place !== '') {
            $pool[] = sprintf('Presence de marque physique sur site a %s', $place);
            $pool[] = sprintf('Signaletique personnalisee a l entree de %s', $place);
        }

        $normalizedCategory = strtolower($category);
        if (str_contains($normalizedCategory, 'mus')) {
            $pool[] = 'Branding scene, backstage ou espace VIP selon disponibilite';
            $pool[] = 'Possibilite d organiser un Meet & Greet exclusif avec les artistes';
        } elseif (str_contains($normalizedCategory, 'sport')) {
            $pool[] = 'Visibilite forte sur les zones d animation, dossards ou podium';
            $pool[] = 'Naming officiel d une epreuve specifique de l evenement';
        } elseif (str_contains($normalizedCategory, 'thea') || str_contains($normalizedCategory, 'th')) {
            $pool[] = 'Insertion prioritaire du sponsor dans le programme et l accueil public';
        } else {
            $pool[] = 'Emplacement de choix pour votre stand d activation';
        }

        shuffle($pool);
        $selection = array_slice($pool, 0, random_int(3, 5));

        if (in_array($level, ['Signature', 'Platine', 'VIP'], true)) {
            array_unshift($selection, 'Statut de Partenaire Officiel exclusif');
        }

        if ($evenement->getDateEvenement()) {
            $selection[] = sprintf(
                'Operation de visibilite valable pour l evenement du %s',
                $evenement->getDateEvenement()->format('d/m/Y')
            );
        }

        return $selection;
    }

    private function safe(?string $value, string $fallback): string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : $fallback;
    }

    private function getPythonBinary(): string
    {
        $value = $_ENV['PYTHON_BINARY'] ?? $_SERVER['PYTHON_BINARY'] ?? getenv('PYTHON_BINARY') ?: 'python';
        $trimmed = trim((string) $value);
        return $trimmed !== '' ? $trimmed : 'python';
    }

    private function getScriptPath(): string
    {
        return (string) $this->parameterBag->get('kernel.project_dir') . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'pack_generator.py';
    }

    private function getModelPath(): string
    {
        $configured = $_ENV['PACK_AI_MODEL_PATH'] ?? $_SERVER['PACK_AI_MODEL_PATH'] ?? getenv('PACK_AI_MODEL_PATH') ?: '';
        $trimmed = trim((string) $configured);
        if ($trimmed !== '') {
            return $trimmed;
        }

        return (string) $this->parameterBag->get('kernel.project_dir')
            . DIRECTORY_SEPARATOR . 'var'
            . DIRECTORY_SEPARATOR . 'models'
            . DIRECTORY_SEPARATOR . 'pack_generator_model.joblib';
    }
}
