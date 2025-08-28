<?php

namespace App\Applications\FileValidationApp\Parsers;

class PdfParser implements FileParserInterface
{
    public function parse(string $filePath): ?array
    {
        if (!$this->canParse($filePath)) {
            return null;
        }

        try {
            // Pour cette implémentation de base, nous allons extraire le texte du PDF
            // et essayer de parser les données structurées
            $text = $this->extractTextFromPdf($filePath);
            
            if (!$text) {
                return null;
            }

            return $this->parseTextContent($text);

        } catch (\Exception $e) {
            return null;
        }
    }

    public function canParse(string $filePath): bool
    {
        if (!file_exists($filePath)) {
            return false;
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        return in_array($extension, $this->getSupportedTypes());
    }

    public function getSupportedTypes(): array
    {
        return ['pdf'];
    }

    /**
     * Extrait le texte d'un fichier PDF
     * Note: Cette implémentation basique utilise des outils système
     * Pour une solution plus robuste, utiliser une bibliothèque comme TCPDF ou Smalot\PdfParser
     */
    private function extractTextFromPdf(string $filePath): ?string
    {
        // Méthode 1: Utiliser pdftotext si disponible
        if ($this->isPdftotextAvailable()) {
            return $this->extractWithPdftotext($filePath);
        }

        // Méthode 2: Utiliser une bibliothèque PHP (si installée)
        if (class_exists('\Smalot\PdfParser\Parser')) {
            return $this->extractWithSmalotParser($filePath);
        }

        // Méthode 3: Extraction basique (très limitée)
        return $this->extractBasicText($filePath);
    }

    /**
     * Vérifie si pdftotext est disponible
     */
    private function isPdftotextAvailable(): bool
    {
        $output = [];
        $returnVar = 0;
        exec('which pdftotext 2>/dev/null', $output, $returnVar);
        return $returnVar === 0;
    }

    /**
     * Extrait le texte avec pdftotext
     */
    private function extractWithPdftotext(string $filePath): ?string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'pdf_text_');
        $command = sprintf('pdftotext "%s" "%s" 2>/dev/null', escapeshellarg($filePath), escapeshellarg($tempFile));
        
        exec($command, $output, $returnVar);
        
        if ($returnVar === 0 && file_exists($tempFile)) {
            $text = file_get_contents($tempFile);
            unlink($tempFile);
            return $text ?: null;
        }
        
        if (file_exists($tempFile)) {
            unlink($tempFile);
        }
        
