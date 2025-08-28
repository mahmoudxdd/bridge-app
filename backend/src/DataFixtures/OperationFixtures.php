<?php

namespace App\DataFixtures;

use App\Entity\Operation;
use App\Entity\Bureau;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;

class OperationFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        /** @var Bureau $bureau */
        $bureau = $this->getReference('bureau-0001', Bureau::class);

        // Opération 1 - Achat EUR
        $operation1 = new Operation();
        $operation1->setBureau($bureau)
                   ->setOperationType('A0')
                   ->setCurrencyCode('978') // EUR
                   ->setCurrencyAmount(1000.00)
                   ->setExchangeRate(3.250)
                   ->setDinarCounterValue(3250.00)
                   ->setOperationDate(new \DateTimeImmutable('2025-01-15 10:00:00'))
                   ->setCashierId('CAISSIER001')
                   ->setClientIdentifierType('1')
                   ->setClientIdentifierCode('12345678')
                   ->setClientLastName('DUPONT')
                   ->setClientFirstName('JEAN')
                   ->setClientNationality('TN')
                   ->setCountryOfOriginCode('250')
                   ->setOperationNatureCodeAv('4110')
                   ->setCurrencyDenominations('50')
                   ->setCreatedAt(new \DateTimeImmutable());

        $manager->persist($operation1);

        // Opération 2 - Vente USD
        $operation2 = new Operation();
        $operation2->setBureau($bureau)
                   ->setOperationType('V0')
                   ->setCurrencyCode('840') // USD
                   ->setCurrencyAmount(500.00)
                   ->setExchangeRate(3.150)
                   ->setDinarCounterValue(1575.00)
                   ->setOperationDate(new \DateTimeImmutable('2025-01-15 11:00:00'))
                   ->setCashierId('CAISSIER001')
                   ->setClientIdentifierType('1')
                   ->setClientIdentifierCode('87654321')
                   ->setClientLastName('MARTIN')
                   ->setClientFirstName('MARIE')
                   ->setClientNationality('TN')
                   ->setCountryOfOriginCode('250')
                   ->setOperationNatureCodeAv('4210')
                   ->setCurrencyDenominations('100')
                   ->setCreatedAt(new \DateTimeImmutable());

        $manager->persist($operation2);

        // Opération 3 - Achat EUR avec intermédiaire
        $operation3 = new Operation();
        $operation3->setBureau($bureau)
                   ->setOperationType('A1')
                   ->setCurrencyCode('978') // EUR
                   ->setCurrencyAmount(2000.00)
                   ->setExchangeRate(3.250)
                   ->setDinarCounterValue(6500.00)
                   ->setOperationDate(new \DateTimeImmutable('2025-01-15 12:00:00'))
                   ->setCashierId('CAISSIER002')
                   ->setClientIdentifierType('2')
                   ->setClientIdentifierCode('1234567890123')
                   ->setClientLastName('SOCIETE EXEMPLE')
                   ->setClientFirstName('')
                   ->setClientNationality('TN')
                   ->setCountryOfOriginCode('250')
                   ->setOperationNatureCodeBp('5110')
                   ->setAuthorizedIntermediaryForDomiciliation('BANQUE001')
                   ->setAccountWithdrawalVoucher('RET123456')
                   ->setCurrencyDenominations('200')
                   ->setCreatedAt(new \DateTimeImmutable());

        $manager->persist($operation3);

        // Opération 4 - Vente GBP
        $operation4 = new Operation();
        $operation4->setBureau($bureau)
                   ->setOperationType('V0')
                   ->setCurrencyCode('826') // GBP
                   ->setCurrencyAmount(1500.00)
                   ->setExchangeRate(4.100)
                   ->setDinarCounterValue(6150.00)
                   ->setOperationDate(new \DateTimeImmutable('2025-01-15 13:00:00'))
                   ->setCashierId('CAISSIER001')
                   ->setClientIdentifierType('1')
                   ->setClientIdentifierCode('11223344')
                   ->setClientLastName('BERNARD')
                   ->setClientFirstName('PAUL')
                   ->setClientNationality('TN')
                   ->setCountryOfOriginCode('250')
                   ->setOperationNatureCodeAv('4210')
                   ->setCurrencyDenominations('75')
                   ->setCreatedAt(new \DateTimeImmutable());

        $manager->persist($operation4);

        // Opération 5 - Vente USD avec intermédiaire
        $operation5 = new Operation();
        $operation5->setBureau($bureau)
                   ->setOperationType('V1')
                   ->setCurrencyCode('840') // USD
                   ->setCurrencyAmount(3000.00)
                   ->setExchangeRate(3.150)
                   ->setDinarCounterValue(9450.00)
                   ->setOperationDate(new \DateTimeImmutable('2025-01-15 14:00:00'))
                   ->setCashierId('CAISSIER003')
                   ->setClientIdentifierType('2')
                   ->setClientIdentifierCode('9876543210987')
                   ->setClientLastName('ENTREPRISE ABC')
                   ->setClientFirstName('')
                   ->setClientNationality('TN')
                   ->setCountryOfOriginCode('250')
                   ->setOperationNatureCodeBp('5210')
                   ->setAuthorizedIntermediaryForDomiciliation('BANQUE002')
                   ->setDepositVoucherIa('DEP789012')
                   ->setCurrencyDenominations('300')
                   ->setCreatedAt(new \DateTimeImmutable());

        $manager->persist($operation5);

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            BureauFixtures::class,
        ];
    }
}
