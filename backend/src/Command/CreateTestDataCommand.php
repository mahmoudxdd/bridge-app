<?php

namespace App\Command;

use App\Entity\Bureau;
use App\Entity\User;
use App\Entity\MonthlyDeclaration;
use App\Entity\Operation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-test-data',
    description: 'Crée des données de test pour l\'application',
)]
class CreateTestDataCommand extends Command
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
            // Créer un bureau de test
            $bureau = $this->createTestBureau();
            
            // Créer un utilisateur de test
            $user = $this->createTestUser($bureau);
            
            // Créer des déclarations mensuelles de test
            $this->createTestMonthlyDeclarations($bureau);

            $this->entityManager->flush();

            $io->success('Données de test créées avec succès !');
            $io->table(['Type', 'Détails'], [
                ['Bureau', sprintf('Code: %s, Nom: %s', $bureau->getCode(), $bureau->getName())],
                ['Utilisateur', sprintf('Username: %s, Email: %s', $user->getUsername(), $user->getEmail())],
                ['Déclarations', '3 déclarations mensuelles créées']
            ]);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Erreur lors de la création des données de test: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function createTestBureau(): Bureau
    {
        // Vérifier si le bureau existe déjà
        $existingBureau = $this->entityManager->getRepository(Bureau::class)->findOneBy(['code' => 'TEST001']);
        if ($existingBureau) {
            return $existingBureau;
        }

        $bureau = new Bureau();
        $bureau->setCode('TEST001')
               ->setName('Bureau de Change Test')
               ->setLicenseNumber('LIC-TEST-001')
               ->setAddress('123 Rue de Test, Tunis')
               ->setCity('Tunis')
               ->setPhone('+216 71 123 456')
               ->setEmail('test@bureau.tn')
               ->setManagerName('Manager Test')
               ->setIsActive(true);

        $this->entityManager->persist($bureau);
        return $bureau;
    }

    private function createTestUser(Bureau $bureau): User
    {
        // Vérifier si l'utilisateur existe déjà
        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['username' => 'testuser']);
        if ($existingUser) {
            return $existingUser;
        }

        $user = new User();
        $user->setUsername('testuser')
             ->setEmail('test@example.com')
             ->setFirstName('Test')
             ->setLastName('User')
             ->setRoles(['ROLE_USER'])
             ->setBureau($bureau);

        // Hasher le mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, 'password123');
        $user->setPassword($hashedPassword);

        $this->entityManager->persist($user);
        return $user;
    }

    private function createTestMonthlyDeclarations(Bureau $bureau): void
    {
        $currentYear = (int)date('Y');
        $currentMonth = (int)date('m');

        // Créer 3 déclarations pour les 3 derniers mois
        for ($i = 0; $i < 3; $i++) {
            $month = $currentMonth - $i;
            $year = $currentYear;

            if ($month <= 0) {
                $month += 12;
                $year--;
            }

            // Vérifier si la déclaration existe déjà
            $existingDeclaration = $this->entityManager->getRepository(MonthlyDeclaration::class)
                ->findOneBy(['bureau' => $bureau, 'month' => $month, 'year' => $year]);

            if ($existingDeclaration) {
                continue;
            }

            $declaration = new MonthlyDeclaration();
            $declaration->setBureau($bureau)
                       ->setMonth($month)
                       ->setYear($year)
                       ->setDeclarationPeriod(sprintf('%02d/%04d', $month, $year))
                       ->setStatus($i === 0 ? 'BROUILLON' : ($i === 1 ? 'SOUMISE' : 'ACCEPTEE'))
                       ->setTotalOperations(rand(5, 20))
                       ->setTotalAchats(rand(2, 10))
                       ->setTotalVentes(rand(2, 10))
                       ->setTotalAmountAchats(rand(10000, 50000))
                       ->setTotalAmountVentes(rand(10000, 50000))
                       ->setDateCreation(new \DateTime());

            if ($i > 0) {
                $declaration->setDateSubmission(new \DateTime('-' . ($i * 10) . ' days'));
            }

            if ($i === 2) {
                $declaration->setDateValidation(new \DateTime('-' . ($i * 5) . ' days'));
            }

            $this->entityManager->persist($declaration);

            // Créer quelques opérations pour cette déclaration
            $this->createTestOperations($bureau, $declaration, $month, $year);
        }
    }

    private function createTestOperations(Bureau $bureau, MonthlyDeclaration $declaration, int $month, int $year): void
    {
        $operationTypes = ['ACHAT', 'VENTE'];
        $currencies = ['EUR', 'USD', 'GBP'];
        $numOperations = rand(3, 8);

        for ($i = 0; $i < $numOperations; $i++) {
            $operation = new Operation();
            $operationType = $operationTypes[array_rand($operationTypes)];
            $currency = $currencies[array_rand($currencies)];
            $amount = rand(100, 5000);
            $rate = $currency === 'EUR' ? 3.25 : ($currency === 'USD' ? 3.10 : 4.20);

            $operation->setBureau($bureau)
                     ->setOperationType($operationType)
                     ->setCurrencyCode($currency)
                     ->setCurrencyAmount($amount)
                     ->setExchangeRate($rate)
                     ->setDinarCounterValue($amount * $rate)
                     ->setOperationDate(new \DateTime(sprintf('%04d-%02d-%02d', $year, $month, rand(1, 28))))
                     ->setCashierId('CASH001')
                     ->setClientIdentifierType('CIN')
                     ->setClientIdentifierCode(sprintf('%08d', rand(10000000, 99999999)))
                     ->setClientLastName('Client' . $i)
                     ->setClientFirstName('Test')
                     ->setClientNationality('TN')
                     ->setCountryOfOriginCode('788')
                     ->setOperationNatureCodeAv('1')
                     ->setOperationNatureCodeBp('0510')
                     ->setCurrencyDenominations(json_encode(['bills_100' => intval($amount / 100)]));

            // Associer l'opération à la déclaration
            $declaration->addOperation($operation);

            $this->entityManager->persist($operation);
        }
    }
}
