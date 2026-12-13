<?php

// Demande de devis : coordonnées du client, objets à stocker et box recommandées.

declare(strict_types=1);

namespace App\Modele;

class Devis
{
    // Mêmes valeurs que la contrainte CHECK de devis.statut dans base.sql.
    public const STATUSES = ['en_attente', 'envoye', 'accepte', 'refuse'];

    /** @var array<int, LigneDevis> indexées par id d'objet */
    private array $lines = [];
    private ?Recommandation $recommendation = null;

    public function __construct(
        private string $lastName,
        private string $firstName,
        private string $email,
        private string $phone,
        private \DateTimeImmutable $startDate,
        private int $durationMonths,
        private float $coefficient, // coefficient de remplissage en vigueur lors de la demande
        private string $status = 'en_attente',
        private ?\DateTimeImmutable $createdAt = null,
        private ?int $id = null,
    ) {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException("Statut inconnu : $status");
        }
        $this->createdAt ??= new \DateTimeImmutable();
    }

    public function addLine(Objet $item, int $quantity): void
    {
        $id = $item->getId();
        if (isset($this->lines[$id])) {
            $this->lines[$id]->addQuantity($quantity);
            return;
        }
        $this->lines[$id] = new LigneDevis($item, $quantity);
    }

    // Somme des volumes des objets, sans tenir compte des vides.
    public function calculateRawVolume(): float
    {
        return round($this->sumVolumes(), 2);
    }

    // Volume brut × coefficient de remplissage : c'est lui qu'on compare aux box.
    public function calculateTotalVolume(): float
    {
        return round($this->sumVolumes() * $this->coefficient, 2);
    }

    // Sans arrondi, pour ne pas arrondir deux fois le volume total.
    private function sumVolumes(): float
    {
        $volume = 0.0;
        foreach ($this->lines as $line) {
            $volume += $line->calculateVolume();
        }
        return $volume;
    }

    // Estimation : prix mensuel des box × durée.
    public function calculateEstimatedCost(): float
    {
        return round(($this->recommendation?->calculateMonthlyPrice() ?? 0.0) * $this->durationMonths, 2);
    }

    public function setRecommendation(Recommandation $recommendation): void
    {
        $this->recommendation = $recommendation;
    }

    public function getRecommendation(): ?Recommandation
    {
        return $this->recommendation;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    /** @return LigneDevis[] */
    public function getLines(): array
    {
        return array_values($this->lines);
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getStartDate(): \DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getDurationMonths(): int
    {
        return $this->durationMonths;
    }

    public function getCoefficient(): float
    {
        return $this->coefficient;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
