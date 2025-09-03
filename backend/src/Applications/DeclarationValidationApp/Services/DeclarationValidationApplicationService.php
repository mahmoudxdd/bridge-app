<?php

namespace App\Applications\DeclarationValidationApp\Services;

use App\Service\DeclarationValidationService;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Psr\Log\LoggerInterface;

class DeclarationValidationApplicationService
{
    public function __construct(
        private readonly DeclarationValidationService $validationService,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Valide une déclaration à partir de données JSON
     */
    public function validateDeclarationData(array $data): array
    {
        try {
            $this->logger->info('Début de validation de déclaration', [
                'data_keys' => array_keys($data),
                'operations_count' => count($data['operations'] ?? [])
            ]);

            // Valider la déclaration
            $validationResult = $this->validationService->validateDeclaration($data);

            $this->logger->info('Validation de déclaration terminée', [
                'is_valid' => $validationResult['is_valid'] ?? false,
                'errors_count' => count($validationResult['errors'] ?? []),
                'warnings_count' => count($validationResult['warnings'] ?? [])
            ]);

            return $validationResult;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la validation de déclaration', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'is_valid' => false,
                'errors' => [
                    [
                        'field' => 'system_error',
                        'message' => 'Erreur système: ' . $e->getMessage()
                    ]
                ],
                'warnings' => []
            ];
        }
    }

    /**
     * Valide un fichier de déclaration uploadé
     */
    public function validateDeclarationFile(UploadedFile $uploadedFile): array
    {
        try {
            // Validation du fichier
            $fileValidation = $this->validateUploadedFile($uploadedFile);
            if (!$fileValidation['valid']) {
                return [
                    'is_valid' => false,
                    'errors' => [
                        [
                            'field' => 'file',
                            'message' => $fileValidation['message']
                        ]
                    ],
                    'warnings' => []
                ];
            }

            // Lire le contenu du fichier
            $content = file_get_contents($uploadedFile->getPathname());
            $data = json_decode($content, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'is_valid' => false,
                    'errors' => [
                        [
                            'field' => 'json_format',
                            'message' => 'Format JSON invalide: ' . json_last_error_msg()
                        ]
                    ],
                    'warnings' => []
                ];
            }

            // Valider la déclaration
            return $this->validateDeclarationData($data);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la validation du fichier', [
                'filename' => $uploadedFile->getClientOriginalName(),
                'error' => $e->getMessage()
            ]);

            return [
                'is_valid' => false,
                'errors' => [
                    [
                        'field' => 'system_error',
                        'message' => 'Erreur système: ' . $e->getMessage()
                    ]
                ],
                'warnings' => []
            ];
        }
    }

    /**
     * Valide un fichier uploadé
     */
    private function validateUploadedFile(UploadedFile $file): array
    {
        // Vérifier l'extension du fichier
        if ($file->getClientOriginalExtension() !== 'json') {
            return [
                'valid' => false,
                'message' => 'Le fichier doit être au format JSON.'
            ];
        }

        // Vérifier la taille (max 10MB)
        if ($file->getSize() > 10 * 1024 * 1024) {
            return [
                'valid' => false,
                'message' => 'Fichier trop volumineux (max 10MB)'
            ];
        }

        // Vérifier le MIME type
        $allowedMimeTypes = [
            'application/json',
            'text/plain'
        ];

        if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
            return [
                'valid' => false,
                'message' => 'Type MIME non autorisé'
            ];
        }

        return ['valid' => true];
    }

    /**
     * Récupère les référentiels de validation
     */
    public function getReferentials(): array
    {
        try {
            // Retourner les référentiels utilisés pour la validation
            return [
                'operation_types' => [
                    'ACHAT' => 'Achat de devises',
                    'VENTE' => 'Vente de devises',
                    'CHANGE' => 'Change de devises'
                ],
                'currency_codes' => [
                    'EUR' => 'Euro',
                    'USD' => 'Dollar américain',
                    'GBP' => 'Livre sterling',
                    'CHF' => 'Franc suisse',
                    'JPY' => 'Yen japonais',
                    'CAD' => 'Dollar canadien',
                    'AUD' => 'Dollar australien'
                ],
                'validation_rules' => [
                    'max_amount_per_operation' => 10000,
                    'required_fields' => [
                        'header' => [
                            'record_type',
                            'bureau_identifier',
                            'declaration_period',
                            'cash_balance_counter_value',
                            'number_of_entries'
                        ],
                        'operation' => [
                            'record_type',
                            'operation_type',
                            'currency_code',
                            'currency_amount',
                            'exchange_rate',
                            'dinar_counter_value',
                            'operation_date'
                        ]
                    ]
                ]
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des référentiels', [
                'error' => $e->getMessage()
            ]);

            return [
                'error' => 'Erreur lors de la récupération des référentiels'
            ];
        }
    }

    /**
     * Génère un exemple de déclaration valide
     */
    public function generateExampleDeclaration(): array
    {
        return [
            'header' => [
                'record_type' => 'E',
                'bureau_identifier' => '0001',
                'declaration_period' => '012024',
                'cash_balance_counter_value' => '1500000.00',
                'number_of_entries' => '3'
            ],
            'operations' => [
                [
                    'record_type' => 'D',
                    'operation_type' => 'ACHAT',
                    'currency_code' => 'EUR',
                    'currency_amount' => '1000.00',
                    'exchange_rate' => '3.2500',
                    'dinar_counter_value' => '3250.00',
                    'operation_date' => '15012024',
                    'currency_denominations' => [
                        'bills_500' => 2,
                        'bills_200' => 0,
                        'bills_100' => 0,
                        'bills_50' => 0,
                        'bills_20' => 0,
                        'bills_10' => 0,
                        'bills_5' => 0,
                        'coins_2' => 0,
                        'coins_1' => 0,
                        'coins_0_5' => 0
                    ]
                ],
                [
                    'record_type' => 'D',
                    'operation_type' => 'VENTE',
                    'currency_code' => 'USD',
                    'currency_amount' => '500.00',
                    'exchange_rate' => '3.1000',
                    'dinar_counter_value' => '1550.00',
                    'operation_date' => '16012024',
                    'currency_denominations' => [
                        'bills_500' => 1,
                        'bills_200' => 0,
                        'bills_100' => 0,
                        'bills_50' => 0,
                        'bills_20' => 0,
                        'bills_10' => 0,
                        'bills_5' => 0,
                        'coins_2' => 0,
                        'coins_1' => 0,
                        'coins_0_5' => 0
                    ]
                ]
            ]
        ];
    }
}
