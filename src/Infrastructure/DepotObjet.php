<?php

// Requêtes SQL sur les tables objet et piece
declare(strict_types=1);

namespace App\Infrastructure;

use App\Modele\Objet;
use PDO;

class DepotObjet
{
    private const SELECT = 'SELECT o.*, p.nom AS piece FROM objet o JOIN piece p ON p.id = o.piece_id';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? ConnexionBdd::getConnection();
    }

    /** @return Objet[] */
    public function findAll(): array
    {
        $statement = $this->pdo->prepare(self::SELECT . ' ORDER BY p.ordre, o.nom');
        $statement->execute();
        return array_map([self::class, 'hydrate'], $statement->fetchAll());
    }

    /** @return array<string, Objet[]> nom de la pièce => ses objets, dans l'ordre des pièces */
    public function findByRoom(): array
    {
        $rooms = [];
        foreach ($this->findAll() as $item) {
            $rooms[$item->getRoom()][] = $item;
        }
        return $rooms;
    }

    public function findById(int $id): ?Objet
    {
        $statement = $this->pdo->prepare(self::SELECT . ' WHERE o.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row ? self::hydrate($row) : null;
    }

    // Objet sur mesure : renvoie l'id du même objet s'il est déjà enregistré, sinon l'ajoute dans la pièce « Sur mesure »
    public function saveCustom(string $name, int $length, int $width, int $height): int
    {
        $values = ['nom' => $name, 'longueur' => $length, 'largeur' => $width, 'hauteur' => $height];
        // Déjà ajouté (par ce client ou un autre) : on réutilise la même ligne
        $statement = $this->pdo->prepare(
            'SELECT id FROM objet WHERE nom = :nom AND longueur = :longueur AND largeur = :largeur AND hauteur = :hauteur'
        );
        $statement->execute($values);
        $id = $statement->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        // Pièce « Sur mesure » créée au premier objet sur mesure : pas besoin de recréer la base.
        // OR IGNORE : ne fait rien si elle existe déjà (nom unique). Ordre 99 : en fin de liste.
        $this->pdo->exec("INSERT OR IGNORE INTO piece (nom, ordre) VALUES ('Sur mesure', 99)");

        // INSERT ... SELECT : l'id de la pièce « Sur mesure » est cherché dans la même requête
        $statement = $this->pdo->prepare(
            "INSERT INTO objet (piece_id, nom, longueur, largeur, hauteur)
             SELECT id, :nom, :longueur, :largeur, :hauteur FROM piece WHERE nom = 'Sur mesure'"
        );
        $statement->execute($values);
        return (int) $this->pdo->lastInsertId();
    }

    public static function hydrate(array $row): Objet
    {
        return new Objet(
            (int) $row['id'],
            $row['nom'],
            $row['piece'],
            (int) $row['longueur'],
            (int) $row['largeur'],
            (int) $row['hauteur'],
            $row['image'],
        );
    }
}
