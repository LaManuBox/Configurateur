# La Manubox — Configurateur de box de stockage

La Manubox : location de box de stockage (9, 15 et 20 m³) près d'Amiens, accès 7j/7 et configurateur en ligne pour estimer votre volume et demander un devis.

## Aperçu

![Démo du configurateur La Manubox](docs/demo-configurateur.gif)

## Équipe & Répartition

| | Evan | Eloan | Aboubakr | Baptiste |
|---|---|---|---|---|
| Git / Liens | `Lien` | `Lien` | [GitHub](https://github.com/Aboubakr223) | [GitHub](https://github.com/MarchandBaptiste) |
| Rôle & Tâches | Communication (affiche, réseaux sociaux, logo), parcours utilisateur, mise en scène 3D, contribution à la maquette | Modélisation 3D (objets, box, rendus), intégration CMS (landing page WordPress), participation aux personas | Backend du configurateur (modélisation UML, SQLite, architecture MVC, logique associée) | Design UI (maquette Figma), intégration de la maquette, intégration de la 3D sur le configurateur |


## Maquette Figma

La maquette du projet est disponible en ligne :
[Consulter la maquette Figma du projet LaManuBox](https://www.figma.com/design/WvC9z9zOpeROGeu302HxNf/Untitled?node-id=0-1&t=ikHwLbtuyLmHQmne-1)


## Installation et lancement

Cloner le dépôt et lancer le serveur PHP
```bash
git clone https://github.com/LaManuBox/Configurateur.git
php scripts/installer_bdd.php
php -S localhost:8000 -t public
```
SCSS
```bash
sass --watch public/assets/style/scss/main.scss:public/assets/style/css/style.css
```

## UML

![UML](/docs/UML.png)