<?php

// Réglages de l'application : emplacement de la base, coefficient de remplissage, mode debug.

declare(strict_types=1);

return [
    // Hors de public/ pour que le fichier ne soit pas téléchargeable.
    'bdd' => dirname(__DIR__) . '/data/configurateur.sqlite',

    // Le volume des objets est multiplié par ce coefficient avant d'être comparé aux box.
    // On estime qu'une box n'est remplie qu'à 80 % environ : formes irrégulières, objets
    // qu'on ne peut pas empiler, espace pour circuler et protéger les meubles.
    // 1 / 0,80 = 1,25.
    'coefficient_remplissage' => 1.25,

    // false en production : les messages d'erreur détaillés ne doivent pas s'afficher.
    'debug' => true,
];
