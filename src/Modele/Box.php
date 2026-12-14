<?php

// Box de stockage proposée à la location : volume en m³ et prix mensuel.

declare(strict_types=1);

namespace App\Modele;

class Box
{
    public function __construct(
        private int $id,
        private string $name,
        private float $volume,
        private float $monthlyPrice,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getVolume(): float
    {
        return $this->volume;
    }

    public function getMonthlyPrice(): float
    {
        return $this->monthlyPrice;
    }
}
