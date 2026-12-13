<?php

// Affiche le configurateur, recalcule le volume à chaque clic sur + ou −, et répond au calcul en JSON.

declare(strict_types=1);

namespace App\Controleur;

use App\Securite\JetonCsrf;
use App\Service\ErreurValidation;
use App\Service\ServiceConfigurateur;
use App\Views\Vue;

class ControleurConfigurateur extends Controleur
{
    public function __construct(Vue $view, private ServiceConfigurateur $service)
    {
        parent::__construct($view);
    }

    // GET ?page=configurateur. Aussi appelée par ControleurDevis pour réafficher le formulaire avec les erreurs.
    public function show(array $errors = [], array $input = [], int $httpCode = 200): void
    {
        $rooms = $this->service->listItemsByRoom();
        $quantities = $this->cleanQuantities(is_array($input['objets'] ?? null) ? $input['objets'] : []);

        // Un objet qui n'existe pas (ou plus) est simplement retiré de la liste.
        $existing = [];
        foreach ($rooms as $items) {
            foreach ($items as $item) {
                $existing[$item->getId()] = true;
            }
        }
        $quantities = array_intersect_key($quantities, $existing);

        try {
            $recommendation = $this->service->estimate($quantities);
        } catch (ErreurValidation $error) {
            $errors = array_merge($errors, $error->getErrors());
            $quantities = [];
            $recommendation = $this->service->estimate([]);
        }

        $this->showView('configurateur', [
            'title'          => 'Estimez le volume de vos affaires',
            'rooms'          => $rooms,
            'coefficient'    => $this->service->getCoefficient(),
            'token'          => JetonCsrf::generate(),
            'errors'         => $errors,
            'input'          => ['objets' => $quantities] + $input,
            'quantities'     => $quantities,
            'recommendation' => $recommendation,
            'tooSmallBox'    => $this->service->findTooSmallBox($recommendation),
        ], $httpCode);
    }

    // POST ?page=configurateur : clic sur +, −, × ou « Tout effacer ».
    // Rien n'est enregistré : on applique le clic puis on réaffiche la page avec le nouveau calcul.
    public function recalculate(): void
    {
        // Les coordonnées déjà tapées sont renvoyées dans la page pour ne pas être perdues.
        $input = [];
        foreach (ControleurDevis::FIELDS as $field) {
            $input[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }
        $quantities = $this->cleanQuantities(is_array($_POST['objets'] ?? null) ? $_POST['objets'] : []);

        // action = « ajouter-12 », « retirer-12 », « supprimer-12 » ou « effacer »
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        if ($action === 'effacer') {
            $quantities = [];
        } elseif (preg_match('/^(ajouter|retirer|supprimer)-(\d+)$/', $action, $matches)) {
            $id = (int) $matches[2];
            $current = $quantities[$id] ?? 0;
            $quantities[$id] = match ($matches[1]) {
                'ajouter'   => min($current + 1, ServiceConfigurateur::MAX_QUANTITY),
                'retirer'   => max($current - 1, 0),
                'supprimer' => 0,
            };
        }

        $this->show([], ['objets' => array_filter($quantities)] + $input);
    }

    // GET ?page=calcul&objets[3]=2&objets[18]=10 : le même calcul, en JSON, pour le JavaScript du front
    // (adresse indiquée dans l'attribut data-url-calcul du formulaire).
    public function calculate(): void
    {
        $items = is_array($_GET['objets'] ?? null) ? $_GET['objets'] : [];
        try {
            $recommendation = $this->service->estimate($items);
        } catch (ErreurValidation $error) {
            $this->respondJson(['errors' => $error->getErrors()], 422);
            return;
        }

        $this->respondJson([
            'volume'         => $recommendation->getVolume(),
            'coefficient'    => $this->service->getCoefficient(),
            'box'            => array_map(fn (array $group): array => [
                'id'           => $group['box']->getId(),
                'nom'          => $group['box']->getName(),
                'volume'       => $group['box']->getVolume(),
                'prix_mensuel' => $group['box']->getMonthlyPrice(),
                'quantite'     => $group['quantity'],
            ], $recommendation->group()),
            'prix_mensuel'   => $recommendation->calculateMonthlyPrice(),
            'contact_direct' => $recommendation->isDirectContact(),
        ]);
    }

    /**
     * Garde les quantités entières entre 1 et le maximum ; le reste est ignoré.
     *
     * @return array<int, int> id de l'objet => quantité
     */
    private function cleanQuantities(array $items): array
    {
        $quantities = [];
        foreach ($items as $id => $quantity) {
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => ServiceConfigurateur::MAX_QUANTITY],
            ]);
            if ($quantity !== false) {
                $quantities[(int) $id] = $quantity;
            }
        }
        return $quantities;
    }
}
