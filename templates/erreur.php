<?php
// Page d'erreur générique (formulaire expiré, devis introuvable, page inexistante…).
/** @var string $message */
?>
<p role="alert"><?= e($message) ?></p>
<p><a href="?page=configurateur">Retour au configurateur</a></p>
