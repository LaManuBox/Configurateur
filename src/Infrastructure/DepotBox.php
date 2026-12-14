<?php

// Requêtes SQL sur la table box.

declare(strict_types=1);

namespace App\Infrastructure;

use App\Modele\Box;
use PDO;

class DepotBox
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? ConnexionBdd::getConnection();
    }

    /** @return Box[] de la plus petite à la plus grande */
    public function findAll(): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM box ORDER BY volume');
        $statement->execute();
        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    public function findById(int $id): ?Box
    {
        $statement = $this->pdo->prepare('SELECT * FROM box WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row ? self::hydrate($row) : null;
    }

    public static function hydrate(array $row): Box
    {
        return new Box(
            (int) $row['id'],
            $row['nom'],
            (float) $row['volume'],
            (float) $row['prix_mensuel'],
        );
    }
}
