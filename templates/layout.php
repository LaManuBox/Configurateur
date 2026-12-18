<?php
// Mise en page commune à toutes les pages : <head>, en-tête, puis le contenu de la page

/** @var string $title @var string $content */
// ?v=... change à chaque compilation Sass : le navigateur recharge le CSS au lieu de le garder en cache
$cssPath = dirname(__DIR__) . '/public/assets/style/css/style.css';
$cssVersion = is_file($cssPath) ? filemtime($cssPath) : 0;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Configurateur') ?></title>
    <meta
        name="description"
        content="La Manubox : location de box de stockage (9, 15 et 20 m³) près d'Amiens, accès 7j/7 et configurateur en ligne pour estimer votre volume et demander un devis." />
    <link rel="icon" type="image/png" href="assets/img/lamanuboxlogo.png" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style/css/style.css?v=<?= $cssVersion ?>">
    <script type="importmap">
        {
        "imports": {
          "three": "https://cdn.jsdelivr.net/npm/three@0.187.0/build/three.module.js",
          "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.187.0/examples/jsm/"
        }
      }
    </script>
    <script type="module" src="assets/js/main.js"></script>
</head>

<body>
    <div class="l-page-wrapper">
        <header class="header l-header">
            <a href="http://lamanubox.local/">
                <img class="header__logo" src="assets/img/lamanuboxlogo.webp" alt="Illustration 3D d'objets stockés">
            </a>
            <nav class="header__nav">
                <button class="burger" type="button" aria-label="Ouvrir le menu"
                    aria-expanded="false">
                    <span class="burger__line"></span>
                    <span class="burger__line"></span>
                    <span class="burger__line"></span>
                </button>
                <ul class="header__links">
                    <li class="header__item">
                        <a class="button button--secondary header__link" href="?page=configurateur">Nous contacter</a>
                    </li>
                    <li class="header__item">
                        <a class="button button--primary header__link" href="?page=configurateur">Estimer mon volume</a>
                    </li>
                </ul>
            </nav>
        </header>
        <main>
            <?= $content ?>
        </main>
    </div>
    <div class="overlay" aria-hidden="true">
        <div class="overlay__header">
            <img class="overlay__logo" src="assets/img/lamanuboxlogo.webp" alt="LaManuBox">
            <button class="burger" type="button" aria-label="Fermer le menu"
                aria-expanded="false">
                <span class="burger__line"></span>
                <span class="burger__line"></span>
                <span class="burger__line"></span>
            </button>
        </div>
        <nav class="overlay__nav" aria-label="Navigation principale">
            <a class="button button--secondary overlay__link" href="?page=configurateur">Nous contacter</a>
            <a class="button button--primary overlay__link" href="?page=configurateur">Estimer mon volume</a>
        </nav>
    </div>
    <footer class="footer l-footer">
        <div class="footer__columns">
            <div class="footer__column footer__column--about">
                <h2 class="footer__title">LaManuBox</h2>
                <p class="footer__text">Simplifiez votre stockage avec des box individuels, sécurisés et accessibles 7j/7 aux portes d'Amiens. Que ce soit pour un déménagement, des travaux ou un besoin professionnel, trouvez facilement l'espace adapté à vos besoins.</p>
            </div>
            <div class="footer__column footer__column--contact">
                <h3 class="footer__subtitle">Contact</h3>
                <p class="footer__text">lamanubox@contact.fr</p>
                <p class="footer__text">06 03 46 56 43</p>
                <p class="footer__text">LaManuBox 12 Rue du stockage,
                    80800 Amiens</p>
            </div>
            <div class="footer__column footer__column--hours">
                <h3 class="footer__subtitle">Horaires d'ouverture</h3>
                <p class="footer__text">Du lundi au dimanche</p>
                <p class="footer__text">24H/24</p>
            </div>
            <div class="footer__column footer__column--legal">
                <h3 class="footer__subtitle">Informations légales</h3>
                <a class="footer__link" href="http://lamanubox.local/mentions-legales/">Mentions légales</a>
                <a class="footer__link" href="http://lamanubox.local/politique-de-confidentialite/">Politique de confidentialité</a>
                <a class="footer__link" href="http://lamanubox.local/conditions-generales-de-location/">Conditions générales de location</a>
            </div>
        </div>
        <hr class="footer__separator">
        <p class="footer__copyright">© 2026 LaManuBox Amiens. Tous droits réservés.</p>
    </footer>
</body>

</html>