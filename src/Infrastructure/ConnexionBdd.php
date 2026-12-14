<?php

// Connexion PDO unique à la base SQLite, partagée par tous les dépôts.

declare(strict_types=1);

namespace App\Infrastructure;

use PDO;

class ConnexionBdd
{
    private static ?PDO $instance = null;
    private static ?string $path = null;

    private function __construct()
    {
    }

    // Utilisé par les tests pour travailler sur ':memory:'.
    public static function setPath(string $path): void
    {
        self::$path = $path;
        self::$instance = null;
    }

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            if (self::$path === null) {
                $config = require dirname(__DIR__, 2) . '/config/config.php';
                self::$path = $config['bdd'];
            }
            $pdo = new PDO('sqlite:' . self::$path, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Désactivé par défaut dans SQLite, et à réactiver à chaque connexion.
            $pdo->exec('PRAGMA foreign_keys = ON');
            self::$instance = $pdo;
        }
        return self::$instance;
    }
}
