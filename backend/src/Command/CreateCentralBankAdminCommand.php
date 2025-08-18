<?php

namespace App\Command;

use App\Entity\User;
use App\Entity\Bureau;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-central-bank-admin',
    description: 'Créer un administrateur de la banque centrale',
)]
class CreateCentralBankAdminCommand extends Command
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
            // Créer le bureau de la banque centrale s'il n'existe pas
            $centralBankBureau = $this->entityManager->getRepository(Bureau::class)
                ->findOneBy(['code' => 'BCT']);

            if (!$centralBankBureau) {
                $centralBankBureau = new Bureau();
                $centralBankBureau->setCode('BCT');
                $centralBankBureau->setName('Banque Centrale de Tunisie');
                $centralBankBureau->setLicenseNumber('BCT-CENTRAL-001');
                $centralBankBureau->setAddress('25 Rue Hédi Nouira');
                $centralBankBureau->setCity('Tunis');
                $centralBankBureau->setPostalCode('1001');
                $centralBankBureau->setPhone('+216 71 340 666');
                $centralBankBureau->setEmail('contact@bct.gov.tn');
                $centralBankBureau->setManagerName('Gouverneur BCT');

                $this->entityManager->persist($centralBankBureau);
                $io->success('Bureau de la Banque Centrale créé.');
            } else {
                $io->info('Bureau de la Banque Centrale existe déjà.');
            }

            // Vérifier si un admin existe déjà
            $existingAdmin = $this->entityManager->getRepository(User::class)
                ->findOneBy(['username' => 'admin']);

            if ($existingAdmin) {
                $io->warning('Un administrateur avec le nom d\'utilisateur "admin" existe déjà.');
                return Command::SUCCESS;
            }

            // Créer l'utilisateur admin
            $admin = new User();
            $admin->setUsername('admin');
            $admin->setEmail('admin@bct.gov.tn');
            $admin->setFirstName('Administrateur');
            $admin->setLastName('BCT');
            $admin->setBureau($centralBankBureau);
            $admin->setRoles(['ROLE_USER', 'ROLE_CENTRAL_BANK_ADMIN']);

            // Mot de passe par défaut (à changer lors de la première connexion)
            $defaultPassword = 'Admin123!';
            $hashedPassword = $this->passwordHasher->hashPassword($admin, $defaultPassword);
            $admin->setPassword($hashedPassword);

            $this->entityManager->persist($admin);
            $this->entityManager->flush();

            $io->success('Administrateur de la Banque Centrale créé avec succès !');
            $io->table(
                ['Champ', 'Valeur'],
                [
                    ['Nom d\'utilisateur', 'admin'],
                    ['Email', 'admin@bct.gov.tn'],
                    ['Mot de passe', $defaultPassword],
                    ['Rôles', 'ROLE_USER, ROLE_CENTRAL_BANK_ADMIN'],
                    ['Bureau', 'Banque Centrale de Tunisie (BCT)'],
                ]
            );

            $io->warning('IMPORTANT: Changez le mot de passe par défaut lors de la première connexion !');

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Erreur lors de la création de l\'administrateur: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
