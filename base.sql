-- Base SQLite du configurateur (distincte de celle de WordPress).
-- Les clés étrangères ne sont appliquées que si chaque connexion exécute PRAGMA foreign_keys = ON.

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

DROP VIEW  IF EXISTS v_devis_resume;
DROP VIEW  IF EXISTS v_devis_total;
DROP TABLE IF EXISTS devis_box;
DROP TABLE IF EXISTS ligne_devis;
DROP TABLE IF EXISTS devis;
DROP TABLE IF EXISTS objet;
DROP TABLE IF EXISTS piece;
DROP TABLE IF EXISTS box;

-- volume en m³, prix par mois
CREATE TABLE box (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  nom           TEXT    NOT NULL UNIQUE,
  volume        REAL    NOT NULL CHECK (volume > 0),
  prix_mensuel  REAL    NOT NULL CHECK (prix_mensuel >= 0)
);

-- Pièces de la bibliothèque d'objets ; ordre = ordre d'affichage
CREATE TABLE piece (
  id     INTEGER PRIMARY KEY AUTOINCREMENT,
  nom    TEXT    NOT NULL UNIQUE,
  ordre  INTEGER NOT NULL DEFAULT 0
);

-- Dimensions en centimètres ; volume = longueur × largeur × hauteur
CREATE TABLE objet (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  piece_id   INTEGER NOT NULL
               REFERENCES piece (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  nom        TEXT    NOT NULL UNIQUE,
  longueur   INTEGER NOT NULL CHECK (longueur > 0),
  largeur    INTEGER NOT NULL CHECK (largeur > 0),
  hauteur    INTEGER NOT NULL CHECK (hauteur > 0),
  image      TEXT
);
CREATE INDEX idx_objet_piece ON objet (piece_id);

-- coefficient : coefficient de remplissage en vigueur au moment de la demande
CREATE TABLE devis (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  nom            TEXT    NOT NULL,
  prenom         TEXT    NOT NULL,
  email          TEXT    NOT NULL,
  telephone      TEXT    NOT NULL,
  date_debut     TEXT    NOT NULL,
  duree_mois     INTEGER NOT NULL CHECK (duree_mois BETWEEN 1 AND 36),
  coefficient    REAL    NOT NULL CHECK (coefficient >= 1),
  statut         TEXT    NOT NULL DEFAULT 'en_attente'
                   CHECK (statut IN ('en_attente', 'envoye', 'accepte', 'refuse')),
  date_creation  TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX idx_devis_email ON devis (email);

-- Objets joints automatiquement à la demande
CREATE TABLE ligne_devis (
  devis_id  INTEGER NOT NULL
              REFERENCES devis (id) ON UPDATE CASCADE ON DELETE CASCADE,
  objet_id  INTEGER NOT NULL
              REFERENCES objet (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  quantite  INTEGER NOT NULL CHECK (quantite > 0),
  PRIMARY KEY (devis_id, objet_id)
);
CREATE INDEX idx_ligne_objet ON ligne_devis (objet_id);

-- Box recommandées : une, ou deux au-delà de 20 m³ ; aucune = contact direct.
-- prix_mensuel est figé au moment de la demande.
CREATE TABLE devis_box (
  devis_id      INTEGER NOT NULL
                  REFERENCES devis (id) ON UPDATE CASCADE ON DELETE CASCADE,
  box_id        INTEGER NOT NULL
                  REFERENCES box (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  quantite      INTEGER NOT NULL CHECK (quantite BETWEEN 1 AND 2),
  prix_mensuel  REAL    NOT NULL CHECK (prix_mensuel >= 0),
  PRIMARY KEY (devis_id, box_id)
);
CREATE INDEX idx_devis_box_box ON devis_box (box_id);

-- Données de test

INSERT INTO box (nom, volume, prix_mensuel) VALUES
  ('Box 9 m³',   9,  69.00),
  ('Box 15 m³', 15,  99.00),
  ('Box 20 m³', 20, 129.00);

INSERT INTO piece (nom, ordre) VALUES
  ('Salon', 1), ('Chambre', 2), ('Cuisine', 3), ('Bureau', 4), ('Salle de bain et linge', 5), ('Cartons', 6);
  
INSERT INTO objet (piece_id, nom, longueur, largeur, hauteur, image) VALUES
  (1, 'Canapé 3 places',      210,  90,  85, 'img/objets/canape.png'),
  (1, 'Fauteuil',              85,  85,  95, 'img/objets/fauteuil.png'),
  (1, 'Table basse',          110,  60,  45, 'img/objets/table-basse.png'),
  (1, 'Meuble TV',            160,  45,  50, 'img/objets/meuble-tv.png'),
  (1, 'Bibliothèque',          80,  30, 180, 'img/objets/bibliotheque.png'),
  (2, 'Lit double démonté',   200, 160,  30, 'img/objets/lit.png'),
  (2, 'Matelas 2 places',     190, 140,  22, 'img/objets/matelas.png'),
  (2, 'Armoire 2 portes',     100,  60, 200, 'img/objets/armoire.png'),
  (2, 'Commode',               80,  45,  85, 'img/objets/commode.png'),
  (2, 'Table de chevet',       45,  40,  55, 'img/objets/chevet.png'),
  (3, 'Frigo',                 60,  62, 180, 'img/objets/refrigerateur.png'),
  (3, 'Lave-linge',            60,  60,  85, 'img/objets/lave-linge.png'),
  (3, 'Table de cuisine',     120,  80,  75, 'img/objets/table-cuisine.png'),
  (3, 'Chaise',                45,  45,  80, 'img/objets/chaise.png'),
  (3, 'Micro-ondes',           50,  40,  30, 'img/objets/micro-ondes.png'),
  (4, 'Bureau',               120,  60,  75, 'img/objets/bureau.png'),
  (4, 'Fauteuil de bureau',    65,  65, 110, 'img/objets/fauteuil-bureau.png'),
  (5, 'Douche',                50,  50, 120, 'img/objets/douche.png'),
  (6, 'Carton standard',       55,  35,  30, 'img/objets/carton.png'),
  (6, 'Grand carton',          60,  40,  40, 'img/objets/grand-carton.png'),
  (6, 'Carton penderie',       50,  50, 120, 'img/objets/carton-penderie.png');

-- Canapé + armoire + frigo + 10 cartons = 4,05 m³ × 1,25 = 5,07 m³ -> box 9 m³
INSERT INTO devis (nom, prenom, email, telephone, date_debut, duree_mois, coefficient) VALUES
  ('Test', 'Client', 'client.test@example.com', '06 12 34 56 78', '2027-01-15', 6, 1.25);

INSERT INTO ligne_devis (devis_id, objet_id, quantite) VALUES
  (1,  1,  1),
  (1,  8,  1),
  (1, 11,  1),
  (1, 19, 10);
  
INSERT INTO devis_box (devis_id, box_id, quantite, prix_mensuel) VALUES
  (1, 1, 1, 69.00);

-- Volume et prix de chaque demande, pour consulter la base à la main.
-- Le calcul utilisé par le site reste dans les classes PHP.
CREATE VIEW v_devis_resume AS
SELECT d.id AS devis_id,
       d.prenom || ' ' || d.nom AS client,
       ROUND(SUM(l.quantite * o.longueur * o.largeur * o.hauteur) / 1000000.0, 2)                 AS volume_brut,
       ROUND(SUM(l.quantite * o.longueur * o.largeur * o.hauteur) / 1000000.0 * d.coefficient, 2) AS volume_total,
       (SELECT SUM(db.quantite * db.prix_mensuel) FROM devis_box db WHERE db.devis_id = d.id)     AS prix_mensuel
FROM devis d
JOIN ligne_devis l ON l.devis_id = d.id
JOIN objet o       ON o.id = l.objet_id
GROUP BY d.id;

COMMIT;

