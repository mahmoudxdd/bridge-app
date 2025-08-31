<?php

namespace App\Command;

use App\Entity\Bureau;
use App\Entity\MonthlyDeclaration;
use App\Entity\Operation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-sample-data',
    description: 'Create sample data for monthly declarations and operations',
)]
class CreateSampleDataCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            // Create sample bureau if it doesn't exist
            $bureau = $this->createSampleBureau();

            // Create sample user if it doesn't exist
            $user = $this->createSampleUser($bureau);

            // Create sample monthly declarations
            $this->createSampleMonthlyDeclarations($bureau);

            // Only flush if there are changes to persist
            if ($this->entityManager->getUnitOfWork()->size() > 0) {
                $this->entityManager->flush();
            }

            $io->success('Sample data created successfully!');
            $io->note('Bureau ID: ' . $bureau->getId());
            $io->note('User: ' . $user->getUsername() . ' / password: password123');
            $io->note('BCT-compliant declaration added for next month testing');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Error creating sample data: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function createSampleBureau(): Bureau
    {
        $bureauRepo = $this->entityManager->getRepository(Bureau::class);
        $bureau = $bureauRepo->findOneBy(['code' => 'BC001']);

        if (!$bureau) {
            $bureau = new Bureau();
            $bureau->setCode('BC001');
            $bureau->setName('Bureau Central Test');
            $bureau->setLicenseNumber('LIC-001-2024');
            $bureau->setAddress('123 Avenue Habib Bourguiba');
            $bureau->setCity('Tunis');
            $bureau->setPhone('+216 71 123 456');
            $bureau->setEmail('bureau.central@test.tn');
            $bureau->setIsActive(true);
            $bureau->setCreatedAt(new \DateTimeImmutable());

            $this->entityManager->persist($bureau);
        }

        return $bureau;
    }

    private function createSampleUser(Bureau $bureau): User
    {
        $userRepo = $this->entityManager->getRepository(User::class);
        $user = $userRepo->findOneBy(['username' => 'bureau_user']);

        if (!$user) {
            $user = new User();
            $user->setUsername('bureau_user');
            $user->setEmail('bureau.user@test.tn');
            $user->setFirstName('Test');
            $user->setLastName('User');
            $user->setRoles(['ROLE_BUREAU_USER']);
            $user->setBureau($bureau);
            $user->setIsActive(true);
            $user->setCreatedAt(new \DateTimeImmutable());

            $hashedPassword = $this->passwordHasher->hashPassword($user, 'password123');
            $user->setPassword($hashedPassword);

            $this->entityManager->persist($user);
        }

        return $user;
    }

    private function createSampleMonthlyDeclarations(Bureau $bureau): void
    {
        // Create declarations for the last 3 months
        $currentDate = new \DateTimeImmutable();

        for ($i = 0; $i < 3; $i++) {
            $date = $currentDate->modify("-{$i} months");
            $month = (int) $date->format('n');
            $year = (int) $date->format('Y');

            // Check if declaration already exists
            $declarationRepo = $this->entityManager->getRepository(MonthlyDeclaration::class);
            $existingDeclaration = $declarationRepo->findOneBy([
                'bureau' => $bureau,
                'month' => $month,
                'year' => $year
            ]);

            if (!$existingDeclaration) {
                $this->createMonthlyDeclaration($bureau, $month, $year);
            }
        }

        // Create an additional declaration with BCT-compliant operations for testing validation success
        $this->createBctCompliantDeclaration($bureau);
    }

    private function createMonthlyDeclaration(Bureau $bureau, int $month, int $year): void
    {
        $declaration = new MonthlyDeclaration();
        $declaration->setDeclarationPeriod(sprintf('%02d/%04d', $month, $year));
        $declaration->setBureauCode($bureau->getCode());
        $declaration->setBureau($bureau);
        $declaration->setMonth($month);
        $declaration->setYear($year);
        $declaration->setStatus('VALIDEE');
        $declaration->setDateCreation(new \DateTimeImmutable());
        $declaration->setCreatedAt(new \DateTimeImmutable());

        // Create sample operations for this declaration
        $operations = $this->createSampleOperations($bureau, $declaration, $month, $year);

        foreach ($operations as $operation) {
            $declaration->addOperation($operation);
            $this->entityManager->persist($operation);
        }

        // Calculate totals
        $declaration->calculateTotals();
        $this->entityManager->persist($declaration);
    }

    private function createSampleOperations(Bureau $bureau, MonthlyDeclaration $declaration, int $month, int $year): array
    {
        $operations = [];
        $operationTypes = ['A0', 'A1', 'V0', 'V1', 'V2'];
        $currencies = [
            ['code' => '978', 'name' => 'EUR'],
            ['code' => '840', 'name' => 'USD'],
            ['code' => '826', 'name' => 'GBP']
        ];

        // Create 3-5 operations per declaration
        $numOperations = rand(3, 5);

        for ($i = 0; $i < $numOperations; $i++) {
            $operation = new Operation();
            $operation->setBureau($bureau);
            $operation->setMonthlyDeclaration($declaration);

            // Header information
            $operation->setHeaderRecordType('E');
            $operation->setHeaderOfficeId($bureau->getCode());
            $operation->setHeaderDeclarationPeriod(sprintf('%02d/%04d', $month, $year));
            $operation->setHeaderCounterValueDinars((string) rand(1000, 50000));
            $operation->setHeaderNumberOfEntries($numOperations);

            // Detail information
            $operation->setDetailRecordType('D');
            $operation->setCashierId('CAISSIER0' . rand(1, 3));

            // Random operation date within the month
            $day = rand(1, 28);
            $operationDate = new \DateTimeImmutable(sprintf('%04d-%02d-%02d %02d:%02d:%02d',
                $year, $month, $day, rand(8, 18), rand(0, 59), rand(0, 59)));
            $operation->setOperationDate($operationDate);

            // Random operation type and currency
            $operationType = $operationTypes[array_rand($operationTypes)];
            $currency = $currencies[array_rand($currencies)];

            $operation->setOperationType($operationType);
            $operation->setCurrencyCode($currency['code']);

            // Random amounts
            $currencyAmount = rand(100, 5000);
            $exchangeRate = rand(280, 350) / 100; // TND exchange rate
            $dinarCounterValue = $currencyAmount * $exchangeRate;

            $operation->setCurrencyAmount((string) $currencyAmount);
            $operation->setExchangeRate((string) $exchangeRate);
            $operation->setDinarCounterValue((string) round($dinarCounterValue, 3));

            // Currency denominations
            $operation->setCurrencyDenominations($this->generateRandomDenominations($currencyAmount));

            // Client information (for operations that require it)
            if (in_array($operationType, ['A0', 'V0', 'V1'])) {
                $operation->setClientIdentifierType('1'); // CIN
                $operation->setClientIdentifierCode(sprintf('%08d', rand(10000000, 99999999)));
                $operation->setClientLastName('Client' . rand(1, 100));
                $operation->setClientFirstName('Prenom' . rand(1, 100));
                $operation->setClientNationality('TN');
                $operation->setCountryOfOriginCode('TN');
            }

            // Operation nature codes
            $operation->setOperationNatureCodeAv('AV' . rand(100, 999));
            if (str_starts_with($operationType, 'A')) {
                $operation->setPurchaseVoucherNumber('BA' . date('ymd') . sprintf('%03d', $i + 1));
            } else {
                $operation->setSaleVoucherIa('BV' . date('ymd') . sprintf('%03d', $i + 1));
            }

            $operation->setCreatedAt(new \DateTimeImmutable());

            $operations[] = $operation;
        }

        return $operations;
    }

    private function generateRandomDenominations(int $amount): string
    {
        $denominations = [500, 200, 100, 50, 20, 10, 5];
        $result = [];
        $remaining = $amount;

        foreach ($denominations as $denom) {
            if ($remaining >= $denom) {
                $count = rand(0, min(3, intval($remaining / $denom)));
                if ($count > 0) {
                    $result[] = $denom . '*' . $count;
                    $remaining -= $denom * $count;
                }
            }
        }

        return implode('+', $result) ?: $amount . '*1';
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
            return; // Already exists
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
