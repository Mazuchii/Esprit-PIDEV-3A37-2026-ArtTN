<?php

namespace App\Service;

use App\Entity\DemandeJob;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CvAnalysisService
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $projectDir,
        private string $pythonBinary = 'python',
        private string $cvAnalyzerScript = '',
        private string $geminiApiKey = '',
        private string $geminiModel = 'gemini-1.5-flash'
    ) {}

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

        $python = $this->analyzeWithPythonScript($cvPath, $jobTitle, $jobDescription);
        if ($python['success']) {
            return $python;
        }
        $pythonError = (string) ($python['error'] ?? 'inconnu');

        $extract = $this->extractTextFromPdf($cvPath);
        $cvText = trim($extract['text']);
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
                'warning' => 'Script Python indisponible: ' . ($python['error'] ?? 'inconnu'),
            ];
        }

        $gemini = $this->getAiScore($cvText, $jobTitle);
        if ($gemini['success']) {
            return [
                'success' => true,
                'score' => max(0, min(100, (int) ($gemini['score'] ?? 0))),
                'summary' => (string) ($gemini['summary'] ?? 'Analyse IA Gemini.'),
                'recommendation' => (string) ($gemini['recommendation'] ?? 'Consulter le detail de l\'analyse.'),
                'strengths' => array_values(array_filter((array) ($gemini['strengths'] ?? []), 'is_string')),
                'weaknesses' => array_values(array_filter((array) ($gemini['weaknesses'] ?? []), 'is_string')),
                'extraction_method' => $extract['method'],
                'text_length' => mb_strlen($cvText),
                'engine' => 'gemini_api',
                'warning' => 'Script Python indisponible, analyse IA Gemini utilisee.',
            ];
        }
        $geminiError = (string) ($gemini['error'] ?? 'inconnu');

        $fallback = $this->analyzeHeuristically($cvText, $jobTitle, $jobDescription);

        return array_merge($fallback, [
            'success' => true,
            'extraction_method' => $extract['method'],
            'text_length' => mb_strlen($cvText),
            'engine' => 'heuristic_php_fallback',
            'warning' => 'Script Python et Gemini indisponibles, score local utilise. '
                . 'Detail Python: ' . mb_substr($pythonError, 0, 200)
                . ' | Detail Gemini: ' . mb_substr($geminiError, 0, 200),
        ]);
    }

    // Appel IA Gemini (fallback quand le script Python n'est pas dispo)
    public function getAiScore(string $cvText, string $jobTitle = 'Developpeur Symfony'): array
    {
        if (trim($this->geminiApiKey) === '') {
            return [
                'success' => false,
                'error' => 'GEMINI_API_KEY non configuree.',
            ];
        }

        $prompt = "Analyse ce CV et donne un score sur 100 pour un poste de {$jobTitle}. "
            . "Retourne uniquement un JSON valide avec les cles: score, summary, recommendation, strengths, weaknesses.\n\n"
            . mb_substr($cvText, 0, 12000);

        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($this->geminiModel),
            rawurlencode($this->geminiApiKey)
        );

        try {
            $response = $this->httpClient->request('POST', $url, [
                'json' => [
                    'contents' => [[
                        'parts' => [[
                            'text' => $prompt,
                        ]],
                    ]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.2,
                    ],
                ],
                'timeout' => 30,
            ]);

            $data = $response->toArray(false);
            if (isset($data['error']['message'])) {
                return [
                    'success' => false,
                    'error' => 'Gemini API: ' . (string) $data['error']['message'],
                ];
            }

            $parts = $data['candidates'][0]['content']['parts'] ?? [];
            $texts = [];
            if (is_array($parts)) {
                foreach ($parts as $part) {
                    $chunk = (string) ($part['text'] ?? '');
                    if ($chunk !== '') {
                        $texts[] = $chunk;
                    }
                }
            }
            $text = trim(implode("\n", $texts));

            if ($text === '') {
                $finishReason = (string) ($data['candidates'][0]['finishReason'] ?? '');
                $feedback = isset($data['promptFeedback']) ? json_encode($data['promptFeedback']) : '';
                return [
                    'success' => false,
                    'error' => 'Reponse Gemini vide. finishReason=' . $finishReason . ' promptFeedback=' . $feedback,
                ];
            }

            $json = $this->extractJsonObject($text);
            if (!is_array($json)) {
                return [
                    'success' => false,
                    'error' => 'Reponse Gemini non exploitable.',
                ];
            }

            return [
                'success' => true,
                'score' => (int) ($json['score'] ?? 0),
                'summary' => (string) ($json['summary'] ?? ''),
                'recommendation' => (string) ($json['recommendation'] ?? ''),
                'strengths' => (array) ($json['strengths'] ?? []),
                'weaknesses' => (array) ($json['weaknesses'] ?? []),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => 'Erreur Gemini: ' . $e->getMessage(),
            ];
        }
    }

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

            $images = glob($tmpDir . DIRECTORY_SEPARATOR . 'page-*.png') ?: [];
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
        $joined = preg_replace('/\\s+/', ' ', $joined ?? '');

        return trim((string) $joined);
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
            $t = str_replace(['\\(', '\\)', '\\n', '\\r', '\\t'], ['(', ')', ' ', ' ', ' '], $p);
            $t = preg_replace('/\\\\[0-7]{1,3}/', ' ', $t ?? '');
            $t = trim((string) $t);
            if (mb_strlen($t) >= 2) {
                $clean[] = $t;
            }
        }

        return implode(' ', $clean);
    }

    private function analyzeHeuristically(string $cvText, string $jobTitle, string $jobDescription): array
    {
        $text = mb_strtolower($cvText);
        $job = mb_strtolower($jobTitle . ' ' . $jobDescription);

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

    private function commandExists(string $command): bool
    {
        return $this->findCommandPath($command) !== null;
    }

    private function detectTools(): array
    {
        return [
            'pdftotext' => $this->commandExists('pdftotext'),
            'pdftoppm' => $this->commandExists('pdftoppm'),
            'tesseract' => $this->commandExists('tesseract'),
        ];
    }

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
            $line = trim(strtok($result, PHP_EOL));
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
