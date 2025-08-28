<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'declaration_files')]
class DeclarationFile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank(message: 'Le nom du fichier est obligatoire.')]
    private ?string $filename = null;

    #[ORM\Column(type: 'string', length: 50)]
    #[Assert\NotBlank(message: 'Le type de fichier est obligatoire.')]
    #[Assert\Choice(choices: ['PDF', 'CSV', 'JSON'], message: 'Type de fichier non supporté.')]
    private ?string $fileType = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank(message: 'La taille du fichier est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'La taille du fichier doit être positive.')]
    private ?int $fileSize = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank(message: 'Le chemin du fichier est obligatoire.')]
    private ?string $filePath = null;

    #[ORM\Column(type: 'string', length: 50)]
    #[Assert\NotBlank(message: 'Le statut de validation est obligatoire.')]
    #[Assert\Choice(choices: ['PENDING', 'VALID', 'INVALID', 'ERROR'], message: 'Statut de validation invalide.')]
    private ?string $validationStatus = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $validationErrors = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $validationWarnings = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $extractedData = null;

    #[ORM\ManyToOne(targetEntity: Bureau::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Bureau $bureau = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $uploadedBy = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $uploadedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $validatedAt = null;

    #[ORM\Column(type: 'string', length: 6)]
    #[Assert\NotBlank(message: 'La période de déclaration est obligatoire.')]
    #[Assert\Regex(pattern: '/^\d{6}$/', message: 'La période doit être au format MMAAAA.')]
    private ?string $declarationPeriod = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le nombre d\'opérations doit être positif.')]
    private ?int $operationsCount = null;

    #[ORM\Column(type: 'decimal', precision: 15, scale: 3, nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le montant total doit être positif.')]
    private ?string $totalAmount = null;

    public function __construct()
    {
        $this->uploadedAt = new \DateTimeImmutable();
        $this->validationStatus = 'PENDING';
    }

    // Getters and Setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFilename(): ?string
    {
        return $this->filename;
    }

    public function setFilename(string $filename): static
    {
        $this->filename = $filename;
        return $this;
    }

    public function getFileType(): ?string
    {
        return $this->fileType;
    }

    public function setFileType(string $fileType): static
    {
        $this->fileType = strtoupper($fileType);
        return $this;
    }

    public function getFileSize(): ?int
    {
        return $this->fileSize;
    }

    public function setFileSize(int $fileSize): static
    {
        $this->fileSize = $fileSize;
        return $this;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function setFilePath(string $filePath): static
    {
        $this->filePath = $filePath;
        return $this;
    }

    public function getValidationStatus(): ?string
    {
        return $this->validationStatus;
    }

    public function setValidationStatus(string $validationStatus): static
    {
        $this->validationStatus = $validationStatus;
        return $this;
    }

    public function getValidationErrors(): ?array
    {
        return $this->validationErrors;
    }

    public function setValidationErrors(?array $validationErrors): static
    {
        $this->validationErrors = $validationErrors;
        return $this;
    }

    public function getValidationWarnings(): ?array
    {
        return $this->validationWarnings;
    }

    public function setValidationWarnings(?array $validationWarnings): static
    {
        $this->validationWarnings = $validationWarnings;
        return $this;
    }

    public function getExtractedData(): ?array
    {
        return $this->extractedData;
    }

    public function setExtractedData(?array $extractedData): static
    {
        $this->extractedData = $extractedData;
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

    public function getUploadedBy(): ?User
    {
        return $this->uploadedBy;
    }

    public function setUploadedBy(?User $uploadedBy): static
    {
        $this->uploadedBy = $uploadedBy;
        return $this;
    }

    public function getUploadedAt(): ?\DateTimeImmutable
    {
        return $this->uploadedAt;
    }

    public function setUploadedAt(\DateTimeImmutable $uploadedAt): static
    {
        $this->uploadedAt = $uploadedAt;
        return $this;
    }

    public function getValidatedAt(): ?\DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function setValidatedAt(?\DateTimeImmutable $validatedAt): static
    {
        $this->validatedAt = $validatedAt;
        return $this;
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

    public function getOperationsCount(): ?int
    {
        return $this->operationsCount;
    }

    public function setOperationsCount(?int $operationsCount): static
    {
        $this->operationsCount = $operationsCount;
        return $this;
    }

    public function getTotalAmount(): ?string
    {
        return $this->totalAmount;
    }

    public function setTotalAmount(?string $totalAmount): static
    {
        $this->totalAmount = $totalAmount;
        return $this;
    }

    public function isValid(): bool
    {
        return $this->validationStatus === 'VALID';
    }

    public function hasErrors(): bool
    {
        return !empty($this->validationErrors);
    }

    public function hasWarnings(): bool
    {
        return !empty($this->validationWarnings);
    }

    public function markAsValidated(): static
    {
        $this->validatedAt = new \DateTimeImmutable();
        return $this;
    }
}
