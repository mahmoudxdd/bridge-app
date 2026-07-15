<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'monthly_declarations')]
class MonthlyDeclaration
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 7)]
    #[Assert\NotBlank(message: 'La période de déclaration est obligatoire.')]
    #[Assert\Regex(pattern: '/^\d{2}\/\d{4}$/', message: 'La période doit être au format MM/YYYY.')]
    private ?string $declarationPeriod = null;

    #[ORM\Column(type: 'string', length: 4)]
    #[Assert\NotBlank(message: 'Le code bureau est obligatoire.')]
    private ?string $bureauCode = null;

    #[ORM\ManyToOne(targetEntity: Bureau::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Bureau $bureau = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\Range(min: 1, max: 12, notInRangeMessage: 'Le mois doit être entre 1 et 12.')]
    private ?int $month = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\Range(min: 2020, max: 2030, notInRangeMessage: 'L\'année doit être entre 2020 et 2030.')]
    private ?int $year = null;

    #[ORM\Column(type: 'string', length: 20)]
    #[Assert\Choice(choices: ['BROUILLON', 'SOUMISE', 'ACCEPTEE', 'REJETEE', 'VALIDE', 'INVALIDE'], message: 'Statut invalide.')]
    private ?string $status = 'BROUILLON';

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le nombre total d\'opérations doit être positif.')]
    private ?int $totalOperations = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le nombre total d\'achats doit être positif.')]
    private ?int $totalAchats = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le nombre total de ventes doit être positif.')]
    private ?int $totalVentes = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 3, nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le montant total des achats doit être positif.')]
    private ?string $totalAmountAchats = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 3, nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le montant total des ventes doit être positif.')]
    private ?string $totalAmountVentes = null;

    #[ORM\OneToMany(mappedBy: 'monthlyDeclaration', targetEntity: Operation::class, cascade: ['persist', 'remove'])]
    private Collection $operations;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $dateCreation = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateSubmission = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateValidation = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $bctValidationResult = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $bctValidationMessage = null;

    // Champ commun réservé, sans logique métier pour le moment.
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $extraAttribute = null;

    public function __construct()
    {
        $this->operations = new ArrayCollection();
        $this->dateCreation = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->status = 'BROUILLON';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDeclarationPeriod(): ?string
    {
        return $this->declarationPeriod;
    }

    public function setDeclarationPeriod(string $declarationPeriod): static
    {
        $this->declarationPeriod = $declarationPeriod;
        return $this;
    }

    public function getBureauCode(): ?string
    {
        return $this->bureauCode;
    }

    public function setBureauCode(string $bureauCode): static
    {
        $this->bureauCode = $bureauCode;
        return $this;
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

    public function getMonth(): ?int
    {
        return $this->month;
    }

    public function setMonth(int $month): static
    {
        $this->month = $month;
        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(int $year): static
    {
        $this->year = $year;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getTotalOperations(): ?int
    {
        return $this->totalOperations;
    }

    public function setTotalOperations(?int $totalOperations): static
    {
        $this->totalOperations = $totalOperations;
        return $this;
    }

    public function getTotalAchats(): ?int
    {
        return $this->totalAchats;
    }

    public function setTotalAchats(?int $totalAchats): static
    {
        $this->totalAchats = $totalAchats;
        return $this;
    }

    public function getTotalVentes(): ?int
    {
        return $this->totalVentes;
    }

    public function setTotalVentes(?int $totalVentes): static
    {
        $this->totalVentes = $totalVentes;
        return $this;
    }

    public function getTotalAmountAchats(): ?string
    {
        return $this->totalAmountAchats;
    }

    public function setTotalAmountAchats(?string $totalAmountAchats): static
    {
        $this->totalAmountAchats = $totalAmountAchats;
        return $this;
    }

    public function getTotalAmountVentes(): ?string
    {
        return $this->totalAmountVentes;
    }

    public function setTotalAmountVentes(?string $totalAmountVentes): static
    {
        $this->totalAmountVentes = $totalAmountVentes;
        return $this;
    }

    /**
     * @return Collection<int, Operation>
     */
    public function getOperations(): Collection
    {
        return $this->operations;
    }

    public function addOperation(Operation $operation): static
    {
        if (!$this->operations->contains($operation)) {
            $this->operations->add($operation);
            $operation->setMonthlyDeclaration($this);
        }

        return $this;
    }

    public function removeOperation(Operation $operation): static
    {
        if ($this->operations->removeElement($operation)) {
            // set the owning side to null (unless already changed)
            if ($operation->getMonthlyDeclaration() === $this) {
                $operation->setMonthlyDeclaration(null);
            }
        }

        return $this;
    }

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeImmutable $dateCreation): static
    {
        $this->dateCreation = $dateCreation;
        return $this;
    }

    public function getDateSubmission(): ?\DateTimeImmutable
    {
        return $this->dateSubmission;
    }

    public function setDateSubmission(?\DateTimeImmutable $dateSubmission): static
    {
        $this->dateSubmission = $dateSubmission;
        return $this;
    }

    public function getDateValidation(): ?\DateTimeImmutable
    {
        return $this->dateValidation;
    }

    public function setDateValidation(?\DateTimeImmutable $dateValidation): static
    {
        $this->dateValidation = $dateValidation;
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

    /**
     * Calculate and update totals based on operations
     */
    public function calculateTotals(): void
    {
        $totalOps = 0;
        $totalAchats = 0;
        $totalVentes = 0;
        $totalAmountAchats = 0.0;
        $totalAmountVentes = 0.0;

        foreach ($this->operations as $operation) {
            $totalOps++;
            $operationType = $operation->getOperationType();
            $amount = (float) $operation->getDinarCounterValue();

            if (in_array($operationType, ['A0', 'A1', 'A2'])) {
                $totalAchats++;
                $totalAmountAchats += $amount;
            } elseif (in_array($operationType, ['V0', 'V1', 'V2', 'V3'])) {
                $totalVentes++;
                $totalAmountVentes += $amount;
            }
        }

        $this->totalOperations = $totalOps;
        $this->totalAchats = $totalAchats;
        $this->totalVentes = $totalVentes;
        $this->totalAmountAchats = (string) $totalAmountAchats;
        $this->totalAmountVentes = (string) $totalAmountVentes;
    }

    /**
     * Get month name in French
     */
    public function getMonthName(): string
    {
        $months = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];

        return $months[$this->month] ?? '';
    }

    public function getBctValidationResult(): ?array
    {
        return $this->bctValidationResult;
    }

    public function setBctValidationResult(?array $bctValidationResult): static
    {
        $this->bctValidationResult = $bctValidationResult;
        return $this;
    }

    public function getBctValidationMessage(): ?string
    {
        return $this->bctValidationMessage;
    }

    public function setBctValidationMessage(?string $bctValidationMessage): static
    {
        $this->bctValidationMessage = $bctValidationMessage;
        return $this;
    }

    public function getExtraAttribute(): ?string
    {
        return $this->extraAttribute;
    }

    public function setExtraAttribute(?string $extraAttribute): static
    {
        $this->extraAttribute = $extraAttribute;
        return $this;
    }
}
