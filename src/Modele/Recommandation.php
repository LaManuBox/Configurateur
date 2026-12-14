<?php

// Box conseillées pour un volume : une box, deux box, ou aucune (contact direct).

declare(strict_types=1);

namespace App\Modele;

class Recommandation
{
    /** @param Box[] $boxes une même box peut apparaître deux fois */
    public function __construct(
        private float $volume,
        private array $boxes,
    ) {
    }

    public function getVolume(): float
    {
        return $this->volume;
    }

    /** @return Box[] */
    public function getBoxes(): array
    {
        return $this->boxes;
    }

    // Trop volumineux même pour deux box : l'équipe recontacte le client.
    public function isDirectContact(): bool
    {
        return $this->boxes === [] && $this->volume > 0;
    }

    // Volume total des box conseillées, en m³.
    public function calculateCapacity(): float
    {
        $capacity = 0.0;
        foreach ($this->boxes as $box) {
            $capacity += $box->getVolume();
        }
        return $capacity;
    }

    // Pourcentage de la capacité occupé par le volume à ranger.
    public function calculateFillRate(): int
    {
        $capacity = $this->calculateCapacity();
        return $capacity > 0 ? (int) round($this->volume / $capacity * 100) : 0;
    }

    public function calculateMonthlyPrice(): float
    {
        $price = 0.0;
        foreach ($this->boxes as $box) {
            $price += $box->getMonthlyPrice();
        }
        return round($price, 2);
    }

    /** @return list<array{box: Box, quantity: int}> deux box identiques donnent une quantité de 2 */
    public function group(): array
    {
        $groups = [];
        foreach ($this->boxes as $box) {
            $id = $box->getId();
            $groups[$id] ??= ['box' => $box, 'quantity' => 0];
            $groups[$id]['quantity']++;
        }
        return array_values($groups);
    }
}
