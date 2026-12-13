<?php

// Recrée la base SQLite à partir de base.sql. Efface toutes les données existantes.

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
$pdo = new PDO('sqlite:' . $config['bdd'], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents($root . '/base.sql'));
echo "Base créée : {$config['bdd']}\n";
foreach (['box', 'piece', 'objet', 'devis', 'ligne_devis', 'devis_box'] as $table) {
    echo "  $table : " . $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() . " ligne(s)\n";
}
