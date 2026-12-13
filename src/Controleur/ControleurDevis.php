<?php

// Reçoit la demande de devis, l'enregistre et affiche le récapitulatif.

declare(strict_types=1);

namespace App\Controleur;

use App\Securite\JetonCsrf;
use App\Service\ErreurValidation;
use App\Service\ServiceConfigurateur;
use App\Views\Vue;

class ControleurDevis extends Controleur
{
    public const FIELDS = ['nom', 'prenom', 'email', 'telephone', 'date_debut', 'duree_mois'];

    public function __construct(Vue $view, private ServiceConfigurateur $service)
    {
        parent::__construct($view);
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

        // Le formulaire peut être trafiqué : on n'accepte que des chaînes.
        $client = [];
        foreach (self::FIELDS as $field) {
            $client[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }
        $items = is_array($_POST['objets'] ?? null) ? $_POST['objets'] : [];

        try {
            $quote = $this->service->createQuote($items, $client);
        } catch (ErreurValidation $error) {
            (new ControleurConfigurateur($this->view, $this->service))
                ->show($error->getErrors(), $client + ['objets' => $items], 422);
            return;
        }

        // Un client ne peut consulter que les devis créés dans sa propre session.
        $_SESSION['devis_crees'][] = $quote->getId();
        $this->redirect('?page=recapitulatif&id=' . $quote->getId());
    }

    public function showSummary(int $id): void
    {
        $allowed = $_SESSION['devis_crees'] ?? [];
        $quote = in_array($id, $allowed, true) ? $this->service->findQuote($id) : null;
        if ($quote === null) {
            $this->showError('Ce devis est introuvable.', 404);
            return;
        }
        $this->showView('recapitulatif', [
            'title' => 'Votre demande de devis n° ' . $quote->getId(),
            'quote' => $quote,
        ]);
    }
}
