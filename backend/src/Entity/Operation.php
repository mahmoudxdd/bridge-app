<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'operations')]
class Operation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Bureau::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Bureau $bureau = null;

    #[ORM\Column(type: 'string', length: 2)]
    #[Assert\NotBlank]
    private ?string $operationType = null;

    #[ORM\Column(type: 'string', length: 3)]
    #[Assert\NotBlank]
    private ?string $currencyCode = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 3)]
    private ?string $currencyAmount = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 6)]
    private ?string $exchangeRate = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 3)]
    private ?string $dinarCounterValue = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $operationDate = null;

    #[ORM\Column(type: 'string', length: 20)]
    private ?string $cashierId = null;

    #[ORM\Column(type: 'string', length: 1)]
    private ?string $clientIdentifierType = null;

    #[ORM\Column(type: 'string', length: 20)]
    private ?string $clientIdentifierCode = null;

    #[ORM\Column(type: 'string', length: 100)]
    private ?string $clientLastName = null;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $clientFirstName = null;

    #[ORM\Column(type: 'string', length: 2)]
    private ?string $clientNationality = null;

    #[ORM\Column(type: 'string', length: 3)]
    private ?string $countryOfOriginCode = null;

    #[ORM\Column(type: 'string', length: 2, nullable: true)]
    private ?string $operationNatureCodeAv = null;

    #[ORM\Column(type: 'string', length: 4, nullable: true)]
    private ?string $operationNatureCodeBp = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $currencyDenominations = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $authorizedIntermediaryForSale = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $authorizedIntermediaryForDomiciliation = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $saleVoucherIa = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $depositVoucherIa = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $accountWithdrawalVoucher = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $bctAuthorizationNumber = null;

    #[ORM\Column(type: 'string', length: 8, nullable: true)]
    private ?string $bctAuthorizationDate = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $missionOrderNumber = null;

    #[ORM\Column(type: 'string', length: 8, nullable: true)]
    private ?string $missionOrderDate = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $purchaseVoucherNumber = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $customsDeclarationNumber = null;

    #[ORM\Column(type: 'string', length: 8, nullable: true)]
    private ?string $customsDeclarationDate = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $exportAuthorizationNumber = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $initialSaleVoucher = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $initialSaleIntermediary = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $initialPurchaseVoucherNr = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $initialPurchaseIntermediaryNr = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $emissionVoucherNumber = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $transactionReference = null;

    // New fields for BCT 2025 hierarchical structure
    #[ORM\ManyToOne(targetEntity: MonthlyDeclaration::class, inversedBy: 'operations')]
    #[ORM\JoinColumn(nullable: true)]
    private ?MonthlyDeclaration $monthlyDeclaration = null;

    // Header information fields
    #[ORM\Column(type: 'string', length: 1, nullable: true)]
    private ?string $headerRecordType = null;

    #[ORM\Column(type: 'string', length: 4, nullable: true)]
    private ?string $headerOfficeId = null;

    #[ORM\Column(type: 'string', length: 7, nullable: true)]
    private ?string $headerDeclarationPeriod = null;

    #[ORM\Column(type: 'decimal', precision: 15, scale: 2, nullable: true)]
    private ?string $headerCounterValueDinars = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $headerNumberOfEntries = null;

    // Detail record type field
    #[ORM\Column(type: 'string', length: 1, nullable: true)]
    private ?string $detailRecordType = null;

    // Additional voucher fields that might be missing
    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $accountDepositVoucher = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBureau(): ?Bureau
    {
        return $this->bureau;
    }

    public function setBureau(?Bureau $bureau): static
    {
        $this->bureau = $bureau;
        return $this;
    }

    public function getOperationType(): ?string
    {
        return $this->operationType;
    }

    public function setOperationType(string $operationType): static
    {
        $this->operationType = $operationType;
        return $this;
    }

    public function getCurrencyCode(): ?string
    {
        return $this->currencyCode;
    }

    public function setCurrencyCode(string $currencyCode): static
    {
        $this->currencyCode = $currencyCode;
        return $this;
    }

    public function getCurrencyAmount(): ?string
    {
        return $this->currencyAmount;
    }

    public function setCurrencyAmount(float $currencyAmount): static
    {
        $this->currencyAmount = (string) $currencyAmount;
        return $this;
    }

    public function getExchangeRate(): ?string
    {
        return $this->exchangeRate;
    }

    public function setExchangeRate(float $exchangeRate): static
    {
        $this->exchangeRate = (string) $exchangeRate;
        return $this;
    }

    public function getDinarCounterValue(): ?string
    {
        return $this->dinarCounterValue;
    }

    public function setDinarCounterValue(float $dinarCounterValue): static
    {
        $this->dinarCounterValue = (string) $dinarCounterValue;
        return $this;
    }

    public function getOperationDate(): ?\DateTimeImmutable
    {
        return $this->operationDate;
    }

    public function setOperationDate(\DateTimeImmutable $operationDate): static
    {
        $this->operationDate = $operationDate;
        return $this;
    }

    public function getCashierId(): ?string
    {
        return $this->cashierId;
    }

    public function setCashierId(string $cashierId): static
    {
        $this->cashierId = $cashierId;
        return $this;
    }

    public function getClientIdentifierType(): ?string
    {
        return $this->clientIdentifierType;
    }

    public function setClientIdentifierType(string $clientIdentifierType): static
    {
        $this->clientIdentifierType = $clientIdentifierType;
        return $this;
    }

    public function getClientIdentifierCode(): ?string
    {
        return $this->clientIdentifierCode;
    }

    public function setClientIdentifierCode(string $clientIdentifierCode): static
    {
        $this->clientIdentifierCode = $clientIdentifierCode;
        return $this;
    }

    public function getClientLastName(): ?string
    {
        return $this->clientLastName;
    }

    public function setClientLastName(string $clientLastName): static
    {
        $this->clientLastName = $clientLastName;
        return $this;
    }

    public function getClientFirstName(): ?string
    {
        return $this->clientFirstName;
    }

    public function setClientFirstName(?string $clientFirstName): static
    {
        $this->clientFirstName = $clientFirstName;
        return $this;
    }

    public function getClientNationality(): ?string
    {
        return $this->clientNationality;
    }

    public function setClientNationality(string $clientNationality): static
    {
        $this->clientNationality = $clientNationality;
        return $this;
    }

    public function getCountryOfOriginCode(): ?string
    {
        return $this->countryOfOriginCode;
    }

    public function setCountryOfOriginCode(string $countryOfOriginCode): static
    {
        $this->countryOfOriginCode = $countryOfOriginCode;
        return $this;
    }

    public function getOperationNatureCodeAv(): ?string
    {
        return $this->operationNatureCodeAv;
    }

    public function setOperationNatureCodeAv(?string $operationNatureCodeAv): static
    {
        $this->operationNatureCodeAv = $operationNatureCodeAv;
        return $this;
    }

    public function getOperationNatureCodeBp(): ?string
    {
        return $this->operationNatureCodeBp;
    }

    public function setOperationNatureCodeBp(?string $operationNatureCodeBp): static
    {
        $this->operationNatureCodeBp = $operationNatureCodeBp;
        return $this;
    }

    public function getCurrencyDenominations(): ?string
    {
        return $this->currencyDenominations;
    }

    public function setCurrencyDenominations(?string $currencyDenominations): static
    {
        $this->currencyDenominations = $currencyDenominations;
        return $this;
    }

    public function getAuthorizedIntermediaryForSale(): ?string
    {
        return $this->authorizedIntermediaryForSale;
    }

    public function setAuthorizedIntermediaryForSale(?string $authorizedIntermediaryForSale): static
    {
        $this->authorizedIntermediaryForSale = $authorizedIntermediaryForSale;
        return $this;
    }

    public function getAuthorizedIntermediaryForDomiciliation(): ?string
    {
        return $this->authorizedIntermediaryForDomiciliation;
    }

    public function setAuthorizedIntermediaryForDomiciliation(?string $authorizedIntermediaryForDomiciliation): static
    {
        $this->authorizedIntermediaryForDomiciliation = $authorizedIntermediaryForDomiciliation;
        return $this;
    }

    public function getSaleVoucherIa(): ?string
    {
        return $this->saleVoucherIa;
    }

    public function setSaleVoucherIa(?string $saleVoucherIa): static
    {
        $this->saleVoucherIa = $saleVoucherIa;
        return $this;
    }

    public function getDepositVoucherIa(): ?string
    {
        return $this->depositVoucherIa;
    }

    public function setDepositVoucherIa(?string $depositVoucherIa): static
    {
        $this->depositVoucherIa = $depositVoucherIa;
        return $this;
    }

    public function getAccountWithdrawalVoucher(): ?string
    {
        return $this->accountWithdrawalVoucher;
    }

    public function setAccountWithdrawalVoucher(?string $accountWithdrawalVoucher): static
    {
        $this->accountWithdrawalVoucher = $accountWithdrawalVoucher;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getBctAuthorizationNumber(): ?string
    {
        return $this->bctAuthorizationNumber;
    }

    public function setBctAuthorizationNumber(?string $bctAuthorizationNumber): static
    {
        $this->bctAuthorizationNumber = $bctAuthorizationNumber;
        return $this;
    }

    public function getBctAuthorizationDate(): ?string
    {
        return $this->bctAuthorizationDate;
    }

    public function setBctAuthorizationDate(?string $bctAuthorizationDate): static
    {
        $this->bctAuthorizationDate = $bctAuthorizationDate;
        return $this;
    }

    public function getMissionOrderNumber(): ?string
    {
        return $this->missionOrderNumber;
    }

    public function setMissionOrderNumber(?string $missionOrderNumber): static
    {
        $this->missionOrderNumber = $missionOrderNumber;
        return $this;
    }

    public function getMissionOrderDate(): ?string
    {
        return $this->missionOrderDate;
    }

    public function setMissionOrderDate(?string $missionOrderDate): static
    {
        $this->missionOrderDate = $missionOrderDate;
        return $this;
    }

    public function getPurchaseVoucherNumber(): ?string
    {
        return $this->purchaseVoucherNumber;
    }

    public function setPurchaseVoucherNumber(?string $purchaseVoucherNumber): static
    {
        $this->purchaseVoucherNumber = $purchaseVoucherNumber;
        return $this;
    }

    public function getCustomsDeclarationNumber(): ?string
    {
        return $this->customsDeclarationNumber;
    }

    public function setCustomsDeclarationNumber(?string $customsDeclarationNumber): static
    {
        $this->customsDeclarationNumber = $customsDeclarationNumber;
        return $this;
    }

    public function getCustomsDeclarationDate(): ?string
    {
        return $this->customsDeclarationDate;
    }

    public function setCustomsDeclarationDate(?string $customsDeclarationDate): static
    {
        $this->customsDeclarationDate = $customsDeclarationDate;
        return $this;
    }

    public function getExportAuthorizationNumber(): ?string
    {
        return $this->exportAuthorizationNumber;
    }

    public function setExportAuthorizationNumber(?string $exportAuthorizationNumber): static
    {
        $this->exportAuthorizationNumber = $exportAuthorizationNumber;
        return $this;
    }

    public function getInitialSaleVoucher(): ?string
    {
        return $this->initialSaleVoucher;
    }

    public function setInitialSaleVoucher(?string $initialSaleVoucher): static
    {
        $this->initialSaleVoucher = $initialSaleVoucher;
        return $this;
    }

    public function getInitialSaleIntermediary(): ?string
    {
        return $this->initialSaleIntermediary;
    }

    public function setInitialSaleIntermediary(?string $initialSaleIntermediary): static
    {
        $this->initialSaleIntermediary = $initialSaleIntermediary;
        return $this;
    }

    public function getInitialPurchaseVoucherNr(): ?string
    {
        return $this->initialPurchaseVoucherNr;
    }

    public function setInitialPurchaseVoucherNr(?string $initialPurchaseVoucherNr): static
    {
        $this->initialPurchaseVoucherNr = $initialPurchaseVoucherNr;
        return $this;
    }

    public function getInitialPurchaseIntermediaryNr(): ?string
    {
        return $this->initialPurchaseIntermediaryNr;
    }

    public function setInitialPurchaseIntermediaryNr(?string $initialPurchaseIntermediaryNr): static
    {
        $this->initialPurchaseIntermediaryNr = $initialPurchaseIntermediaryNr;
        return $this;
    }

    public function getEmissionVoucherNumber(): ?string
    {
        return $this->emissionVoucherNumber;
    }

    public function setEmissionVoucherNumber(?string $emissionVoucherNumber): static
    {
        $this->emissionVoucherNumber = $emissionVoucherNumber;
        return $this;
    }

    public function getTransactionReference(): ?string
    {
        return $this->transactionReference;
    }

    public function setTransactionReference(?string $transactionReference): static
    {
        $this->transactionReference = $transactionReference;
        return $this;
    }

    // New getter/setter methods for BCT 2025 hierarchical structure
    public function getMonthlyDeclaration(): ?MonthlyDeclaration
    {
        return $this->monthlyDeclaration;
    }

    public function setMonthlyDeclaration(?MonthlyDeclaration $monthlyDeclaration): static
    {
        $this->monthlyDeclaration = $monthlyDeclaration;
        return $this;
    }

    public function getHeaderRecordType(): ?string
    {
        return $this->headerRecordType;
    }

    public function setHeaderRecordType(?string $headerRecordType): static
    {
        $this->headerRecordType = $headerRecordType;
        return $this;
    }

    public function getHeaderOfficeId(): ?string
    {
        return $this->headerOfficeId;
    }

    public function setHeaderOfficeId(?string $headerOfficeId): static
    {
        $this->headerOfficeId = $headerOfficeId;
        return $this;
    }

    public function getHeaderDeclarationPeriod(): ?string
    {
        return $this->headerDeclarationPeriod;
    }

    public function setHeaderDeclarationPeriod(?string $headerDeclarationPeriod): static
    {
        $this->headerDeclarationPeriod = $headerDeclarationPeriod;
        return $this;
    }

    public function getHeaderCounterValueDinars(): ?string
    {
        return $this->headerCounterValueDinars;
    }

    public function setHeaderCounterValueDinars(?string $headerCounterValueDinars): static
    {
        $this->headerCounterValueDinars = $headerCounterValueDinars;
        return $this;
    }

    public function getHeaderNumberOfEntries(): ?int
    {
        return $this->headerNumberOfEntries;
    }

    public function setHeaderNumberOfEntries(?int $headerNumberOfEntries): static
    {
        $this->headerNumberOfEntries = $headerNumberOfEntries;
        return $this;
    }

    public function getDetailRecordType(): ?string
    {
        return $this->detailRecordType;
    }

    public function setDetailRecordType(?string $detailRecordType): static
    {
        $this->detailRecordType = $detailRecordType;
        return $this;
    }

    public function getAccountDepositVoucher(): ?string
    {
        return $this->accountDepositVoucher;
    }

    public function setAccountDepositVoucher(?string $accountDepositVoucher): static
    {
        $this->accountDepositVoucher = $accountDepositVoucher;
        return $this;
    }
}
