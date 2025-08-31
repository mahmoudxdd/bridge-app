<?php

namespace App\DataFixtures;

use App\Entity\MonthlyDeclaration;
use App\Entity\Operation;
use App\Entity\Bureau;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
class MonthlyDeclarationFixtures extends Fixture implements FixtureGroupInterface
{
    public function load(ObjectManager $manager): void
    {
        // Find or create bureau with code 1234
        $bureau = $manager->getRepository(Bureau::class)->findOneBy(['code' => '1234']);

        if (!$bureau) {
            $bureau = new Bureau();
            $bureau->setCode('1234');
            $bureau->setName('Bureau de Change Exemple');
            $bureau->setAddress('123 Avenue Habib Bourguiba, Tunis');
            $bureau->setCity('Tunis');
            $bureau->setPhone('+216 71 123 456');
            $bureau->setEmail('exemple@bureau.tn');
            $bureau->setLicenseNumber('BCT-2024-EXEMPLE');
            $bureau->setIsActive(true);
            $manager->persist($bureau);
        }

        // Create monthly declaration for July 2024
        $monthlyDeclaration = new MonthlyDeclaration();
        $monthlyDeclaration->setDeclarationPeriod('07/2024');
        $monthlyDeclaration->setBureauCode('1234');
        $monthlyDeclaration->setBureau($bureau);
        $monthlyDeclaration->setMonth(7);
        $monthlyDeclaration->setYear(2024);
        $monthlyDeclaration->setStatus('VALIDEE');

        // Load example operations from JSON structure
        $operations = $this->getExampleOperations();

        foreach ($operations as $operationData) {
            $operation = new Operation();

            // Set bureau
            $operation->setBureau($bureau);
            $operation->setMonthlyDeclaration($monthlyDeclaration);

            // Header information
            $header = $operationData['header'];
            $operation->setHeaderRecordType($header['record_type']);
            $operation->setHeaderOfficeId($header['office_id']);
            $operation->setHeaderDeclarationPeriod($header['declaration_period']);
            $operation->setHeaderCounterValueDinars($header['counter_value_dinars']);
            $operation->setHeaderNumberOfEntries((int) $header['number_of_entries']);

            // Detail information
            $detail = $operationData['detail'];
            $operation->setDetailRecordType($detail['record_type']);
            $operation->setCashierId($detail['cashier_id']);

            // Parse operation date
            $operationDate = \DateTimeImmutable::createFromFormat('d/m/Y H:i:s', $detail['operation_date']);
            $operation->setOperationDate($operationDate);

            $operation->setCurrencyAmount((float) $detail['currency_amount']);
            $operation->setCurrencyCode($detail['currency_code']);
            $operation->setCurrencyDenominations($detail['currency_denominations'] ?? null);
            $operation->setOperationType($detail['operation_type']);

            // Conditional fields based on operation type
            if (isset($detail['exchange_rate']) && $detail['exchange_rate'] !== null) {
                $operation->setExchangeRate((float) $detail['exchange_rate']);
            } else {
                // For operations without exchange rate, set a default value or skip
                if (in_array($detail['operation_type'], ['A0', 'V0', 'V2'])) {
                    // These operations typically require exchange rate, set a default
                    $operation->setExchangeRate(3.0);
                }
            }
            if (isset($detail['dinar_counter_value']) && $detail['dinar_counter_value'] !== null) {
                $operation->setDinarCounterValue((float) $detail['dinar_counter_value']);
            } else {
                // Calculate dinar counter value if not provided
                if ($operation->getExchangeRate()) {
                    $dinarValue = (float) $detail['currency_amount'] * (float) $operation->getExchangeRate();
                    $operation->setDinarCounterValue($dinarValue);
                }
            }
            if (isset($detail['operation_nature_code_av'])) {
                $operation->setOperationNatureCodeAv($detail['operation_nature_code_av']);
            }
            if (isset($detail['operation_nature_code_bp'])) {
                $operation->setOperationNatureCodeBp($detail['operation_nature_code_bp']);
            }

            // Client information (only for A0 and V0)
            if (in_array($detail['operation_type'], ['A0', 'V0'])) {
                if (isset($detail['client_identifier_type'])) {
                    $operation->setClientIdentifierType($detail['client_identifier_type']);
                }
                if (isset($detail['client_identifier_code'])) {
                    $operation->setClientIdentifierCode($detail['client_identifier_code']);
                }
                if (isset($detail['client_last_name'])) {
                    $operation->setClientLastName($detail['client_last_name']);
                }
                if (isset($detail['client_first_name'])) {
                    $operation->setClientFirstName($detail['client_first_name']);
                }
                if (isset($detail['client_nationality'])) {
                    $operation->setClientNationality($detail['client_nationality']);
                }
                if (isset($detail['country_of_origin_code'])) {
                    $operation->setCountryOfOriginCode($detail['country_of_origin_code']);
                }
            }

            // Voucher and reference fields
            if (isset($detail['purchase_voucher_number'])) {
                $operation->setPurchaseVoucherNumber($detail['purchase_voucher_number']);
            }
            if (isset($detail['authorized_intermediary_for_domiciliation'])) {
                $operation->setAuthorizedIntermediaryForDomiciliation($detail['authorized_intermediary_for_domiciliation']);
            }
            if (isset($detail['account_withdrawal_voucher'])) {
                $operation->setAccountWithdrawalVoucher($detail['account_withdrawal_voucher']);
            }
            if (isset($detail['sale_voucher_ia'])) {
                $operation->setSaleVoucherIa($detail['sale_voucher_ia']);
            }
            if (isset($detail['initial_purchase_voucher_nr'])) {
                $operation->setInitialPurchaseVoucherNr($detail['initial_purchase_voucher_nr']);
            }
            if (isset($detail['initial_purchase_intermediary_nr'])) {
                $operation->setInitialPurchaseIntermediaryNr($detail['initial_purchase_intermediary_nr']);
            }
            if (isset($detail['account_deposit_voucher'])) {
                $operation->setAccountDepositVoucher($detail['account_deposit_voucher']);
            }
            if (isset($detail['authorized_intermediary_for_sale'])) {
                $operation->setAuthorizedIntermediaryForSale($detail['authorized_intermediary_for_sale']);
            }
            if (isset($detail['emission_voucher_number'])) {
                $operation->setEmissionVoucherNumber($detail['emission_voucher_number']);
            }
            if (isset($detail['transaction_reference'])) {
                $operation->setTransactionReference($detail['transaction_reference']);
            }

            $monthlyDeclaration->addOperation($operation);
            $manager->persist($operation);
        }

        // Calculate totals
        $monthlyDeclaration->calculateTotals();
        $manager->persist($monthlyDeclaration);

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['bct'];
    }