        return null;
    }

    /**
     * Extrait le texte avec Smalot PDF Parser
     */
    private function extractWithSmalotParser(string $filePath): ?string
    {
        try {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($filePath);
            return $pdf->getText();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Extraction basique très limitée
     */
    private function extractBasicText(string $filePath): ?string
    {
        // Cette méthode est très basique et ne fonctionnera que pour des PDFs très simples
        $content = file_get_contents($filePath);
        
        if (!$content) {
            return null;
        }

        // Rechercher des patterns de texte dans le PDF
        $text = '';
        if (preg_match_all('/\((.*?)\)/', $content, $matches)) {
            $text = implode(' ', $matches[1]);
        }

        return $text ?: null;
    }

    /**
     * Parse le contenu textuel extrait pour identifier les données BCT
     */
    private function parseTextContent(string $text): ?array
    {
        $data = [
            'header' => null,
            'details' => []
        ];

        $lines = explode("\n", $text);
        $currentSection = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }

            // Détecter les sections
            if (strpos($line, 'ENTETE') !== false || strpos($line, 'EN-TETE') !== false) {
                $currentSection = 'header';
                continue;
            }

            if (strpos($line, 'DETAILS') !== false || strpos($line, 'OPERATIONS') !== false) {
                $currentSection = 'details';
                continue;
            }

            // Parser les données selon la section
            if ($currentSection === 'header') {
                $headerData = $this->parseHeaderLine($line);
                if ($headerData) {
                    $data['header'] = array_merge($data['header'] ?? [], $headerData);
                }
            } elseif ($currentSection === 'details') {
                $detailData = $this->parseDetailLine($line);
                if ($detailData) {
                    $data['details'][] = $detailData;
                }
            }
        }

        // Essayer de détecter automatiquement si pas de sections explicites
        if (!$data['header'] && !$data['details']) {
            $data = $this->autoDetectStructure($text);
        }

        return $data['header'] || $data['details'] ? $data : null;
    }

    /**
     * Parse une ligne d'en-tête
     */
    private function parseHeaderLine(string $line): ?array
    {
        $data = [];

        // Rechercher des patterns spécifiques
        $patterns = [
            'bureau_identifier' => '/Bureau[:\s]+(\d{4})/i',
            'declaration_period' => '/P[eé]riode[:\s]+(\d{6})/i',
            'number_of_entries' => '/Nombre[:\s]+(\d+)/i',
            'cash_balance_counter_value' => '/Solde[:\s]+([\d,.]+)/i'
        ];

        foreach ($patterns as $field => $pattern) {
            if (preg_match($pattern, $line, $matches)) {
                $data[$field] = $matches[1];
            }
        }

        // Si c'est une ligne avec des valeurs séparées
        if (strpos($line, '|') !== false || strpos($line, ';') !== false) {
            $separator = strpos($line, '|') !== false ? '|' : ';';
            $values = array_map('trim', explode($separator, $line));
            
            if (count($values) >= 5) {
                $data = [
                    'record_type' => $values[0] ?? 'E',
                    'bureau_identifier' => $values[1] ?? '',
                    'declaration_period' => $values[2] ?? '',
                    'cash_balance_counter_value' => $values[3] ?? '',
                    'number_of_entries' => $values[4] ?? ''
                ];
            }
        }

        return !empty($data) ? $data : null;
    }

    /**
     * Parse une ligne de détail
     */
    private function parseDetailLine(string $line): ?array
    {
        $data = [];

        // Si c'est une ligne avec des valeurs séparées
        if (strpos($line, '|') !== false || strpos($line, ';') !== false) {
            $separator = strpos($line, '|') !== false ? '|' : ';';
            $values = array_map('trim', explode($separator, $line));
            
            if (count($values) >= 10) {
                $data = [
                    'record_type' => $values[0] ?? 'D',
                    'bureau_identifier' => $values[1] ?? '',
                    'cashier_id' => $values[2] ?? '',
                    'operation_date' => $values[3] ?? '',
                    'currency_amount' => $values[4] ?? '',
                    'currency_code' => $values[5] ?? '',
                    'currency_denominations' => $values[6] ?? '',
                    'exchange_rate' => $values[7] ?? '',
                    'dinar_counter_value' => $values[8] ?? '',
                    'operation_type' => $values[9] ?? ''
                ];
            }
        }

        // Rechercher des patterns spécifiques pour les opérations
        $operationPatterns = [
            'operation_type' => '/(A[0-3]|V[0-3])/i',
            'currency_code' => '/(\d{3})\s*(EUR|USD|GBP)/i',
            'currency_amount' => '/([\d,.]+)\s*(EUR|USD|GBP)/i'
        ];

        foreach ($operationPatterns as $field => $pattern) {
            if (preg_match($pattern, $line, $matches)) {
                $data[$field] = $matches[1];
            }
        }

        return !empty($data) ? $data : null;
    }

    /**
     * Détection automatique de la structure
     */
    private function autoDetectStructure(string $text): array
    {
        $data = [
            'header' => null,
            'details' => []
        ];

        // Rechercher des patterns de codes d'enregistrement
        if (preg_match('/E\s+(\d{4})\s+(\d{6})\s+([\d,.]+)\s+(\d+)/', $text, $matches)) {
            $data['header'] = [
                'record_type' => 'E',
                'bureau_identifier' => $matches[1],
                'declaration_period' => $matches[2],
                'cash_balance_counter_value' => $matches[3],
                'number_of_entries' => $matches[4]
            ];
        }

        // Rechercher des patterns d'opérations
        if (preg_match_all('/D\s+(\d{4})\s+(\w+)\s+(\d{14})\s+([\d,.]+)\s+(\d{3})/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $data['details'][] = [
                    'record_type' => 'D',
                    'bureau_identifier' => $match[1],
                    'cashier_id' => $match[2],
                    'operation_date' => $match[3],
                    'currency_amount' => $match[4],
                    'currency_code' => $match[5]
                ];
            }
        }

        return $data;
    }
}
