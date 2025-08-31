<?php

namespace App\Controller;

use App\Repository\MonthlyDeclarationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/public/bct', name: 'api_public_bct_')]
class PublicBctController extends AbstractController
{
    public function __construct(
        private MonthlyDeclarationRepository $monthlyDeclarationRepository
    ) {}

    /**
     * Get example monthly declarations from database in BCT hierarchical format (Public endpoint)
     */
    #[Route('/examples', name: 'examples', methods: ['GET'])]
    public function getExampleDeclarations(Request $request): JsonResponse
    {
        try {
            // Get filtering parameters
            $filters = [
                'bureau_code' => $request->query->get('bureau_code'),
                'declaration_period' => $request->query->get('declaration_period'),
                'operation_type' => $request->query->get('operation_type'),
                'year' => $request->query->get('year'),
                'month' => $request->query->get('month'),
                'date_from' => $request->query->get('date_from'),
                'date_to' => $request->query->get('date_to')
            ];

            // Remove null filters
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            // Get monthly declarations from database
            $monthlyDeclarations = $this->monthlyDeclarationRepository->findWithFilters($filters);

            // Format response in BCT hierarchical structure
            $response = [];
            foreach ($monthlyDeclarations as $declaration) {
                $declarationData = [
                    'declaration_period' => $declaration->getDeclarationPeriod(),
                    'bureau_code' => $declaration->getBureauCode(),
                    'operations' => []
                ];

                foreach ($declaration->getOperations() as $operation) {
                    $operationData = [
                        'header' => [
                            'record_type' => $operation->getHeaderRecordType() ?? 'E',
                            'office_id' => $operation->getHeaderOfficeId() ?? $declaration->getBureauCode(),
                            'declaration_period' => $operation->getHeaderDeclarationPeriod() ?? $declaration->getDeclarationPeriod(),
                            'counter_value_dinars' => $operation->getHeaderCounterValueDinars() ?? $operation->getDinarCounterValue(),
                            'number_of_entries' => (string) ($operation->getHeaderNumberOfEntries() ?? 1)
                        ],
                        'detail' => [
                            'record_type' => $operation->getDetailRecordType() ?? 'D',
                            'bureau_identifier' => $declaration->getBureauCode(),
                            'cashier_id' => $operation->getCashierId(),
                            'operation_date' => $operation->getOperationDate()->format('d/m/Y H:i:s'),
                            'currency_amount' => $operation->getCurrencyAmount(),
                            'currency_code' => $operation->getCurrencyCode(),
                            'operation_type' => $operation->getOperationType()
                        ]
                    ];

                    // Add conditional fields based on operation type
                    $detail = &$operationData['detail'];
                    
                    if ($operation->getCurrencyDenominations()) {
                        $detail['currency_denominations'] = $operation->getCurrencyDenominations();
                    }
                    if ($operation->getExchangeRate()) {
                        $detail['exchange_rate'] = $operation->getExchangeRate();
                    }
                    if ($operation->getDinarCounterValue()) {
                        $detail['dinar_counter_value'] = $operation->getDinarCounterValue();
                    }
                    if ($operation->getOperationNatureCodeAv()) {
                        $detail['operation_nature_code_av'] = $operation->getOperationNatureCodeAv();
                    }
                    if ($operation->getOperationNatureCodeBp()) {
                        $detail['operation_nature_code_bp'] = $operation->getOperationNatureCodeBp();
                    }

                    // Client information (only for A0 and V0)
                    if (in_array($operation->getOperationType(), ['A0', 'V0'])) {
                        if ($operation->getClientIdentifierType()) {
                            $detail['client_identifier_type'] = $operation->getClientIdentifierType();
                        }
                        if ($operation->getClientIdentifierCode()) {
                            $detail['client_identifier_code'] = $operation->getClientIdentifierCode();
                        }
                        if ($operation->getClientLastName()) {
                            $detail['client_last_name'] = $operation->getClientLastName();
                        }
                        if ($operation->getClientFirstName()) {
                            $detail['client_first_name'] = $operation->getClientFirstName();
                        }
                        if ($operation->getClientNationality()) {
                            $detail['client_nationality'] = $operation->getClientNationality();
                        }
                        if ($operation->getCountryOfOriginCode()) {
                            $detail['country_of_origin_code'] = $operation->getCountryOfOriginCode();
                        }
                    }

                    // Voucher and reference fields
                    if ($operation->getPurchaseVoucherNumber()) {
                        $detail['purchase_voucher_number'] = $operation->getPurchaseVoucherNumber();
                    }
                    if ($operation->getAuthorizedIntermediaryForDomiciliation()) {
                        $detail['authorized_intermediary_for_domiciliation'] = $operation->getAuthorizedIntermediaryForDomiciliation();
                    }
                    if ($operation->getAccountWithdrawalVoucher()) {
                        $detail['account_withdrawal_voucher'] = $operation->getAccountWithdrawalVoucher();
                    }
                    if ($operation->getSaleVoucherIa()) {
                        $detail['sale_voucher_ia'] = $operation->getSaleVoucherIa();
                    }
                    if ($operation->getInitialPurchaseVoucherNr()) {
                        $detail['initial_purchase_voucher_nr'] = $operation->getInitialPurchaseVoucherNr();
                    }
                    if ($operation->getInitialPurchaseIntermediaryNr()) {
                        $detail['initial_purchase_intermediary_nr'] = $operation->getInitialPurchaseIntermediaryNr();
                    }
                    if ($operation->getAccountDepositVoucher()) {
                        $detail['account_deposit_voucher'] = $operation->getAccountDepositVoucher();
                    }
                    if ($operation->getAuthorizedIntermediaryForSale()) {
                        $detail['authorized_intermediary_for_sale'] = $operation->getAuthorizedIntermediaryForSale();
                    }
                    if ($operation->getEmissionVoucherNumber()) {
                        $detail['emission_voucher_number'] = $operation->getEmissionVoucherNumber();
                    }
                    if ($operation->getTransactionReference()) {
                        $detail['transaction_reference'] = $operation->getTransactionReference();
                    }

                    $declarationData['operations'][] = $operationData;
                }

                $response[] = $declarationData;
            }

            // Get statistics
            $statistics = $this->monthlyDeclarationRepository->getStatistics($filters);

            return $this->json([
                'success' => true,
                'data' => $response,
                'statistics' => $statistics,
                'filters' => $filters,
                'total_declarations' => count($response),
                'message' => 'Déclarations mensuelles BCT récupérées avec succès'
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des déclarations: ' . $e->getMessage(),
                'error_details' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
