<?php

namespace App\Service;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Entity\MonthlyDeclaration;
use App\Entity\Bureau;

class PdfGenerationService
{
    public function generateDeclarationPdf(array $declarationData, array $operations, Bureau $bureau): string
    {
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);

        // Generate HTML content
        $html = $this->generateHtmlContent($declarationData, $operations, $bureau);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    private function generateHtmlContent(array $declarationData, array $operations, Bureau $bureau): string
    {
        // Calculate totals
        $totalAchats = 0;
        $totalVentes = 0;
        $totalAmountAchats = 0;
        $totalAmountVentes = 0;
        $achatOperations = [];
        $venteOperations = [];

        foreach ($operations as $operation) {
            $operationType = $operation['operation_type'] ?? '';
            $amount = floatval($operation['dinar_counter_value'] ?? $operation['amount_tnd'] ?? 0);

            if (in_array($operationType, ['A0', 'A1', 'A2'])) {
                $totalAchats++;
                $totalAmountAchats += $amount;
                $achatOperations[] = $operation;
            } elseif (in_array($operationType, ['V0', 'V1', 'V2'])) {
                $totalVentes++;
                $totalAmountVentes += $amount;
                $venteOperations[] = $operation;
            }
        }

        $totalOperations = count($operations);
        $totalAmount = $totalAmountAchats + $totalAmountVentes;

        // Get current date
        $currentDate = date('d/m/Y');
        $declarationNumber = 'DCL-' . str_replace('/', '', $declarationData['declaration_period']) . '-' . $bureau->getCode();

        return '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Déclaration Mensuelle des Opérations de Change</title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.3;
            color: #333;
            margin: 0;
            padding: 15px;
            background: white;
        }

        .header {
            text-align: center;
            border-bottom: 3px solid #d32f2f;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .logo-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .logo {
            width: 60px;
            height: 60px;
            background: #d32f2f;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .company-info {
            text-align: center;
            flex-grow: 1;
        }

        .company-name {
            font-size: 20px;
            font-weight: bold;
            color: #d32f2f;
            margin-bottom: 3px;
        }

        .company-subtitle {
            font-size: 12px;
            color: #666;
        }

        .bct-info {
            text-align: right;
            font-size: 9px;
            color: #666;
        }

        .document-title {
            font-size: 16px;
            font-weight: bold;
            color: #d32f2f;
            margin-top: 10px;
        }

        .period-info {
            background: #f0f8ff;
            border: 1px solid #4682b4;
            padding: 10px;
            margin: 15px 0;
            border-radius: 5px;
            text-align: center;
        }

        .period-title {
            font-size: 14px;
            font-weight: bold;
            color: #4682b4;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            background: #f9f9f9;
        }

