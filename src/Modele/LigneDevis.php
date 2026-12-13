<?php

// Ligne d'une demande de devis : un objet et le nombre d'exemplaires.

declare(strict_types=1);

namespace App\Modele;

class LigneDevis
{
    public function __construct(
        private Objet $item,
        private int $quantity,
    ) {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('La quantité doit être positive.');
        }
    }

    public function getItem(): Objet
    {
        return $this->item;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function addQuantity(int $quantity): void
    {
        $this->quantity += $quantity;
    }

    public function calculateVolume(): float
    {
        return $this->quantity * $this->item->calculateVolume();
    }
}
