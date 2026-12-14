<?php

// Fonctions utilisées dans les gabarits : e() échappe le texte, price() et volume() formatent les nombres.

declare(strict_types=1);

// Protection XSS : à utiliser pour tout texte affiché dans un gabarit.
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function price(float $amount): string
{
    return number_format($amount, 2, ',', ' ') . ' €';
}

function volume(float $cubicMeters): string
{
    return number_format($cubicMeters, 2, ',', ' ') . ' m³';
}
