<?php

namespace App\Entity;

use App\Repository\DemandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DemandeRepository::class)]
class Demande
{
    public const TYPE_AUTORISATION = 'AUTORISATION';
    public const TYPE_REGULARISATION = 'REGULARISATION';

    public const STATUS_SUBMITTED = 'A_SUBMITTED';
    public const STATUS_RECV_EVAL = 'A_RECV_EVAL';
    public const STATUS_NOT_RECEIVABLE = 'A_NOT_RECEIVABLE';
    public const STATUS_IN_INSTRUCTION = 'A_IN_INSTRUCTION';
    public const STATUS_AWAIT_COMPLEMENT = 'A_AWAIT_COMPLEMENT';
    public const STATUS_COMPLEMENT_RECEIVED = 'A_COMPLEMENT_RECEIVED';
    public const STATUS_AWAIT_ADJUSTMENT_DAVU = 'A_AWAIT_ADJUSTMENT_DAVU';
    public const STATUS_DG_REVIEW = 'A_DG_REVIEW';
    public const STATUS_AWAIT_SIGNATURE_MIN = 'A_AWAIT_SIGNATURE_MIN';
    public const STATUS_ISSUED = 'A_ISSUED';
    public const STATUS_ARCHIVED = 'A_ARCHIVED';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $reference = null;

    #[ORM\Column(length: 20)]
    private string $type = self::TYPE_AUTORISATION;

    #[ORM\Column(length: 50)]
    private string $status = self::STATUS_SUBMITTED;

    #[ORM\ManyToOne(inversedBy: 'demandes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $permissionnaire = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $gpsLatitude = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $gpsLongitude = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $signalisationDispositions = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $planInformation = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $entrepriseAgreeeRef = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $slaDeadline = null;

    #[ORM\Column]
    private int $slaHoursPaused = 0;

    #[ORM\Column]
    private bool $isUrgent = false;

    #[ORM\Column]
    private bool $slaPaused = false;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $decisionContent = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $decisionType = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $dgComments = null;

    /**
     * @var Collection<int, StatusHistory>
     */
    #[ORM\OneToMany(targetEntity: StatusHistory::class, mappedBy: 'demande', cascade: ['persist'])]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $statusHistories;

    /**
     * @var Collection<int, Document>
     */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'demande', cascade: ['persist', 'remove'])]
    private Collection $documents;

    /**
     * @var Collection<int, Notification>
     */
    #[ORM\OneToMany(targetEntity: Notification::class, mappedBy: 'demande', cascade: ['persist'])]
    private Collection $notifications;

    public function __construct()
    {
        $this->statusHistories = new ArrayCollection();
        $this->documents = new ArrayCollection();
        $this->notifications = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->reference = $this->generateReference();
    }

    private function generateReference(): string
    {
        return 'DEM-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getPermissionnaire(): ?User
    {
        return $this->permissionnaire;
    }

    public function setPermissionnaire(?User $permissionnaire): static
    {
        $this->permissionnaire = $permissionnaire;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getGpsLatitude(): ?string
    {
        return $this->gpsLatitude;
    }

    public function setGpsLatitude(?string $gpsLatitude): static
    {
        $this->gpsLatitude = $gpsLatitude;
        return $this;
    }

    public function getGpsLongitude(): ?string
    {
        return $this->gpsLongitude;
    }

    public function setGpsLongitude(?string $gpsLongitude): static
    {
        $this->gpsLongitude = $gpsLongitude;
        return $this;
    }

    public function getSignalisationDispositions(): ?string
    {
        return $this->signalisationDispositions;
    }

    public function setSignalisationDispositions(?string $signalisationDispositions): static
    {
        $this->signalisationDispositions = $signalisationDispositions;
        return $this;
    }

    public function getPlanInformation(): ?string
    {
        return $this->planInformation;
    }

    public function setPlanInformation(?string $planInformation): static
    {
        $this->planInformation = $planInformation;
        return $this;
    }

    public function getEntrepriseAgreeeRef(): ?string
    {
        return $this->entrepriseAgreeeRef;
    }

    public function setEntrepriseAgreeeRef(?string $entrepriseAgreeeRef): static
    {
        $this->entrepriseAgreeeRef = $entrepriseAgreeeRef;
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

    public function getSlaDeadline(): ?\DateTimeImmutable
    {
        return $this->slaDeadline;
    }

    public function setSlaDeadline(?\DateTimeImmutable $slaDeadline): static
    {
        $this->slaDeadline = $slaDeadline;
        return $this;
    }

    public function getSlaHoursPaused(): int
    {
        return $this->slaHoursPaused;
    }

    public function setSlaHoursPaused(int $slaHoursPaused): static
    {
        $this->slaHoursPaused = $slaHoursPaused;
        return $this;
    }

    public function isUrgent(): bool
    {
        return $this->isUrgent;
    }

    public function setIsUrgent(bool $isUrgent): static
    {
        $this->isUrgent = $isUrgent;
        return $this;
    }

    public function isSlaPaused(): bool
    {
        return $this->slaPaused;
    }

    public function setSlaPaused(bool $slaPaused): static
    {
        $this->slaPaused = $slaPaused;
        return $this;
    }

    public function getDecisionContent(): ?string
    {
        return $this->decisionContent;
    }

    public function setDecisionContent(?string $decisionContent): static
    {
        $this->decisionContent = $decisionContent;
        return $this;
    }

    public function getDecisionType(): ?string
    {
        return $this->decisionType;
    }

    public function setDecisionType(?string $decisionType): static
    {
        $this->decisionType = $decisionType;
        return $this;
    }

    public function getDgComments(): ?string
    {
        return $this->dgComments;
    }

    public function setDgComments(?string $dgComments): static
    {
        $this->dgComments = $dgComments;
        return $this;
    }

    /**
     * @return Collection<int, StatusHistory>
     */
    public function getStatusHistories(): Collection
    {
        return $this->statusHistories;
    }

    public function addStatusHistory(StatusHistory $statusHistory): static
    {
        if (!$this->statusHistories->contains($statusHistory)) {
            $this->statusHistories->add($statusHistory);
            $statusHistory->setDemande($this);
        }
        return $this;
    }

    /**
     * @return Collection<int, Document>
     */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    public function addDocument(Document $document): static
    {
        if (!$this->documents->contains($document)) {
            $this->documents->add($document);
            $document->setDemande($this);
        }
        return $this;
    }

    /**
     * @return Collection<int, Notification>
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification): static
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications->add($notification);
            $notification->setDemande($this);
        }
        return $this;
    }

    public function getSlaRemainingHours(): ?int
    {
        if (!$this->slaDeadline) {
            return null;
        }

        $now = new \DateTimeImmutable();
        $diff = $now->diff($this->slaDeadline);

        return ($diff->days * 24) + $diff->h - $this->slaHoursPaused;
    }
}
