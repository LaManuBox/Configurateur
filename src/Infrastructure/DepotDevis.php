<?php

// Requêtes SQL sur les tables devis, ligne_devis et devis_box : enregistrer et relire une demande.

declare(strict_types=1);

namespace App\Infrastructure;

use App\Modele\Devis;
use App\Modele\Recommandation;
use PDO;

class DepotDevis
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? ConnexionBdd::getConnection();
    }

    // Transaction : la demande, ses objets et ses box sont enregistrés ensemble, ou pas du tout.
    public function save(Devis $quote): int
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO devis (nom, prenom, email, telephone, date_debut, duree_mois, coefficient, statut, date_creation)
                 VALUES (:nom, :prenom, :email, :telephone, :date_debut, :duree_mois, :coefficient, :statut, :date_creation)'
            );
            $statement->execute([
                'nom'           => $quote->getLastName(),
                'prenom'        => $quote->getFirstName(),
                'email'         => $quote->getEmail(),
                'telephone'     => $quote->getPhone(),
                'date_debut'    => $quote->getStartDate()->format('Y-m-d'),
                'duree_mois'    => $quote->getDurationMonths(),
                'coefficient'   => $quote->getCoefficient(),
                'statut'        => $quote->getStatus(),
                'date_creation' => $quote->getCreatedAt()->format('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->pdo->lastInsertId();

            $lineStatement = $this->pdo->prepare(
                'INSERT INTO ligne_devis (devis_id, objet_id, quantite) VALUES (:devis_id, :objet_id, :quantite)'
            );
            foreach ($quote->getLines() as $line) {
                $lineStatement->execute([
                    'devis_id' => $id,
                    'objet_id' => $line->getItem()->getId(),
                    'quantite' => $line->getQuantity(),
                ]);
            }

            $boxStatement = $this->pdo->prepare(
                'INSERT INTO devis_box (devis_id, box_id, quantite, prix_mensuel)
                 VALUES (:devis_id, :box_id, :quantite, :prix_mensuel)'
            );
            foreach ($quote->getRecommendation()?->group() ?? [] as $group) {
                $boxStatement->execute([
                    'devis_id'     => $id,
                    'box_id'       => $group['box']->getId(),
                    'quantite'     => $group['quantity'],
                    'prix_mensuel' => $group['box']->getMonthlyPrice(),
                ]);
            }

            $this->pdo->commit();
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }

        $quote->setId($id);
        return $id;
    }

    public function findById(int $id): ?Devis
    {
        $statement = $this->pdo->prepare('SELECT * FROM devis WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        if (!$row) {
            return null;
        }

        $quote = new Devis(
            $row['nom'],
            $row['prenom'],
            $row['email'],
            $row['telephone'],
            new \DateTimeImmutable($row['date_debut']),
            (int) $row['duree_mois'],
            (float) $row['coefficient'],
            $row['statut'],
            new \DateTimeImmutable($row['date_creation']),
            (int) $row['id'],
        );

        $linesStatement = $this->pdo->prepare(
            'SELECT l.quantite, o.*, p.nom AS piece
             FROM ligne_devis l
             JOIN objet o ON o.id = l.objet_id
             JOIN piece p ON p.id = o.piece_id
             WHERE l.devis_id = :id
             ORDER BY p.ordre, o.nom'
        );
        $linesStatement->execute(['id' => $id]);
        foreach ($linesStatement->fetchAll() as $lineRow) {
            $quote->addLine(DepotObjet::hydrate($lineRow), (int) $lineRow['quantite']);
        }

        // prix_mensuel vient de devis_box : on relit le prix du jour de la demande, pas le tarif actuel.
        $boxStatement = $this->pdo->prepare(
            'SELECT db.quantite, db.prix_mensuel, b.id, b.nom, b.volume
             FROM devis_box db JOIN box b ON b.id = db.box_id
             WHERE db.devis_id = :id
             ORDER BY b.volume'
        );
        $boxStatement->execute(['id' => $id]);
        // Recommandation attend une box par exemplaire : une quantité de 2 donne deux fois la même box.
        $boxes = [];
        foreach ($boxStatement->fetchAll() as $boxRow) {
            for ($i = 0; $i < (int) $boxRow['quantite']; $i++) {
                $boxes[] = DepotBox::hydrate($boxRow);
            }
        }
        $quote->setRecommendation(new Recommandation($quote->calculateTotalVolume(), $boxes));
        return $quote;
    }
}
