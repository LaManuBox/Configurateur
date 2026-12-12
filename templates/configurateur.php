<?php

/**
 * Page du configurateur : bibliothèque d'objets par pièce, demande de devis, puis liste des objets
 * choisis et box recommandée.
 * Chaque bouton + / − / × renvoie le formulaire à ?page=configurateur,
 * le serveur applique le clic, recalcule et réaffiche la page.
 * Gabarit provisoire, à remplacer par le front en gardant les variables et les noms de champs.
 *
 * @var array<string, \App\Modele\Objet[]> $rooms         nom de la pièce => objets
 * @var array<int, int>                    $quantities      id de l'objet => quantité choisie
 * @var \App\Modele\Recommandation         $recommendation box conseillées pour ces quantités
 * @var \App\Modele\Box|null               $tooSmallBox  pour « Pourquoi pas plus petit ? »
 * @var float                              $coefficient
 * @var string                             $token
 * @var string[]                           $errors
 * @var array                              $input         coordonnées à réafficher
 */
$value = fn(string $key): string => is_string($input[$key] ?? null) ? $input[$key] : '';
$itemCount = array_sum($quantities);
$plural = fn(int $n): string => $n . ' objet' . ($n > 1 ? 's' : '');

// Bouton qui renvoie le formulaire au serveur pour recalculer, sans vérifier les coordonnées (formnovalidate).
// $anchor : endroit de la page où revenir après le rechargement.
// Le modificateur BEM reprend le verbe de l'action : « ajouter-12 » -> « bouton--ajouter ».
$button = fn(string $action, string $anchor, string $text, string $title): string => sprintf(
    '<button type="submit" class="bouton bouton--%s" name="action" value="%s" formaction="?page=configurateur#%s" formnovalidate aria-label="%s">%s</button>',
    e(explode('-', $action)[0]),
    e($action),
    e($anchor),
    e($title),
    e($text)
);
?>
<?php if ($errors !== []): ?>
    <ul class="configurateur__erreurs" role="alert">
        <?php foreach ($errors as $error): ?>
            <li class="configurateur__erreur"><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<section class="hero l-hero">
    <div class="hero__content">
        <p class="hero__sub--title">Guide des tailles de box</p>
        <h1 class="hero__title">Quelle taille de box choisir ? Notre calculateur de volume</h1>
        <p class="hero__sentance">Ajoutez vos meubles et vos cartons : le calcul indique le volume à stocker et la taille de box ou de garde-meuble adaptée parmi nos 3 tailles, de 9 à 20 m³, en vérifiant que chaque meuble y entre vraiment. Nos box démarrent à 80 € par mois, assurance incluse.</p>
    </div>
    <img class="hero__img" src="assets/img/montage.webp" alt="Illustration 3D d'objets stockés">
</section>

<form class="configurateur" method="post" action="?page=devis" id="configurateur" data-url-calcul="?page=calcul">
    <!-- Emplacement de la vue 3D (Three.js, plus tard). -->
    <input class="configurateur__jeton" type="hidden" name="jeton" value="<?= e($token) ?>">
    <?php foreach ($quantities as $id => $count): ?>
        <input type="hidden" name="objets[<?= $id ?>]" value="<?= $count ?>">
    <?php endforeach; ?>

    <section>
        <h2>1. Choisissez vos objets</h2>
        <?php foreach ($rooms as $room => $items): ?>
            <details class="room">
                <summary class="room__entete">
                    <h3 class="room__title"><?= e($room) ?></h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down preview-icon room__svg">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </summary>
                <div class="room__objets">
                    <?php foreach ($items as $item): ?>
                        <?php $id = $item->getId();
                        $name = $item->getName(); ?>
                        <div class="objet" id="objet-<?= $id ?>" data-objet-id="<?= $id ?>"
                            data-nom="<?= e($name) ?>" data-volume="<?= round($item->calculateVolume(), 4) ?>">
                            <div class="objet__infos">
                                <strong class="objet__nom"><?= e($name) ?></strong>
                                <small class="objet__dimensions">
                                    <?= $item->getLength() ?> x <?= $item->getWidth() ?> x <?= $item->getHeight() ?> cm
                                </small>
                            </div>
                            <div class="objet__quantite">
                                <?= $button("retirer-$id", "objet-$id", '-', "Retirer : $name") ?>
                                <span class="objet__compteur"><?= $quantities[$id] ?? 0 ?></span>
                                <?= $button("ajouter-$id", "objet-$id", '+', "Ajouter : $name") ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </section>

    <fieldset>
        <legend>Objet sur mesure</legend>
        <label>Nom <input type="text" name="Votre objet" maxlength="100" required value="<?= e($value('Votre objet')) ?>"></label><br>
        <label>Longueur (cm) <input type="number" name="Longueur" maxlength="3" required value="<?= e($value('Longueur')) ?>"></label><br>
        <label>Largeur (cm) <input type="number" name="Largeur" maxlength="3" required value="<?= e($value('Largeur')) ?>"></label><br>
        <label>Hauteur (cm) <input type="number" name="Hauteur" maxlength="3" required value="<?= e($value('Hauteur')) ?>"></label><br>
        <label>Quantité<input type="number" name="Quantité" maxlength="" required value="<?= e($value('Quantité')) ?>"></label><br>
        <label>Durée estimée (mois) <input type="number" name="duree_mois" min="1" max="36" required value="<?= e($value('duree_mois')) ?>"></label>
    </fieldset>

    <section id="resultat">
        <h2>Votre volume et le box adapté</h2>

        <div class="resultat-liste">
            <div class="liste-entete">
                <h3>Votre liste</h3>
                <span><?= $plural($itemCount) ?></span>
                <button type="button">Partager</button> <!-- à brancher plus tard -->
                <?= $button('effacer', 'resultat', 'Tout effacer', 'Tout effacer') ?>
            </div>
            <?= $button('ajouter-sur-mesure', 'resultat', '+ Ajouter cet objet', 'Ajouter cet objet') ?>
        </div>
    </fieldset>
</form>