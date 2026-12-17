<?php

/**
 * Page du configurateur : objets par pièce, liste choisie et box recommandée.
 *
 * Les boutons + / − / × renvoient le formulaire à ?page=configurateur : le serveur applique le clic
 * et réaffiche la page. Avec assets/js/configurateur.js, cet envoi se fait sans recharger la page
 * et seules les zones data-maj sont remplacées.
 * « Ajouter cet objet » (Objet sur mesure) enregistre l'objet tapé puis l'ajoute à la liste comme les autres.
 * « Réserver mon box » envoie la sélection à ?page=reservation : page « Votre demande de devis » (templates/devis.php).
 * Pour le front : garder les attributs data-maj, les noms des champs et les variables ci-dessous.
 *
 * @var array<string, \App\Modele\Objet[]> $rooms nom de la pièce => objets
 * @var array<int, int> $quantities id de l'objet => quantité choisie
 * @var \App\Modele\Recommandation $recommendation box conseillées pour ces quantités
 * @var \App\Modele\Box|null $tooSmallBox pour « Pourquoi pas plus petit ? »
 * @var float $coefficient coefficient de remplissage
 * @var string $token jeton anti-CSRF
 * @var string[] $errors messages (ex. « Réserver » sans aucun objet)
 * @var array $input saisie à réafficher
 */
$value = fn(string $key): string => is_string($input[$key] ?? null) ? $input[$key] : '';
// Saisie « Objet sur mesure » refusée, à réafficher
$custom = fn(string $key): string => is_string($input['sur_mesure'][$key] ?? null) ? $input['sur_mesure'][$key] : '';
$itemCount = array_sum($quantities);
$plural = fn(int $n): string => $n . ' objet' . ($n > 1 ? 's' : '');

// Bouton qui renvoie le formulaire au serveur pour recalculer, sans vérifier les coordonnées (formnovalidate)
// $anchor : endroit de la page où revenir après le rechargement
// Le modificateur BEM reprend le verbe de l'action : « ajouter-12 » -> « bouton--ajouter »
$button = fn(string $action, string $anchor, string $text, string $title): string => sprintf(
    '<button type="submit" class="bouton bouton--%s" name="action" value="%s" formaction="?page=configurateur#%s" formnovalidate aria-label="%s">%s</button>',
    e(explode('-', $action)[0]),
    e($action),
    e($anchor),
    e($title),
    e($text)
);
?>
<section class="hero l-hero">
    <div class="hero__content">
        <p class="hero__sub--title">Guide des tailles de box</p>
        <h1 class="hero__title">Quelle taille de box choisir ? Notre calculateur de volume</h1>
        <p class="hero__sentance">Ajoutez vos meubles et vos cartons : le calcul indique le volume à stocker et la taille de box ou de garde-meuble adaptée parmi nos 3 tailles, de 9 à 20 m³, en vérifiant que chaque meuble y entre vraiment. Nos box démarrent à 80 € par mois, assurance incluse.</p>
    </div>
    <img class="hero__img" src="assets/img/montage.webp" alt="Illustration 3D d'objets stockés">
</section>

