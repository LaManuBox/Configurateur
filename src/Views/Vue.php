<?php

// Affichage : exécute un gabarit de templates/ et l'insère dans la mise en page commune.

declare(strict_types=1);

namespace App\Views;

class Vue
{
    public function __construct(private string $templatesPath)
    {
    }

    public function render(string $template, array $data = []): string
    {
        $content = $this->execute($template, $data);
        return $this->execute('layout', $data + ['content' => $content]);
    }

    private function execute(string $template, array $data): string
    {
        // Noms simples uniquement : empêche d'inclure un fichier avec « ../ ».
        if (!preg_match('/^[a-z_]+$/', $template)) {
            throw new \InvalidArgumentException("Nom de gabarit invalide : $template");
        }
        $file = $this->templatesPath . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Gabarit introuvable : $template");
        }

        // Chaque clé de $data devient une variable du gabarit : ['quote' => …] donne $quote.
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $error) {
            ob_end_clean();
            throw $error;
        }
        return (string) ob_get_clean();
    }
}
