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
$buttonModifiers = [
    'ajouter' => 'add',
    'retirer' => 'remove',
    'effacer' => 'clear',
];
$button = fn(string $action, string $anchor, string $text, string $title, string $extraClass = ''): string => sprintf(
    '<button type="submit" class="%s" name="action" value="%s" formaction="?page=configurateur#%s" formnovalidate aria-label="%s">%s</button>',
    e(trim('button button--' . ($buttonModifiers[explode('-', $action)[0]] ?? 'clear') . ' ' . $extraClass)),
    e($action),
    e($anchor),
    e($title),
    e($text)
);
?>
<section class="hero l-hero">
    <div class="hero__content">
        <p class="hero__subtitle">Guide des tailles de box</p>
        <h1 class="hero__title">Quelle taille de box choisir ? Notre calculateur de volume</h1>
        <p class="hero__sentence">Ajoutez vos meubles et vos cartons : le calcul indique le volume à stocker et la taille de box ou de garde-meuble adaptée parmi nos 3 tailles, de 9 à 20 m³, en vérifiant que chaque meuble y entre vraiment. Nos box démarrent à 80 € par mois, assurance incluse.</p>
    </div>
    <img class="hero__img" src="assets/img/montage.webp" alt="Illustration 3D d'objets stockés">
</section>

