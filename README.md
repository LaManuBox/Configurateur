# La Manubox — Configurateur de box de stockage

La Manubox : location de box de stockage (9, 15 et 20 m³) près d'Amiens, accès 7j/7 et configurateur en ligne pour estimer votre volume et demander un devis.

## Aperçu

![Démo du configurateur La Manubox](public/assets/video/demo-configurateur.gif)

## Installation et lancement en local
Cloner le dépôt
```bash
git clone https://github.com/LaManuBox/Configurateur.git
```

SCSS
```bash
sass --watch public/assets/style/scss/main.scss:public/assets/style/css/style.css
```
Lancer le serveur PHP
```bash
php -S localhost:8000 -t public
```