        .summary-table th,
        .summary-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }

        .summary-table th {
            background: #4682b4;
            color: white;
            font-weight: bold;
            font-size: 10px;
        }

        .operations-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 9px;
        }

        .operations-table th,
        .operations-table td {
            border: 1px solid #ccc;
            padding: 4px;
            text-align: left;
        }

        .operations-table th {
            background: #d32f2f;
            color: white;
            font-weight: bold;
            font-size: 8px;
            text-align: center;
        }

        .operation-row:nth-child(even) {
            background: #f8f8f8;
        }

        .operation-row:nth-child(odd) {
            background: white;
        }

        .achat {
            background-color: #e8f5e8 !important;
            border-left: 3px solid #4caf50;
        }

        .vente {
            background-color: #fff3e0 !important;
            border-left: 3px solid #ff9800;
        }

        .montant {
            text-align: right;
            font-weight: bold;
        }

        .client-info {
            font-size: 8px;
            color: #666;
        }

        .totals-section {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
            font-weight: bold;
        }

        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #ddd;
            font-size: 9px;
            color: #666;
        }

        .signature-section {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
        }

        .signature-box {
            text-align: center;
            width: 150px;
            font-size: 10px;
        }

        .signature-line {
            border-bottom: 1px solid #333;
            height: 40px;
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo-section">
            <div class="logo">BC</div>
            <div class="company-info">
                <div class="company-name">' . strtoupper($bureau->getName()) . '</div>
                <div class="company-subtitle">' . $bureau->getAddress() . ' - Code BCT: ' . $bureau->getCode() . '</div>
            </div>
            <div class="bct-info">
                <div>Date: ' . $currentDate . '</div>
                <div>Déclaration N°: ' . $declarationNumber . '</div>
            </div>
        </div>
        <div class="document-title">DÉCLARATION MENSUELLE DES OPÉRATIONS DE CHANGE</div>
    </div>

    <!-- Bureau Information Section -->
    <div class="bureau-info-section">
        <h3 style="color: #0a2463; border-bottom: 2px solid #0a2463; padding-bottom: 5px; margin-bottom: 15px;">INFORMATIONS BUREAU DE CHANGE</h3>
        <table class="bureau-info-table" style="width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 10px;">
            <tr>
                <td style="padding: 5px; border: 1px solid #ddd; background-color: #f8f9fa; font-weight: bold; width: 15%;">Nom:</td>
                <td style="padding: 5px; border: 1px solid #ddd; width: 35%;">' . htmlspecialchars($bureau->getName()) . '</td>
                <td style="padding: 5px; border: 1px solid #ddd; background-color: #f8f9fa; font-weight: bold; width: 15%;">Code BCT:</td>
                <td style="padding: 5px; border: 1px solid #ddd; width: 35%;">' . htmlspecialchars($bureau->getCode()) . '</td>
            </tr>
            <tr>
                <td style="padding: 5px; border: 1px solid #ddd; background-color: #f8f9fa; font-weight: bold;">Licence N°:</td>
                <td style="padding: 5px; border: 1px solid #ddd;">' . htmlspecialchars($bureau->getLicenseNumber() ?? 'N/A') . '</td>
                <td style="padding: 5px; border: 1px solid #ddd; background-color: #f8f9fa; font-weight: bold;">Ville:</td>
                <td style="padding: 5px; border: 1px solid #ddd;">' . htmlspecialchars($bureau->getCity() ?? 'N/A') . '</td>
            </tr>
            <tr>
                <td style="padding: 5px; border: 1px solid #ddd; background-color: #f8f9fa; font-weight: bold;">Adresse:</td>
                <td colspan="3" style="padding: 5px; border: 1px solid #ddd;">' . htmlspecialchars($bureau->getFullAddress()) . '</td>
            </tr>
            <tr>
                <td style="padding: 5px; border: 1px solid #ddd; background-color: #f8f9fa; font-weight: bold;">Téléphone:</td>
                <td style="padding: 5px; border: 1px solid #ddd;">' . htmlspecialchars($bureau->getPhone() ?? 'N/A') . '</td>
                <td style="padding: 5px; border: 1px solid #ddd; background-color: #f8f9fa; font-weight: bold;">Email:</td>
                <td style="padding: 5px; border: 1px solid #ddd;">' . htmlspecialchars($bureau->getEmail() ?? 'N/A') . '</td>
            </tr>
            <tr>
                <td style="padding: 5px; border: 1px solid #ddd; background-color: #f8f9fa; font-weight: bold;">Responsable:</td>
                <td style="padding: 5px; border: 1px solid #ddd;">' . htmlspecialchars($bureau->getManagerName() ?? 'N/A') . '</td>
                <td style="padding: 5px; border: 1px solid #ddd; background-color: #f8f9fa; font-weight: bold;">Tél. Responsable:</td>
                <td style="padding: 5px; border: 1px solid #ddd;">' . htmlspecialchars($bureau->getManagerPhone() ?? 'N/A') . '</td>
            </tr>
        </table>
    </div>

    <div class="period-info">
        <div class="period-title">PÉRIODE: ' . strtoupper($this->formatPeriod($declarationData['declaration_period'])) . '</div>
        <table style="width: 100%; margin-top: 10px; font-size: 10px;">
            <tr>
                <td style="width: 25%;"><strong>Période de déclaration:</strong></td>
                <td style="width: 25%;">' . htmlspecialchars($declarationData['declaration_period']) . '</td>
                <td style="width: 25%;"><strong>Code Bureau:</strong></td>
                <td style="width: 25%;">' . htmlspecialchars($declarationData['bureau_code']) . '</td>
            </tr>
            <tr>
                <td><strong>Mois:</strong></td>
                <td>' . $declarationData['month'] . '</td>
                <td><strong>Année:</strong></td>
                <td>' . $declarationData['year'] . '</td>
            </tr>
            <tr>
                <td><strong>Total opérations:</strong></td>
                <td>' . $totalOperations . '</td>
                <td><strong>Date génération:</strong></td>
                <td>' . $currentDate . '</td>
            </tr>
        </table>
    </div>

    <h3 style="color: #d32f2f; border-bottom: 2px solid #d32f2f; padding-bottom: 5px;">RÉSUMÉ DES OPÉRATIONS</h3>

    <table class="summary-table">
        <thead>
            <tr>
                <th>TYPE</th>
                <th>NOMBRE</th>
                <th>MONTANT TOTAL TND</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>ACHATS (A0, A1, A2)</strong></td>
                <td>' . $totalAchats . '</td>
                <td>' . number_format($totalAmountAchats, 2, ',', ' ') . ' TND</td>
            </tr>
            <tr>
                <td><strong>VENTES (V0, V1, V2)</strong></td>
                <td>' . $totalVentes . '</td>
                <td>' . number_format($totalAmountVentes, 2, ',', ' ') . ' TND</td>
            </tr>
            <tr style="background: #f0f0f0; font-weight: bold;">
                <td><strong>TOTAL</strong></td>
                <td><strong>' . $totalOperations . '</strong></td>
                <td><strong>' . number_format($totalAmount, 2, ',', ' ') . ' TND</strong></td>
            </tr>
        </tbody>
    </table>

    <h3 style="color: #d32f2f; border-bottom: 2px solid #d32f2f; padding-bottom: 5px;">DÉTAIL DES OPÉRATIONS</h3>

    <table class="operations-table">
        <thead>
            <tr>
                <th>N°</th>
                <th>DATE</th>
                <th>TYPE</th>
                <th>DEVISE</th>
                <th>MONTANT</th>
                <th>COURS</th>
                <th>CVD TND</th>
                <th>CLIENT</th>
            </tr>
        </thead>
        <tbody>';

        $operationNumber = 1;
        foreach ($operations as $operation) {
            $operationType = $operation['operation_type'] ?? '';
            $isAchat = in_array($operationType, ['A0', 'A1', 'A2']);
            $rowClass = $isAchat ? 'achat' : 'vente';

            $html .= '<tr class="operation-row ' . $rowClass . '">
                <td>' . str_pad($operationNumber, 3, '0', STR_PAD_LEFT) . '</td>
                <td>' . date('d/m/Y', strtotime($operation['operation_date'] ?? 'now')) . '</td>
                <td><strong>' . $operationType . '</strong></td>
                <td>' . ($operation['currency_code'] ?? 'EUR') . '</td>
                <td class="montant">' . number_format(floatval($operation['currency_amount'] ?? 0), 2, ',', ' ') . '</td>
                <td>' . number_format(floatval($operation['exchange_rate'] ?? 0), 4, ',', ' ') . '</td>
                <td class="montant">' . number_format(floatval($operation['dinar_counter_value'] ?? $operation['amount_tnd'] ?? 0), 2, ',', ' ') . '</td>
                <td class="client-info">' . ($operation['client_last_name'] ?? 'Client') . '</td>
            </tr>';
            $operationNumber++;
        }

        $html .= '</tbody>
    </table>';

        // Add message if no operations found
        if (empty($operations)) {
            $html .= '<div style="text-align: center; padding: 20px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px; margin: 20px 0;">
                <p style="margin: 0; font-style: italic; color: #856404;">Aucune opération trouvée pour cette période.</p>
            </div>';
        }

        $html .= '<div class="totals-section">
        <h4 style="margin-top: 0; color: #d32f2f;">TOTAUX DE LA PÉRIODE</h4>
        <div class="total-row">
            <span>Total Achats:</span>
            <span>' . number_format($totalAmountAchats, 2, ',', ' ') . ' TND</span>
        </div>
        <div class="total-row">
            <span>Total Ventes:</span>
            <span>' . number_format($totalAmountVentes, 2, ',', ' ') . ' TND</span>
        </div>
        <div class="total-row" style="border-top: 2px solid #d32f2f; padding-top: 8px; color: #d32f2f;">
            <span>TOTAL GÉNÉRAL:</span>
            <span>' . number_format($totalAmount, 2, ',', ' ') . ' TND</span>
        </div>
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line"></div>
            <div>Responsable Bureau</div>
            <div>' . date('d/m/Y') . '</div>
        </div>
        <div class="signature-box">
            <div class="signature-line"></div>
            <div>Cachet et Signature</div>
            <div>' . date('d/m/Y') . '</div>
        </div>
    </div>

    <div class="footer">
        <p>Document généré automatiquement le ' . date('d/m/Y à H:i') . '</p>
        <p>Déclaration conforme aux exigences de la Banque Centrale de Tunisie</p>
    </div>
</body>
</html>';

        return $html;
    }

    private function formatPeriod(string $period): string
    {
        // Convert MM/YYYY to "MOIS YYYY"
        $parts = explode('/', $period);
        if (count($parts) !== 2) {
            return $period;
        }

        $months = [
            '01' => 'JANVIER', '02' => 'FÉVRIER', '03' => 'MARS', '04' => 'AVRIL',
            '05' => 'MAI', '06' => 'JUIN', '07' => 'JUILLET', '08' => 'AOÛT',
            '09' => 'SEPTEMBRE', '10' => 'OCTOBRE', '11' => 'NOVEMBRE', '12' => 'DÉCEMBRE'
        ];

        $monthName = $months[$parts[0]] ?? $parts[0];
        return $monthName . ' ' . $parts[1];
    }
}
