<?php

namespace App\Service;

use App\Entity\DemandeJob;

class CandidatureKpiService
{
    /**
     * @param DemandeJob[] $candidatures
     */
    public function build(array $candidatures): array
    {
        $total = count($candidatures);
        $accepted = 0;
        $declined = 0;
        $pending = 0;
        $scheduled = 0;
        $sumLetterLength = 0;
        $sumMatch = 0.0;
        $offerCounts = [];
        $missingSkillCounts = [];

        foreach ($candidatures as $candidature) {
            $status = (string) ($candidature->getStatus() ?? 'pending');
            if ($status === 'accepted') {
                $accepted++;
            } elseif ($status === 'declined') {
                $declined++;
            } else {
                $pending++;
            }

            if ($candidature->getRdvDate() !== null) {
                $scheduled++;
            }

            $letter = (string) ($candidature->getLettreMotivation() ?? '');
            $sumLetterLength += mb_strlen(trim($letter));

            $offerTitle = (string) ($candidature->getOffre()?->getTitre() ?? 'Sans offre');
            $offerCounts[$offerTitle] = ($offerCounts[$offerTitle] ?? 0) + 1;

            $offerText = (string) (($candidature->getOffre()?->getTitre() ?? '') . ' ' . ($candidature->getOffre()?->getDescription() ?? ''));
            $sumMatch += $this->computeSimpleMatch($letter, $offerText);

            foreach ($this->computeMissingSkills($letter, $offerText) as $skill) {
                $missingSkillCounts[$skill] = ($missingSkillCounts[$skill] ?? 0) + 1;
            }
        }

        arsort($offerCounts);
        arsort($missingSkillCounts);

        $processed = $accepted + $declined;

        return [
            'total' => $total,
            'accepted' => $accepted,
            'declined' => $declined,
            'pending' => $pending,
            'processed' => $processed,
            'processing_rate' => $total > 0 ? round(($processed / $total) * 100, 1) : 0.0,
            'acceptance_rate_processed' => $processed > 0 ? round(($accepted / $processed) * 100, 1) : 0.0,
            'interview_scheduled_count' => $scheduled,
            'interview_scheduled_rate' => $total > 0 ? round(($scheduled / $total) * 100, 1) : 0.0,
            'avg_letter_length' => $total > 0 ? (int) round($sumLetterLength / $total) : 0,
            'avg_offer_match' => $total > 0 ? round($sumMatch / $total, 1) : 0.0,
            'top_offers' => array_slice($offerCounts, 0, 5, true),
            'top_missing_skills' => array_slice($missingSkillCounts, 0, 8, true),
        ];
    }

    private function computeSimpleMatch(string $candidateText, string $offerText): float
    {
        $candidateTokens = array_unique($this->tokens($candidateText));
        $offerTokens = array_unique($this->tokens($offerText));

        if (empty($candidateTokens) || empty($offerTokens)) {
            return 0.0;
        }

        $intersection = array_intersect($candidateTokens, $offerTokens);
        return round((count($intersection) / max(1, count($offerTokens))) * 100, 1);
    }

    /**
     * @return string[]
     */
    private function computeMissingSkills(string $candidateText, string $offerText): array
    {
        $skills = [
            'php', 'symfony', 'laravel', 'mysql', 'postgresql', 'sql', 'api', 'rest',
            'javascript', 'typescript', 'react', 'vue', 'html', 'css', 'docker',
            'git', 'testing', 'python', 'communication', 'leadership',
        ];

        $cand = ' ' . $this->normalize($candidateText) . ' ';
        $offer = ' ' . $this->normalize($offerText) . ' ';

        $missing = [];
        foreach ($skills as $skill) {
            $needle = ' ' . $skill . ' ';
            if (str_contains($offer, $needle) && !str_contains($cand, $needle)) {
                $missing[] = $skill;
            }
        }

        return $missing;
    }

    /**
     * @return string[]
     */
    private function tokens(string $text): array
    {
        $normalized = $this->normalize($text);
        preg_match_all('/[a-z0-9+#._-]{3,}/', $normalized, $m);
        return $m[0] ?? [];
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ]);
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        return trim($text);
    }
}