    private function getExampleOperations(): array
    {
        return [
            [
                "header" => [
                    "record_type" => "E",
                    "office_id" => "1234",
                    "declaration_period" => "07/2024",
                    "counter_value_dinars" => "47856.34",
                    "number_of_entries" => "7"
                ],
                "detail" => [
                    "record_type" => "D",
                    "bureau_identifier" => "1234",
                    "cashier_id" => "CAISSIER01",
                    "operation_date" => "15/07/2024 14:30:52",
                    "currency_amount" => "1000.00",
                    "currency_code" => "840",
                    "currency_denominations" => "100*5+50*2+20*1",
                    "exchange_rate" => "3.150",
                    "dinar_counter_value" => "3150.00",
                    "operation_type" => "A0",
                    "operation_nature_code_av" => "1",
                    "operation_nature_code_bp" => "0520",
                    "client_identifier_type" => "E",
                    "client_identifier_code" => "AB1234567",
                    "client_last_name" => "Martin",
                    "client_first_name" => "Jean",
                    "client_nationality" => "Française",
                    "country_of_origin_code" => "250",
                    "purchase_voucher_number" => "BCH240715001"
                ]
            ],
            [
                "header" => [
                    "record_type" => "E",
                    "office_id" => "1234",
                    "declaration_period" => "07/2024",
                    "counter_value_dinars" => "47856.34",
                    "number_of_entries" => "7"
                ],
                "detail" => [
                    "record_type" => "D",
                    "bureau_identifier" => "1234",
                    "cashier_id" => "CAISSIER01",
                    "operation_date" => "16/07/2024 10:15:00",
                    "currency_amount" => "300.00",
                    "currency_code" => "840",
                    "currency_denominations" => "100*3",
                    "operation_type" => "A1",
                    "authorized_intermediary_for_domiciliation" => "IA12",
                    "account_withdrawal_voucher" => "BCR240716001"
                ]
            ],
            [
                "header" => [
                    "record_type" => "E",
                    "office_id" => "1234",
                    "declaration_period" => "07/2024",
                    "counter_value_dinars" => "47856.34",
                    "number_of_entries" => "7"
                ],
                "detail" => [
                    "record_type" => "D",
                    "bureau_identifier" => "1234",
                    "cashier_id" => "CAISSIER01",
                    "operation_date" => "17/07/2024 09:45:00",
                    "currency_amount" => "800.00",
                    "currency_code" => "978",
                    "currency_denominations" => "100*8",
                    "operation_type" => "A2",
                    "operation_nature_code_bp" => "0520"
                ]
            ],
            [
                "header" => [
                    "record_type" => "E",
                    "office_id" => "1234",
                    "declaration_period" => "07/2024",
                    "counter_value_dinars" => "47856.34",
                    "number_of_entries" => "7"
                ],
                "detail" => [
                    "record_type" => "D",
                    "bureau_identifier" => "1234",
                    "cashier_id" => "CAISSIER01",
                    "operation_date" => "17/07/2024 16:15:30",
                    "currency_amount" => "500.00",
                    "currency_code" => "978",
                    "currency_denominations" => "100*3+50*4",
                    "exchange_rate" => "3.450",
                    "dinar_counter_value" => "1725.00",
                    "operation_type" => "V0",
                    "operation_nature_code_av" => "8",
                    "operation_nature_code_bp" => "0520",
                    "client_identifier_type" => "C",
                    "client_identifier_code" => "12345678",
                    "client_last_name" => "Ben Ahmed",
                    "client_first_name" => "Mohamed",
                    "client_nationality" => "Tunisienne",
                    "country_of_origin_code" => "788",
                    "sale_voucher_ia" => "BVT240717001",
                    "initial_purchase_voucher_nr" => "BCH240715001",
                    "initial_purchase_intermediary_nr" => "B1234"
                ]
            ],
            [
                "header" => [
                    "record_type" => "E",
                    "office_id" => "1234",
                    "declaration_period" => "07/2024",
                    "counter_value_dinars" => "47856.34",
                    "number_of_entries" => "7"
                ],
                "detail" => [
                    "record_type" => "D",
                    "bureau_identifier" => "1234",
                    "cashier_id" => "CAISSIER01",
                    "operation_date" => "18/07/2024 11:00:00",
                    "currency_amount" => "500.00",
                    "currency_code" => "840",
                    "currency_denominations" => "100*5",
                    "operation_type" => "V1",
                    "authorized_intermediary_for_domiciliation" => "IA12",
                    "account_deposit_voucher" => "BVR240718001"
                ]
            ],
            [
                "header" => [
                    "record_type" => "E",
                    "office_id" => "1234",
                    "declaration_period" => "07/2024",
                    "counter_value_dinars" => "47856.34",
                    "number_of_entries" => "7"
                ],
                "detail" => [
                    "record_type" => "D",
                    "bureau_identifier" => "1234",
                    "cashier_id" => "CAISSIER01",
                    "operation_date" => "19/07/2024 15:30:00",
                    "currency_amount" => "400.00",
                    "currency_code" => "978",
                    "currency_denominations" => "100*4",
                    "exchange_rate" => "3.400",
                    "dinar_counter_value" => "1360.00",
                    "operation_type" => "V2",
                    "authorized_intermediary_for_sale" => "I123",
                    "sale_voucher_ia" => "BVI240719001"
                ]
            ],
            [
                "header" => [
                    "record_type" => "E",
                    "office_id" => "1234",
                    "declaration_period" => "07/2024",
                    "counter_value_dinars" => "47856.34",
                    "number_of_entries" => "7"
                ],
                "detail" => [
                    "record_type" => "D",
                    "bureau_identifier" => "1234",
                    "cashier_id" => "CAISSIER01",
                    "operation_date" => "20/07/2024 16:00:00",
                    "currency_amount" => "200.00",
                    "currency_code" => "978",
                    "currency_denominations" => "100*2",
                    "operation_type" => "V3",
                    "emission_voucher_number" => "BEM240720001",
                    "transaction_reference" => "TXN240720001"
                ]
            ]
        ];
    }
}
