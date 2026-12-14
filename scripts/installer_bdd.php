<?php

// Recrée la base SQLite à partir de bdd/base.sql. Efface toutes les données existantes.
// À lancer serveur arrêté : une connexion ouverte empêche l'écriture et laisse la base verrouillée.

declare(strict_types=1);

$root = dirname(__DIR__);
$config = require $root . '/config/config.php';

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "Le pilote pdo_sqlite n'est pas activé : décommentez extension=pdo_sqlite dans php.ini.\n");
    exit(1);
}

$folder = dirname($config['bdd']);
if (!is_dir($folder)) {
    mkdir($folder, 0775, true);
}
try {
    $pdo = new PDO('sqlite:' . $config['bdd'], null, null, [
        PDO::ATTR_ERRMODE  => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT  => 5,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(file_get_contents($root . '/bdd/base.sql'));
} catch (Throwable $error) {
    if (isset($pdo)) {
        try {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } catch (Throwable) {
        }
    }
    fwrite(STDERR, "Échec de la création de la base : {$error->getMessage()}\n");
    if (stripos($error->getMessage(), 'locked') !== false || stripos($error->getMessage(), 'busy') !== false) {
        fwrite(STDERR, "La base est utilisée par un autre processus. Arrêtez le serveur PHP (Ctrl+C sur « php -S ... ») puis relancez ce script.\n");
    }
    exit(1);
}

echo "Base créée : {$config['bdd']}\n";
foreach (['box', 'piece', 'objet', 'devis', 'ligne_devis', 'devis_box'] as $table) {
    echo "  $table : " . $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() . " ligne(s)\n";
}
