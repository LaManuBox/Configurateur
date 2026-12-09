<?php

// Classe mère des contrôleurs : afficher une page, une erreur, du JSON, ou rediriger.

declare(strict_types=1);

namespace App\Controleur;

use App\Views\Vue;

abstract class Controleur
{
    public function __construct(protected Vue $view)
    {
    }

    protected function showView(string $template, array $data = [], int $httpCode = 200): void
    {
        http_response_code($httpCode);
        echo $this->view->render($template, $data);
    }

    protected function showError(string $message, int $httpCode): void
    {
        $this->showView('erreur', ['title' => 'Erreur', 'message' => $message], $httpCode);
    }

    // Réponse lue par le JavaScript du front.
    protected function respondJson(array $data, int $httpCode = 200): void
    {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    // 303 après un POST : un rechargement de la page ne renvoie pas le formulaire.
    protected function redirect(string $url): never
    {
        header('Location: ' . $url, true, 303);
        exit;
    }
}