<form class="configurator" method="post" action="?page=configurateur" id="configurateur" data-url-calcul="?page=calcul">
    <input class="configurator__token" type="hidden" name="jeton" value="<?= e($token) ?>">
    <button type="submit" name="action" value="ajouter-sur-mesure" formaction="?page=configurateur#resultat" formnovalidate hidden>Ajouter cet objet</button>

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

    <section class="configurator__section">
        <div class="configurator__layout">
            <h2 class="configurator__title">Choisissez vos objets</h2>
            <div class="configurator__render">
                <div class="configurator__canvas" id="scene-container"></div>
            </div>
        </div>
        <div class="configurator__layout" id="resultat" data-maj="resultat">
            <?php if ($errors !== []): ?>
                <ul class="configurator__errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <li class="configurator__error"><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="cart">
                <div class="cart__header">
                    <div class="cart__layout">
                        <h3 class="cart__title">Votre liste</h3>
                        <span class="cart__count"><?= $plural($itemCount) ?></span>
                    </div>
                    <?= $button('effacer', 'resultat', 'Tout effacer', 'Tout effacer') ?>
                </div>
                <ul class="cart__list">
                    <?php foreach ($rooms as $items): ?>
                        <?php foreach ($items as $item): ?>
                            <?php $id = $item->getId();
                            $name = $item->getName(); ?>
                            <?php if (($quantities[$id] ?? 0) > 0): ?>
                                <li class="item">
                                    <span class="item__name"><?= e($name) ?></span>
                                    <div class="item__quantity">
                                        <?= $button("retirer-$id", 'resultat', '-', "Retirer : $name", 'button--icon') ?>
                                        <span class="item__count"><?= $quantities[$id] ?></span>
                                        <?= $button("ajouter-$id", 'resultat', '+', "Ajouter : $name", 'button--icon') ?>
                                    </div>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
            </div>

            <aside class="recommendation">
                <p class="recommendation__title">Notre recommandation</p>
                <?php if ($recommendation->isDirectContact()): ?>
                    <p class="recommendation__box"><strong>Contact direct</strong></p>
                    <p class="recommendation__text">Votre volume dépasse ce que deux box peuvent contenir : notre équipe vous contactera directement.</p>
                <?php elseif ($itemCount === 0): ?>
                    <p class="recommendation__box"><strong>—</strong></p>
                    <p class="recommendation__text">Ajoutez des objets pour connaître le box adapté.</p>
                <?php else: ?>
                    <div class="recommendation__layout">
                        <p class="recommendation__box">
                            <strong>
                                <?php foreach ($recommendation->group() as $i => $group): ?>
                                    <?= $i > 0 ? '+' : '' ?>
                                    <?= $group['quantity'] > 1 ? $group['quantity'] . ' x ' : '' ?>
                                    <?= e($group['box']->getName()) ?>
                                <?php endforeach; ?>
                            </strong>
                        </p>
                        <?php if ($itemCount > 0 && !$recommendation->isDirectContact()): ?>
                            <p class="recommendation__price"><strong class="recommendation__amount"><?= price($recommendation->calculateMonthlyPrice()) ?></strong> /mois</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <p class="recommendation__summary">
                    <?= $plural($itemCount) ?> -
                    <?= volume($recommendation->getVolume()) ?> à ranger -
                    rempli à <?= $recommendation->calculateFillRate() ?> %
                </p>
                <progress class="recommendation__gauge" max="100" value="<?= min($recommendation->calculateFillRate(), 100) ?>"></progress>
                <?php if ($itemCount > 0 && $tooSmallBox !== null): ?>
                    <p class="recommendation__reason">
                        Pourquoi pas plus petit ? La <?= e($tooSmallBox->getName()) ?> ne suffit pas :
                        il faut <?= volume($recommendation->getVolume()) ?>.
                    </p>
                <?php elseif (count($recommendation->getBoxes()) > 1): ?>
                    <p class="recommendation__reason">Votre volume dépasse la plus grande box : il en faut deux.</p>
                <?php endif; ?>
                <?php if ($itemCount > 0): ?>
                    <button class="button button--primary" type="submit" formaction="?page=reservation" formnovalidate>Réserver mon box</button>
                <?php endif; ?>
                <p class="recommendation__note">
                    <small>Volume des objets x <?= number_format($coefficient, 2, ',', '') ?> pour tenir compte des vides entre les objets.</small>
                </p>
            </aside>
        </div>
    </section>

    <section class="rooms">
        <?php foreach ($rooms as $room => $items): ?>
            <?php
            if ($room === 'Sur mesure') continue; ?>
            <details class="room">
                <summary class="room__header">
                    <h3 class="room__title"><?= e($room) ?></h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down preview-icon room__icon">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </summary>
                <div class="room__items">
                    <?php foreach ($items as $item): ?>
                        <?php $id = $item->getId();
                        $name = $item->getName(); ?>
                        <div class="item" id="objet-<?= $id ?>" data-objet-id="<?= $id ?>"
                            data-nom="<?= e($name) ?>" data-volume="<?= round($item->calculateVolume(), 4) ?>">
                            <div class="item__info">
                                <strong class="item__name"><?= e($name) ?></strong>
                                <small class="item__dimensions">
                                    <?= $item->getLength() ?> x <?= $item->getWidth() ?> x <?= $item->getHeight() ?> cm
                                </small>
                            </div>
                            <div class="item__quantity">
                                <?= $button("retirer-$id", "objet-$id", '-', "Retirer : $name", 'button--icon') ?>
                                <span class="item__count" data-maj="compteur-<?= $id ?>"><?= $quantities[$id] ?? 0 ?></span>
                                <?= $button("ajouter-$id", "objet-$id", '+', "Ajouter : $name", 'button--icon') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </section>

    <fieldset class="form" data-maj="sur-mesure">
        <legend class="form__legend">Objet sur mesure</legend>
        <div class="form__layout">
            <label class="form__field">Nom <input class="form__input" type="text" name="sur_mesure[nom]" maxlength="100" value="<?= e($custom('nom')) ?>"></label>
            <label class="form__field">Longueur (cm) <input class="form__input" type="number" name="sur_mesure[longueur]" maxlength="3" value="<?= e($custom('longueur')) ?>"></label>
            <label class="form__field">Largeur (cm) <input class="form__input" type="number" name="sur_mesure[largeur]" maxlength="3" value="<?= e($custom('largeur')) ?>"></label>
            <label class="form__field">Hauteur (cm) <input class="form__input" type="number" name="sur_mesure[hauteur]" maxlength="3" value="<?= e($custom('hauteur')) ?>"></label>
            <label class="form__field">Quantité <input class="form__input" type="number" name="sur_mesure[quantite]" value="<?= e($custom('quantite')) ?>"></label>
            <div class="form__row">
                <input id="pose-au-sol" class="form__checkbox" type="checkbox" name="sur_mesure[pose_au_sol]" value="1" <?= $custom('pose_au_sol') !== '' ? 'checked' : '' ?>>
                <label for="pose-au-sol" class="form__field">Posé au sol</label>
            </div>
            <?= $button('ajouter-sur-mesure', 'resultat', '+ Ajouter cet objet', 'Ajouter cet objet') ?>
        </div>
    </fieldset>
</form>
