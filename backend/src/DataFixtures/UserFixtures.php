<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Bureau;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture implements DependentFixtureInterface
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        /** @var Bureau $bureau */
        $bureau = $this->getReference('bureau-0001', Bureau::class);

        // Utilisateur Admin Central
        $adminUser = new User();
        $adminUser->setEmail('admin@bureauchange.tn')
                  ->setFirstName('Admin')
                  ->setLastName('Central')
                  ->setRoles(['ROLE_CENTRAL_BANK_ADMIN'])
                  ->setBureau($bureau)
                  ->setIsActive(true)
                  ->setEmailVerified(true)
                  ->setCreatedAt(new \DateTimeImmutable());

        $hashedPassword = $this->passwordHasher->hashPassword($adminUser, 'admin123');
        $adminUser->setPassword($hashedPassword);

        $manager->persist($adminUser);

        // Utilisateur Bureau 0001
        $bureauUser = new User();
        $bureauUser->setEmail('user@bureauchange.tn')
                   ->setFirstName('Utilisateur')
                   ->setLastName('Bureau')
                   ->setRoles(['ROLE_BUREAU_ADMIN'])
                   ->setBureau($bureau)
                   ->setIsActive(true)
                   ->setEmailVerified(true)
                   ->setCreatedAt(new \DateTimeImmutable());

        $hashedPassword = $this->passwordHasher->hashPassword($bureauUser, 'user123');
        $bureauUser->setPassword($hashedPassword);

        $manager->persist($bureauUser);

        // Utilisateur simple pour le bureau 0001
        $simpleUser = new User();
        $simpleUser->setEmail('employe@bureauchange.tn')
                   ->setFirstName('Employé')
                   ->setLastName('Bureau')
                   ->setRoles(['ROLE_USER'])
                   ->setBureau($bureau)
                   ->setIsActive(true)
                   ->setEmailVerified(true)
                   ->setCreatedAt(new \DateTimeImmutable());

        $hashedPassword = $this->passwordHasher->hashPassword($simpleUser, 'employe123');
        $simpleUser->setPassword($hashedPassword);

        $manager->persist($simpleUser);

        // Utilisateur pour le bureau 1234
        /** @var Bureau $bureau1234 */
        $bureau1234 = $this->getReference('bureau-1234', Bureau::class);
        
        $user1234 = new User();
        $user1234->setEmail('aeroport@bureauchange.tn')
                 ->setFirstName('Gestionnaire')
                 ->setLastName('Aéroport')
                 ->setRoles(['ROLE_BUREAU_ADMIN'])
                 ->setBureau($bureau1234)
                 ->setIsActive(true)
                 ->setEmailVerified(true)
                 ->setCreatedAt(new \DateTimeImmutable());

        $hashedPassword = $this->passwordHasher->hashPassword($user1234, 'aeroport123');
        $user1234->setPassword($hashedPassword);

        $manager->persist($user1234);

        $manager->flush();

        // Références pour d'autres fixtures
        $this->addReference('user-admin', $adminUser);
        $this->addReference('user-bureau', $bureauUser);
        $this->addReference('user-simple', $simpleUser);
        $this->addReference('user-1234', $user1234);
    }

    public function getDependencies(): array
    {
        return [
            BureauFixtures::class,
        ];
    }
}
