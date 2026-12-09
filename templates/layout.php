<?php
// Mise en page commune à toutes les pages : <head>, en-tête, puis le contenu de la page.
/** @var string $title @var string $content */
// ?v=... change à chaque compilation Sass : le navigateur recharge le CSS au lieu de le garder en cache.
$cssPath = dirname(__DIR__) . '/public/assets/style/css/style.css';
$cssVersion = is_file($cssPath) ? filemtime($cssPath) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Configurateur') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style/css/style.css?v=<?= $cssVersion ?>">
</head>
<body>
    <header>
        <a href="?page=configurateur">Configurateur LaManuBox</a>
    </header>
    <main>
        <h1><?= e($title ?? 'Configurateur') ?></h1>
        <?= $content ?>
    </main>
</body>
</html>
