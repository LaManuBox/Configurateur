<?php
// Page « Votre demande de devis » : coordonnées du client, enregistrement de la demande, puis récapitulatif
declare(strict_types=1);

namespace App\Controleur;

use App\Securite\JetonCsrf;
use App\Exception\ErreurValidation;
use App\Service\ServiceConfigurateur;
use App\Views\Vue;

class ControleurDevis extends Controleur
{
    public const FIELDS = ['nom', 'prenom', 'email', 'telephone', 'date_debut', 'duree_mois'];
    public function __construct(Vue $view, private ServiceConfigurateur $service)
    {
        parent::__construct($view);
    }
    public function reserve(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('?page=configurateur');
        }
        $input = [];
        foreach (self::FIELDS as $field) {
            $input[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }
        $this->show([], $input + ['objets' => is_array($_POST['objets'] ?? null) ? $_POST['objets'] : []]);
    }

    public function show(array $errors = [], array $input = [], int $httpCode = 200): void
    {
        $quantities = $this->service->cleanQuantities(is_array($input['objets'] ?? null) ? $input['objets'] : []);
        if ($quantities === []) {
            (new ControleurConfigurateur($this->view, $this->service))
                ->show(['Ajoutez au moins un objet avant de réserver votre box.'], $input, 422);
            return;
        }

        $this->showView('devis', [
            'title' => 'Votre demande de devis',
            'rooms' => $this->service->listItemsByRoom(),
            'quantities' => $quantities,
            'recommendation' => $this->service->estimate($quantities),
            'token' => JetonCsrf::generate(),
            'errors' => $errors,
            'input' => ['objets' => $quantities] + $input,
        ], $httpCode);
    }

    public function submit(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->showError('Cette page attend l\'envoi du formulaire.', 405);
            return;
        }
        if (!JetonCsrf::verify(is_string($_POST['jeton'] ?? null) ? $_POST['jeton'] : null)) {
            $this->showError('Le formulaire a expiré. Rechargez la page et recommencez.', 403);
            return;
        }
        // on n'accepte que des chaînes
        $client = [];
        foreach (self::FIELDS as $field) {
            $client[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }
        $items = is_array($_POST['objets'] ?? null) ? $_POST['objets'] : [];
        // Demande refusée on réaffiche la page de devis avec les messages et la saisie du client
        try {
            $quote = $this->service->createQuote($items, $client);
        } catch (ErreurValidation $error) {
            $this->show($error->getErrors(), $client + ['objets' => $items], 422);
            return;
        }
        // consulter que les devis créés dans sa propre session
        $_SESSION['devis_crees'][] = $quote->getId();
        $this->redirect('?page=recapitulatif&id=' . $quote->getId());
    }

    // GET ?page=recapitulatif&id=12
    public function showSummary(int $id): void
    {
        $allowed = $_SESSION['devis_crees'] ?? [];
        $quote = in_array($id, $allowed, true) ? $this->service->findQuote($id) : null;
        if ($quote === null) {
            $this->showError('Ce devis est introuvable.', 404);
            return;
        }
        $this->showView('recapitulatif', [
            'title' => 'Votre demande de devis',
            'quote' => $quote,
        ]);
    }
}
