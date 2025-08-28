<?php

namespace App\DataFixtures;

use App\Entity\Bureau;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class BureauFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Bureau 1 - correspond au code "0001" dans le fichier JSON
        $bureau1 = new Bureau();
        $bureau1->setCode('0001')
                ->setName('Bureau de Change Central Tunis')
                ->setLicenseNumber('BCT-2024-001')
                ->setAddress('Avenue Habib Bourguiba, Centre Ville')
                ->setCity('Tunis')
                ->setPostalCode('1000')
                ->setPhone('+216 71 123 456')
                ->setEmail('central@bureauchange.tn')
                ->setManagerName('Ahmed Ben Ali')
                ->setManagerPhone('+216 98 123 456')
                ->setIsActive(true)
                ->setLicenseExpiryDate(new \DateTimeImmutable('+2 years'));

        $manager->persist($bureau1);

        // Bureau 2 - pour les tests
        $bureau2 = new Bureau();
        $bureau2->setCode('1234')
                ->setName('Bureau de Change Aéroport Tunis-Carthage')
                ->setLicenseNumber('BCT-2024-002')
                ->setAddress('Aéroport International Tunis-Carthage')
                ->setCity('Tunis')
                ->setPostalCode('1080')
                ->setPhone('+216 71 987 654')
                ->setEmail('aeroport@bureauchange.tn')
                ->setManagerName('Fatma Trabelsi')
                ->setManagerPhone('+216 98 987 654')
                ->setIsActive(true)
                ->setLicenseExpiryDate(new \DateTimeImmutable('+2 years'));

        $manager->persist($bureau2);

        // Bureau 3 - Sfax
        $bureau3 = new Bureau();
        $bureau3->setCode('5678')
                ->setName('Bureau de Change Sfax Centre')
                ->setLicenseNumber('BCT-2024-003')
                ->setAddress('Avenue Hedi Chaker, Centre Ville')
                ->setCity('Sfax')
                ->setPostalCode('3000')
                ->setPhone('+216 74 456 789')
                ->setEmail('sfax@bureauchange.tn')
                ->setManagerName('Mohamed Gharbi')
                ->setManagerPhone('+216 98 456 789')
                ->setIsActive(true)
                ->setLicenseExpiryDate(new \DateTimeImmutable('+2 years'));

        $manager->persist($bureau3);

        // Bureau 4 - Sousse
        $bureau4 = new Bureau();
        $bureau4->setCode('9012')
                ->setName('Bureau de Change Sousse Port')
                ->setLicenseNumber('BCT-2024-004')
                ->setAddress('Port de Sousse, Zone Touristique')
                ->setCity('Sousse')
                ->setPostalCode('4000')
                ->setPhone('+216 73 321 654')
                ->setEmail('sousse@bureauchange.tn')
                ->setManagerName('Leila Mansouri')
                ->setManagerPhone('+216 98 321 654')
                ->setIsActive(true)
                ->setLicenseExpiryDate(new \DateTimeImmutable('+2 years'));

        $manager->persist($bureau4);

        // Bureau 5 - Monastir
        $bureau5 = new Bureau();
        $bureau5->setCode('3456')
                ->setName('Bureau de Change Monastir Marina')
                ->setLicenseNumber('BCT-2024-005')
                ->setAddress('Marina de Monastir')
                ->setCity('Monastir')
                ->setPostalCode('5000')
                ->setPhone('+216 73 654 987')
                ->setEmail('monastir@bureauchange.tn')
                ->setManagerName('Karim Bouazizi')
                ->setManagerPhone('+216 98 654 987')
                ->setIsActive(true)
                ->setLicenseExpiryDate(new \DateTimeImmutable('+2 years'));

        $manager->persist($bureau5);

        $manager->flush();

        // Références pour les autres fixtures
        $this->addReference('bureau-0001', $bureau1);
        $this->addReference('bureau-1234', $bureau2);
        $this->addReference('bureau-5678', $bureau3);
        $this->addReference('bureau-9012', $bureau4);
        $this->addReference('bureau-3456', $bureau5);
    }
}
