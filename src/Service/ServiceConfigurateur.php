<?php

// Règles métier calcul du volume recommandation de box vérification de la demande de devis

declare(strict_types=1);

namespace App\Service;

use App\Exception\ErreurValidation;
use App\Infrastructure\DepotBox;
use App\Infrastructure\DepotDevis;
use App\Infrastructure\DepotObjet;
use App\Modele\Box;
use App\Modele\Devis;
use App\Modele\Objet;
use App\Modele\Recommandation;

class ServiceConfigurateur
{
    public const MAX_QUANTITY = 99;
    public const MAX_DURATION_MONTHS = 36; // même limite que devis.duree_mois dans bdd/base.sql

    private DepotBox $boxRepository;
    private DepotObjet $itemRepository;
    private DepotDevis $quoteRepository;
    private float $coefficient;

    public function __construct(
        ?DepotBox $boxRepository = null,
        ?DepotObjet $itemRepository = null,
        ?DepotDevis $quoteRepository = null,
        ?float $coefficient = null,
    ) {
        $this->boxRepository = $boxRepository ?? new DepotBox();
        $this->itemRepository = $itemRepository ?? new DepotObjet();
        $this->quoteRepository = $quoteRepository ?? new DepotDevis();
        $this->coefficient = $coefficient
            ?? (require dirname(__DIR__, 2) . '/config/config.php')['coefficient_remplissage'];
        if ($this->coefficient < 1) {
            throw new \InvalidArgumentException('Le coefficient de remplissage doit être supérieur ou égal à 1.');
        }
    }

    /** @return Box[] */
    public function listBoxes(): array
    {
        return $this->boxRepository->findAll();
    }

    /** @return array<string, Objet[]> */
    public function listItemsByRoom(): array
    {
        return $this->itemRepository->findByRoom();
    }

    public function getCoefficient(): float
    {
        return $this->coefficient;
    }

    public function findQuote(int $id): ?Devis
    {
        return $this->quoteRepository->findById($id);
    }

