<?php

// Exception levée quand la saisie est invalide ; elle transporte les messages à afficher.

declare(strict_types=1);
namespace App\Service;
class ErreurValidation extends \RuntimeException
{
    /** @param string[] $errors messages à afficher au client */
    public function __construct(private array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
    
    /** @return string[] */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
