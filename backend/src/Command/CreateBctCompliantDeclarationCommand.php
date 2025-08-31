<?php

namespace App\Command;

use App\Entity\Bureau;
use App\Entity\MonthlyDeclaration;
use App\Entity\Operation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:create-bct-compliant-declaration',
    description: 'Create a BCT-compliant declaration for testing successful validation',
)]
class CreateBctCompliantDeclarationCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            // Find existing bureau
            $bureauRepo = $this->entityManager->getRepository(Bureau::class);
            $bureau = $bureauRepo->findOneBy(['code' => 'BC001']);

            if (!$bureau) {
                $io->error('Bureau BC001 not found. Please run app:create-sample-data first.');
                return Command::FAILURE;
            }

            // Create BCT-compliant declaration
            $this->createBctCompliantDeclaration($bureau);
            $this->entityManager->flush();

            $io->success('BCT-compliant declaration created successfully!');
            $io->note('Bureau: ' . $bureau->getName());
            $io->note('Declaration period: Next month');
            $io->note('Status: BROUILLON (ready for BCT validation testing)');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Error creating BCT-compliant declaration: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Create a BCT-compliant declaration for testing successful validation
     */
    private function createBctCompliantDeclaration(Bureau $bureau): void
    {
        // Create declaration for next month to ensure it's easily identifiable
        $nextMonth = new \DateTimeImmutable('+1 month');
        $month = (int) $nextMonth->format('n');
        $year = (int) $nextMonth->format('Y');

        // Check if declaration already exists
        $declarationRepo = $this->entityManager->getRepository(MonthlyDeclaration::class);
        $existingDeclaration = $declarationRepo->findOneBy([
            'bureau' => $bureau,
            'month' => $month,
            'year' => $year
        ]);

        if ($existingDeclaration) {
            // Delete existing declaration to recreate it
            $this->entityManager->remove($existingDeclaration);
            $this->entityManager->flush();
        }

        $declaration = new MonthlyDeclaration();
        $declaration->setDeclarationPeriod(sprintf('%02d/%04d', $month, $year));
        $declaration->setBureauCode($bureau->getCode());
        $declaration->setBureau($bureau);
        $declaration->setMonth($month);
        $declaration->setYear($year);
        $declaration->setStatus('BROUILLON'); // Start as draft for testing
        $declaration->setDateCreation(new \DateTimeImmutable());
        $declaration->setCreatedAt(new \DateTimeImmutable());

        // Create BCT-compliant operations
        $operations = $this->createBctCompliantOperations($bureau, $declaration, $month, $year);

        foreach ($operations as $operation) {
            $declaration->addOperation($operation);
            $this->entityManager->persist($operation);
        }

        // Calculate totals
        $declaration->calculateTotals();
        $this->entityManager->persist($declaration);
    }

    /**
     * Create operations that perfectly comply with BCT validation rules
     */
    private function createBctCompliantOperations(Bureau $bureau, MonthlyDeclaration $declaration, int $month, int $year): array
    {
        $operations = [];
        
        // Create exactly 3 operations with different types for comprehensive testing
        $operationConfigs = [
            [
                'type' => 'A0', // Direct purchase - requires client info
                'currency' => ['code' => '978', 'name' => 'EUR'],
                'amount' => 1500.000,
                'rate' => 3.45678900,
                'client_required' => true
            ],
            [
                'type' => 'V0', // Direct sale - requires client info
                'currency' => ['code' => '840', 'name' => 'USD'],
                'amount' => 2000.000,
                'rate' => 3.12345600,
                'client_required' => true
            ],
            [
                'type' => 'A1', // Bank purchase - no client info required
                'currency' => ['code' => '826', 'name' => 'GBP'],
                'amount' => 800.500,
                'rate' => 3.89012300,
                'client_required' => false
            ]
        ];

        foreach ($operationConfigs as $i => $config) {
            $operation = new Operation();
            $operation->setBureau($bureau);
            $operation->setMonthlyDeclaration($declaration);

            // Header information - BCT compliant
            $operation->setHeaderRecordType('E');
            $operation->setHeaderOfficeId($bureau->getCode());
            $operation->setHeaderDeclarationPeriod(sprintf('%02d%04d', $month, $year));
            $operation->setHeaderCounterValueDinars(number_format($config['amount'] * $config['rate'], 3, '.', ''));
            $operation->setHeaderNumberOfEntries(count($operationConfigs));

            // Detail information - BCT compliant
            $operation->setDetailRecordType('D');
            $operation->setCashierId('CAISSIER01');

            // Operation date within the month
            $day = 15; // Mid-month for consistency
            $operationDate = new \DateTimeImmutable(sprintf('%04d-%02d-%02d %02d:%02d:%02d',
                $year, $month, $day, 10 + $i, 30, 0));
            $operation->setOperationDate($operationDate);

            // Operation type and currency - BCT compliant
            $operation->setOperationType($config['type']);
            $operation->setCurrencyCode($config['currency']['code']);

            // Amounts with proper BCT formatting (3 decimals for amounts, 8 for rates)
            $dinarCounterValue = $config['amount'] * $config['rate'];
            $operation->setCurrencyAmount(number_format($config['amount'], 3, '.', ''));
            $operation->setExchangeRate(number_format($config['rate'], 8, '.', ''));
            $operation->setDinarCounterValue(number_format($dinarCounterValue, 3, '.', ''));

            // Currency denominations
            $operation->setCurrencyDenominations($this->generateRealisticDenominations($config['amount']));

            // Client information - BCT compliant for A0/V0 operations
            if ($config['client_required']) {
                $operation->setClientIdentifierType('1'); // CIN
                $operation->setClientIdentifierCode(sprintf('%08d', 12345670 + $i));
                
                // Realistic Tunisian names
                $clients = [
                    ['last' => 'Ben Salah', 'first' => 'Mohamed'],
                    ['last' => 'Trabelsi', 'first' => 'Fatma'],
                    ['last' => 'Khelifi', 'first' => 'Ahmed']
                ];
                
                $client = $clients[$i % count($clients)];
                $operation->setClientLastName($client['last']);
                $operation->setClientFirstName($client['first']);
                $operation->setClientNationality('TN');
                $operation->setCountryOfOriginCode('TN');
            }

            // Operation nature codes
            $operation->setOperationNatureCodeAv('AV' . (100 + $i));
            if (str_starts_with($config['type'], 'A')) {
                $operation->setPurchaseVoucherNumber('BA' . date('ymd') . sprintf('%03d', $i + 1));
            } else {
                $operation->setSaleVoucherIa('BV' . date('ymd') . sprintf('%03d', $i + 1));
            }

            $operation->setCreatedAt(new \DateTimeImmutable());
            $operations[] = $operation;
        }

        return $operations;
    }

    /**
     * Generate realistic currency denominations
     */
    private function generateRealisticDenominations(float $amount): string
    {
        $denominations = [500, 200, 100, 50, 20, 10, 5];
        $result = [];
        $remaining = (int) $amount;

        foreach ($denominations as $denom) {
            if ($remaining >= $denom) {
                $count = min(2, intval($remaining / $denom));
                if ($count > 0) {
                    $result[] = $denom . '*' . $count;
                    $remaining -= $denom * $count;
                }
            }
        }

        // Add remaining as small denominations
        if ($remaining > 0) {
            $result[] = $remaining . '*1';
        }

        return implode('+', $result) ?: ((int)$amount) . '*1';
    }
}