<form class="configurateur" method="post" action="?page=configurateur" id="configurateur" data-url-calcul="?page=calcul">
    <input class="configurateur__jeton" type="hidden" name="jeton" value="<?= e($token) ?>">
    <!-- Premier bouton du formulaire : la touche Entrée (dans « Objet sur mesure ») ajoute l'objet, au lieu d'un « − ». -->
    <button type="submit" name="action" value="ajouter-sur-mesure" formaction="?page=configurateur#resultat" formnovalidate hidden>Ajouter cet objet</button>

    <!-- Coordonnées déjà tapées sur la page de devis (retour par « Modifier ma sélection »)
         renvoyées avec « Réserver mon box » pour ne pas être perdues. -->
    <?php foreach (\App\Controleur\ControleurDevis::FIELDS as $field): ?>
        <?php if ($value($field) !== ''): ?>
            <input type="hidden" name="<?= $field ?>" value="<?= e($value($field)) ?>">
        <?php endif; ?>
    <?php endforeach; ?>

    <div data-maj="quantites">
        <?php foreach ($quantities as $id => $count): ?>
            <input type="hidden" name="objets[<?= $id ?>]" value="<?= $count ?>">
        <?php endforeach; ?>
    </div>

    <section class="configurateur__section configurateur__section--objets">
        <div class="configurateur__layout">
            <h2 class="configurateur__titre">Choisissez vos objets</h2>
            <div class="configurateur__render">
                <!-- <img class="configurateur__canva" src="assets/img/rendu-20m3.webp" alt=""> -->
                <div class="configurateur__canva" id="scene-container"></div>
            </div>
        </div>
        <!-- Liste et recommandation : zone remplacée par assets/js/configurateur.js après chaque clic. -->
        <div class="configurateur__layout" id="resultat" data-maj="resultat">
            <?php if ($errors !== []): ?>
                <ul class="configurateur__erreurs" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <li class="configurateur__erreur"><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="panier">
                <div class="panier__hero">
                    <div class="panier__layout">
                        <h3 class="panier__titre">Votre liste</h3>
                        <span class="panier__compteur"><?= $plural($itemCount) ?></span>
                    </div>
                    <?= $button('effacer', 'resultat', 'Tout effacer', 'Tout effacer') ?>
                </div>
                <ul class="panier__liste">
                    <?php foreach ($rooms as $items): ?>
                        <?php foreach ($items as $item): ?>
                            <?php $id = $item->getId();
                            $name = $item->getName(); ?>
                            <?php if (($quantities[$id] ?? 0) > 0): ?>
                                <li class="objet">
                                    <span class="objet__nom"><?= e($name) ?></span>
                                    <div class="objet__quantite">
                                        <?= $button("retirer-$id", 'resultat', '-', "Retirer : $name") ?>
                                        <span class="objet__compteur"><?= $quantities[$id] ?></span>
                                        <?= $button("ajouter-$id", 'resultat', '+', "Ajouter : $name") ?>
                                    </div>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
            </div>

            <aside class="recommandation">
                <p class="recommandation__title">Notre recommandation</p>
                <?php if ($recommendation->isDirectContact()): ?>
                    <p class="recommandation__box"><strong>Contact direct</strong></p>
                    <p class="recommandation__texte">Votre volume dépasse ce que deux box peuvent contenir : notre équipe vous contactera directement.</p>
                <?php elseif ($itemCount === 0): ?>
                    <p class="recommandation__box"><strong>—</strong></p>
                    <p class="recommandation__texte">Ajoutez des objets pour connaître le box adapté.</p>
                <?php else: ?>
                    <div class="recommandation__layout">
                        <p class="recommandation__box">
                            <strong>
                                <?php foreach ($recommendation->group() as $i => $group): ?>
                                    <?= $i > 0 ? '+' : '' ?>
                                    <?= $group['quantity'] > 1 ? $group['quantity'] . ' x ' : '' ?>
                                    <?= e($group['box']->getName()) ?>
                                <?php endforeach; ?>
                            </strong>
                        </p>
                        <?php if ($itemCount > 0 && !$recommendation->isDirectContact()): ?>
                            <p class="recommandation__prix"><strong class="recommandation__montant"><?= price($recommendation->calculateMonthlyPrice()) ?></strong> /mois</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <p class="recommandation__resume">
                    <?= $plural($itemCount) ?> -
                    <?= volume($recommendation->getVolume()) ?> à ranger -
                    rempli à <?= $recommendation->calculateFillRate() ?> %
                </p>
                <progress class="recommandation__jauge" max="100" value="<?= min($recommendation->calculateFillRate(), 100) ?>"></progress>
                <?php if ($itemCount > 0 && $tooSmallBox !== null): ?>
                    <p class="recommandation__raison">
                        Pourquoi pas plus petit ? La <?= e($tooSmallBox->getName()) ?> ne suffit pas :
                        il faut <?= volume($recommendation->getVolume()) ?>.
                    </p>
                <?php elseif (count($recommendation->getBoxes()) > 1): ?>
                    <p class="recommandation__raison">Votre volume dépasse la plus grande box : il en faut deux.</p>
                <?php endif; ?>
                <?php if ($itemCount > 0): ?>
                    <!-- Mène à la page « Votre demande de devis » avec la sélection (pas de name="action" :
                         le JavaScript laisse passer cet envoi, la page change). -->
                    <button class="bouton bouton--primary" type="submit" formaction="?page=reservation" formnovalidate>Réserver mon box</button>
                <?php endif; ?>
                <p class="recommandation__note">
                    <small>Volume des objets x <?= number_format($coefficient, 2, ',', '') ?> pour tenir compte des vides entre les objets.</small>
                </p>
            </aside>
        </div>
    </section>

    <section class="rooms">
        <?php foreach ($rooms as $room => $items): ?>
            <?php // Objets sur mesure : affichés seulement dans « Votre liste », pas dans la bibliothèque
            if ($room === 'Sur mesure') continue; ?>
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
                                <span class="objet__compteur" data-maj="compteur-<?= $id ?>"><?= $quantities[$id] ?? 0 ?></span>
                                <?= $button("ajouter-$id", "objet-$id", '+', "Ajouter : $name") ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </section>

    <!-- Zone remplacée après chaque clic : vidée quand l'objet est ajouté, remplie à nouveau si la saisie est refusée. -->
    <fieldset class="form" data-maj="sur-mesure">
        <legend class="form__legende">Objet sur mesure</legend>
        <!-- Noms en sur_mesure[...] : PHP reçoit les champs regroupés dans $_POST['sur_mesure']. -->
        <div class="form__layout">
            <label class="form__champ">Nom <input class="form__input" type="text" name="sur_mesure[nom]" maxlength="100" value="<?= e($custom('nom')) ?>"></label>
            <label class="form__champ">Longueur (cm) <input class="form__input" type="number" name="sur_mesure[longueur]" maxlength="3" value="<?= e($custom('longueur')) ?>"></label>
            <label class="form__champ">Largeur (cm) <input class="form__input" type="number" name="sur_mesure[largeur]" maxlength="3" value="<?= e($custom('largeur')) ?>"></label>
            <label class="form__champ">Hauteur (cm) <input class="form__input" type="number" name="sur_mesure[hauteur]" maxlength="3" value="<?= e($custom('hauteur')) ?>"></label>
            <label class="form__champ">Quantité <input class="form__input" type="number" name="sur_mesure[quantite]" value="<?= e($custom('quantite')) ?>"></label>
            <div class="form__row">
                <input id="pose-au-sol" class="form__checkbox" type="checkbox" name="sur_mesure[pose_au_sol]" value="1" <?= $custom('pose_au_sol') !== '' ? 'checked' : '' ?>>
                <label for="pose-au-sol" class="form__champ">Posé au sol</label>
            </div>
            <?= $button('ajouter-sur-mesure', 'resultat', '+ Ajouter cet objet', 'Ajouter cet objet') ?>
        </div>
    </fieldset>
</form>
