<?php
// Mise en page commune à toutes les pages : <head>, en-tête, puis le contenu de la page.
/** @var string $title @var string $content */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Configurateur') ?></title>
    <link rel="stylesheet" href="css/app.css">
    <script src="assets/js/configurateur.js" defer></script>
</head>
<body>
    <header>
        <a href="?page=configurateur">Configurateur LaMAnu-Box</a>
    </header>
    <main>
        <h1><?= e($title ?? 'Configurateur') ?></h1>
        <?= $content ?>
    </main>
</body>
</html>
