<?php

// Meuble ou carton de la bibliothèque, rangé dans une pièce, avec ses dimensions en cm.

declare(strict_types=1);

namespace App\Modele;

class Objet
{
    public function __construct(
        private int $id,
        private string $name,
        private string $room,
        private int $length,
        private int $width,
        private int $height,
        private ?string $image,
    ) {
    }

    // Longueur × largeur × hauteur, converti de cm³ en m³.
    public function calculateVolume(): float
    {
        return $this->length * $this->width * $this->height / 1_000_000;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getRoom(): string
    {
        return $this->room;
    }

    public function getLength(): int
    {
        return $this->length;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }
}
