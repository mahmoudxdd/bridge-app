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
    name: 'app:create-normal-user',
    description: 'Créer un utilisateur normal de bureau de change',
)]
class CreateNormalUserCommand extends Command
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
            // Récupérer le bureau BDC001
            $bureau = $this->entityManager->getRepository(Bureau::class)
                ->findOneBy(['code' => 'BDC001']);

            if (!$bureau) {
                $io->error('Bureau BDC001 non trouvé.');
                return Command::FAILURE;
            }

            // Vérifier si l'utilisateur existe déjà
            $existingUser = $this->entityManager->getRepository(User::class)
                ->findOneBy(['username' => 'user']);

            if ($existingUser) {
                $io->warning('Un utilisateur avec le nom d\'utilisateur "user" existe déjà.');
                return Command::SUCCESS;
            }

            // Créer l'utilisateur normal
            $user = new User();
            $user->setUsername('user');
            $user->setEmail('user@bdctunis.tn');
            $user->setFirstName('Ahmed');
            $user->setLastName('Trabelsi');
            $user->setPhone('+216 98 123 456');
            $user->setBureau($bureau);
            $user->setRoles(['ROLE_USER', 'ROLE_BUREAU_USER']);

            // Mot de passe simple pour test
            $defaultPassword = 'User123!';
            $hashedPassword = $this->passwordHasher->hashPassword($user, $defaultPassword);
            $user->setPassword($hashedPassword);

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $io->success('Utilisateur normal créé avec succès !');
            $io->table(
                ['Champ', 'Valeur'],
                [
                    ['Nom d\'utilisateur', 'user'],
                    ['Email', 'user@bdctunis.tn'],
                    ['Mot de passe', $defaultPassword],
                    ['Prénom', 'Ahmed'],
                    ['Nom', 'Trabelsi'],
                    ['Téléphone', '+216 98 123 456'],
                    ['Rôles', 'ROLE_USER, ROLE_BUREAU_USER'],
                    ['Bureau', $bureau->getName() . ' (' . $bureau->getCode() . ')'],
                ]
            );

            $io->note('Cet utilisateur peut se connecter mais n\'a pas les droits d\'administrateur.');

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Erreur lors de la création de l\'utilisateur: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