    /**
     * Sélection reçue du formulaire, nettoyée pour l'affichage : on garde les objets qui existent,
     * avec une quantité entière entre 1 et le maximum ; le reste est ignoré.
     * (La demande de devis, elle, refuse une sélection invalide : voir createQuote.)
     *
     * @param array<int|string, mixed> $items id de l'objet => quantité, tels que reçus du formulaire
     * @return array<int, int> id de l'objet => quantité
     */
    public function cleanQuantities(array $items): array
    {
        $existing = [];
        foreach ($this->itemRepository->findAll() as $item) {
            $existing[$item->getId()] = true;
        }

        $quantities = [];
        foreach ($items as $id => $quantity) {
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => self::MAX_QUANTITY],
            ]);
            if ($quantity !== false && isset($existing[(int) $id])) {
                $quantities[(int) $id] = $quantity;
            }
        }
        return $quantities;
    }

    /**
     * Objet sur mesure tapé par le client : enregistré comme un objet de la base,
     * pour être ensuite compté, affiché et réservé comme les autres.
     * Nom et quantité sont facultatifs : « Objet sur mesure » et 1 par défaut.
     * Les dimensions sont ajoutées au nom : deux clients peuvent avoir un « Piano » de tailles différentes
     * (le nom d'un objet est unique dans la base).
     *
     * @param array<string, string> $fields nom, longueur, largeur, hauteur, quantite tels que reçus du formulaire
     * @return array{0: int, 1: int}|null id de l'objet et quantité à ajouter, null si une valeur manque ou est invalide
     */
    public function addCustomItem(array $fields): ?array
    {
        $name = trim($fields['nom'] ?? '');
        $name = $name !== '' ? $name : 'Objet sur mesure';
        $quantity = trim($fields['quantite'] ?? '');
        $quantity = $quantity !== '' ? $quantity : '1';

        // filter_var renvoie false si ce n'est pas un entier dans les limites (dimensions : 1 à 999 cm)
        $dimensions = [];
        foreach (['longueur', 'largeur', 'hauteur'] as $field) {
            $dimensions[] = filter_var($fields[$field] ?? '', FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 999],
            ]);
        }
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_QUANTITY],
        ]);
        // /u : une lettre accentuée compte pour un seul caractère
        if (in_array(false, $dimensions, true) || $quantity === false || !preg_match('/^.{1,100}$/us', $name)) {
            return null;
        }

        [$length, $width, $height] = $dimensions;
        // Nom enregistré, par exemple « Piano (150 x 60 x 130 cm) »
        $id = $this->itemRepository->saveCustom("$name ($length x $width x $height cm)", $length, $width, $height);
        return [$id, $quantity];
    }

    /**
     * Volume et box conseillées pour une sélection d'objets (mise à jour en direct)
     * Une sélection vide donne un volume de 0 et aucune box.
     *
     * @param array<int|string, mixed> $items id de l'objet => quantité
     * @throws ErreurValidation
     */
    public function estimate(array $items): Recommandation
    {
        $errors = [];
        $quote = $this->emptyQuote();
        $this->addItems($quote, $items, $errors);
        if ($errors !== []) {
            throw new ErreurValidation(array_values(array_unique($errors)));
        }
        if ($quote->getLines() === []) {
            return new Recommandation(0.0, []);
        }
        return $this->recommend($quote->calculateTotalVolume());
    }

    /**
     * La plus petite box suffisante ; sinon la paire de box la moins chère
     * sinon aucune box, ce qui veut dire contact direct
     */
    public function recommend(float $volume): Recommandation
    {
        $boxes = $this->listBoxes();

        foreach ($boxes as $box) {
            if ($volume <= $box->getVolume()) {
                return new Recommandation($volume, [$box]);
            }
        }

        $best = [];
        $bestPrice = INF;
        foreach ($boxes as $i => $first) {
            foreach (array_slice($boxes, $i) as $second) {
                $price = $first->getMonthlyPrice() + $second->getMonthlyPrice();
                if ($first->getVolume() + $second->getVolume() >= $volume && $price < $bestPrice) {
                    $best = [$first, $second];
                    $bestPrice = $price;
                }
            }
        }
        return new Recommandation($volume, $best);
    }

    // Pour « Pourquoi pas plus petit ? » la plus grande box plus petite que celle conseillée
    public function findTooSmallBox(Recommandation $recommendation): ?Box
    {
        $recommended = $recommendation->getBoxes();
        if (count($recommended) !== 1) {
            return null;
        }
        $tooSmall = null;
        foreach ($this->listBoxes() as $box) {
            if ($box->getVolume() < $recommended[0]->getVolume()) {
                $tooSmall = $box;
            }
        }
        return $tooSmall;
    }

    /**
     * Vérifie la demande de devis, puis l'enregistre avec les box recommandées.
     *
     * @param array<int|string, mixed> $items  id de l'objet => quantité, tels que reçus du formulaire
     * @param array<string, string> $client nom, prenom, email, telephone, date_debut, duree_mois
     * @throws ErreurValidation dans ce cas, rien n'est enregistré
     */
    public function createQuote(array $items, array $client): Devis
    {
        $errors = [];
        $lastName = $this->checkText($client['nom'] ?? '', 'Indiquez votre nom (100 caractères maximum).', $errors);
        $firstName = $this->checkText($client['prenom'] ?? '', 'Indiquez votre prénom (100 caractères maximum).', $errors);
        $email = trim((string) ($client['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 255) {
            $errors[] = 'Indiquez une adresse e-mail valide.';
        }

        // Chiffres espaces points tirets et un + au début 10 à 15 chiffres
        $phone = trim((string) ($client['telephone'] ?? ''));
        $digits = preg_replace('/\D/', '', $phone);
        if (!preg_match('/^\+?[0-9 .-]+$/', $phone) || strlen($digits) < 10 || strlen($digits) > 15) {
            $errors[] = 'Indiquez un numéro de téléphone valide.';
        }

        $startDate = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($client['date_debut'] ?? ''));
        $today = new \DateTimeImmutable('today');
        if ($startDate === false || $startDate->format('Y-m-d') !== ($client['date_debut'] ?? '')) {
            $errors[] = 'Indiquez une date de début valide.';
            $startDate = null;
        } elseif ($startDate < $today || $startDate > $today->modify('+1 year')) {
            $errors[] = 'La date de début doit être comprise entre aujourd\'hui et dans un an.';
        }

        $duration = filter_var($client['duree_mois'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_DURATION_MONTHS],
        ]);
        if ($duration === false) {
            $errors[] = 'Indiquez une durée entre 1 et ' . self::MAX_DURATION_MONTHS . ' mois.';
        }

        // Valeurs par défaut si la date ou la durée est invalide on vérifie quand même les objets
        // pour afficher toutes les erreurs en une seule fois
        $quote = new Devis($lastName, $firstName, $email, $phone, $startDate ?? $today, $duration ?: 1, $this->coefficient);
        $this->addItems($quote, $items, $errors);
        if ($quote->getLines() === [] && $errors === []) {
            $errors[] = 'Ajoutez au moins un objet dans la zone de chargement.';
        }

        if ($errors !== []) {
            throw new ErreurValidation(array_values(array_unique($errors)));
        }
        $quote->setRecommendation($this->recommend($quote->calculateTotalVolume()));
        $this->quoteRepository->save($quote);
        return $quote;
    }

    private function emptyQuote(): Devis
    {
        return new Devis('', '', '', '', new \DateTimeImmutable('today'), 1, $this->coefficient);
    }

    /**
     * Vérifie les quantités reçues et ajoute les objets au devis.
     *
     * @param array<int|string, mixed> $items
     * @param string[] $errors complété en cas de problème
     */
    private function addItems(Devis $quote, array $items, array &$errors): void
    {
        foreach ($items as $itemId => $quantity) {
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => self::MAX_QUANTITY],
            ]);
            if ($quantity === false) {
                $errors[] = 'Les quantités doivent être des nombres entiers entre 0 et ' . self::MAX_QUANTITY . '.';
                continue;
            }
            if ($quantity === 0) {
                continue;
            }
            $item = $this->itemRepository->findById((int) $itemId);
            if ($item === null) {
                $errors[] = 'Un des objets choisis n\'existe plus.';
                continue;
            }
            $quote->addLine($item, $quantity);
        }
    }

    /** @param string[] $errors */
    private function checkText(mixed $value, string $message, array &$errors): string
    {
        $text = trim((string) $value);
        // /u une lettre accentuée compte pour un seul caractère
        if (!preg_match('/^.{1,100}$/us', $text)) {
            $errors[] = $message;
        }
        return $text;
    }
}
