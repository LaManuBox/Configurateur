<?php

// Point d'entrée du site : toutes les pages passent par ici et sont aiguillées selon ?page=.

declare(strict_types=1);

use App\Controleur\ControleurConfigurateur;
use App\Controleur\ControleurDevis;
use App\Service\ServiceConfigurateur;
use App\Views\Vue;

require dirname(__DIR__) . '/src/autoload.php';

$config = require dirname(__DIR__) . '/config/config.php';
ini_set('display_errors', $config['debug'] ? '1' : '0');
error_reporting(E_ALL);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

$view = new Vue(dirname(__DIR__) . '/templates');

try {
    $service = new ServiceConfigurateur();
    $page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'configurateur';

    match ($page) {
        'configurateur' => ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            ? (new ControleurConfigurateur($view, $service))->recalculate()
            : (new ControleurConfigurateur($view, $service))->show(),
        'calcul'        => (new ControleurConfigurateur($view, $service))->calculate(),
        'reservation'   => (new ControleurDevis($view, $service))->reserve(),
        'devis'         => (new ControleurDevis($view, $service))->submit(),
        'recapitulatif' => (new ControleurDevis($view, $service))->showSummary((int) ($_GET['id'] ?? 0)),
        default         => (function () use ($view): void {
            http_response_code(404);
            echo $view->render('erreur', ['title' => 'Page introuvable', 'message' => 'Cette page n\'existe pas.']);
        })(),
    };
} catch (\Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    $message = $config['debug'] ? $error->getMessage() : 'Une erreur est survenue. Réessayez plus tard.';
    echo $view->render('erreur', ['title' => 'Erreur', 'message' => $message]);
}
