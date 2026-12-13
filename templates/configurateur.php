<?php
/**
 * Page du configurateur : objets par pièce, liste choisie et box recommandée, puis demande de devis.
 *
 * Les boutons + / − / × renvoient le formulaire à ?page=configurateur : le serveur applique le clic
 * et réaffiche la page. Avec assets/js/configurateur.js, cet envoi se fait sans recharger la page
 * et seules les zones data-maj sont remplacées.
 * Pour le front : garder les attributs data-maj, les noms des champs et les variables ci-dessous.
 *
 * @var array<string, \App\Modele\Objet[]> $rooms          nom de la pièce => objets
 * @var array<int, int>                    $quantities     id de l'objet => quantité choisie
 * @var \App\Modele\Recommandation         $recommendation box conseillées pour ces quantités
 * @var \App\Modele\Box|null               $tooSmallBox    pour « Pourquoi pas plus petit ? »
 * @var float                              $coefficient    coefficient de remplissage
 * @var string                             $token          jeton anti-CSRF
 * @var string[]                           $errors         messages si la demande est refusée
 * @var array                              $input          saisie à réafficher
 */
$value = fn (string $key): string => is_string($input[$key] ?? null) ? $input[$key] : '';
$itemCount = array_sum($quantities);
$plural = fn (int $n): string => $n . ' objet' . ($n > 1 ? 's' : '');

// Bouton qui renvoie le formulaire au serveur pour recalculer, sans vérifier les coordonnées (formnovalidate).
// $anchor : endroit de la page où revenir après le rechargement.
$button = fn (string $action, string $anchor, string $text, string $title): string => sprintf(
    '<button type="submit" name="action" value="%s" formaction="?page=configurateur#%s" formnovalidate aria-label="%s">%s</button>',
    e($action), e($anchor), e($title), e($text)
);
?>
<!-- #devis : si la demande est refusée, la page revient au formulaire, où s'affichent les erreurs. -->
<form method="post" action="?page=devis#devis" id="configurateur" data-url-calcul="?page=calcul">
    <input type="hidden" name="jeton" value="<?= e($token) ?>">
    <!-- Premier bouton du formulaire : la touche Entrée envoie la demande de devis, pas un « − ». -->
    <button type="submit" hidden>Envoyer ma demande</button>

    <!-- Quantités choisies : c'est ce que le serveur lit à chaque envoi du formulaire. -->
    <div data-maj="quantites">
        <?php foreach ($quantities as $id => $count): ?>
            <input type="hidden" name="objets[<?= $id ?>]" value="<?= $count ?>">
        <?php endforeach; ?>
    </div>

    <section>
        <h2>Choisissez vos objets</h2>
        <?php foreach ($rooms as $room => $items): ?>
            <details class="piece" open>
                <summary><h3><?= e($room) ?></h3></summary>
                <div class="piece-objets">
                    <?php foreach ($items as $item): ?>
                        <?php $id = $item->getId(); $name = $item->getName(); ?>
                        <div class="objet" id="objet-<?= $id ?>" data-objet-id="<?= $id ?>"
                             data-nom="<?= e($name) ?>" data-volume="<?= round($item->calculateVolume(), 4) ?>">
                            <div class="objet-infos">
                                <strong><?= e($name) ?></strong>
                                <small>
                                    <?= $item->getLength() ?> × <?= $item->getWidth() ?> × <?= $item->getHeight() ?> cm
                                </small>
                            </div>
                            <div class="objet-quantite">
                                <?= $button("retirer-$id", "objet-$id", '−', "Retirer : $name") ?>
                                <span data-maj="compteur-<?= $id ?>"><?= $quantities[$id] ?? 0 ?></span>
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
        <!-- Pas de « required » ici : ces champs bloqueraient l'envoi de la demande de devis. -->
        <label>Nom <input type="text" name="Votre objet" maxlength="100" value="<?= e($value('Votre objet')) ?>"></label><br>
        <label>Longueur (cm) <input type="number" name="Longueur" maxlength="3" value="<?= e($value('Longueur')) ?>"></label><br>
        <label>Largeur (cm) <input type="number" name="Largeur" maxlength="3" value="<?= e($value('Largeur')) ?>"></label><br>
        <label>Hauteur (cm) <input type="number" name="Hauteur" maxlength="3" value="<?= e($value('Hauteur')) ?>"></label><br>
        <label>Quantité <input type="number" name="Quantité" value="<?= e($value('Quantité')) ?>"></label><br>
        <div class="form__row">
            <input id="pose-au-sol" class="form__checkbox" type="checkbox" name="pose_au_sol" value="1" <?= !empty($value('pose_au_sol')) ? 'checked' : '' ?>>
            <label for="pose-au-sol" class="form__champ">Posé au sol</label>
        </div>
        <!-- À faire : le serveur ne gère pas encore l'action « ajouter-sur-mesure », le clic réaffiche seulement la page. -->
        <?= $button('ajouter-sur-mesure', 'resultat', '+ Ajouter cet objet', 'Ajouter cet objet') ?>
    </fieldset>

    <section id="resultat" data-maj="resultat">
        <h2>Votre volume et le box adapté</h2>

        <div class="resultat-liste">
            <div class="liste-entete">
                <h3>Votre liste</h3>
                <span><?= $plural($itemCount) ?></span>
                <?= $button('effacer', 'resultat', 'Tout effacer', 'Tout effacer') ?>
            </div>
            <ul>
                <?php foreach ($rooms as $items): ?>
                    <?php foreach ($items as $item): ?>
                        <?php $id = $item->getId(); $name = $item->getName(); ?>
                        <?php if (($quantities[$id] ?? 0) > 0): ?>
                            <li>
                                <span><?= e($name) ?></span>
                                <?= $button("retirer-$id", 'resultat', '−', "Retirer : $name") ?>
                                <span><?= $quantities[$id] ?></span>
                                <?= $button("ajouter-$id", 'resultat', '+', "Ajouter : $name") ?>
                                <?= $button("supprimer-$id", 'resultat', '×', "Supprimer : $name") ?>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Emplacement prévu pour la vue 3D du box (Three.js). -->

        <aside class="box-recommande">
            <p>Notre recommandation</p>
            <?php if ($recommendation->isDirectContact()): ?>
                <p><strong>Contact direct</strong></p>
                <p>Votre volume dépasse ce que deux box peuvent contenir : notre équipe vous contactera directement.</p>
            <?php elseif ($itemCount === 0): ?>
                <p><strong>—</strong></p>
                <p>Ajoutez des objets pour connaître le box adapté.</p>
            <?php else: ?>
                <p>
                    <strong>
                        <?php foreach ($recommendation->group() as $i => $group): ?>
                            <?= $i > 0 ? '+' : '' ?>
                            <?= $group['quantity'] > 1 ? $group['quantity'] . ' ×' : '' ?>
                            <?= e($group['box']->getName()) ?>
                        <?php endforeach; ?>
                    </strong>
                    <small><?= volume($recommendation->calculateCapacity()) ?></small>
                </p>
            <?php endif; ?>
            <p>
                <?= $plural($itemCount) ?> ·
                <?= volume($recommendation->getVolume()) ?> à ranger ·
                rempli à <?= $recommendation->calculateFillRate() ?> %
            </p>
            <progress max="100" value="<?= min($recommendation->calculateFillRate(), 100) ?>"></progress>
            <?php if ($itemCount > 0 && !$recommendation->isDirectContact()): ?>
                <p><?= price($recommendation->calculateMonthlyPrice()) ?> par mois</p>
            <?php endif; ?>
            <!-- Mène au formulaire de coordonnées, plus bas : c'est lui qui envoie la demande. -->
            <a href="#devis">Réserver mon box</a>
            <?php if ($itemCount > 0 && $tooSmallBox !== null): ?>
                <p>
                    Pourquoi pas plus petit ? La <?= e($tooSmallBox->getName()) ?> ne suffit pas :
                    il faut <?= volume($recommendation->getVolume()) ?>.
                </p>
            <?php elseif (count($recommendation->getBoxes()) > 1): ?>
                <p>Votre volume dépasse la plus grande box : il en faut deux.</p>
            <?php endif; ?>
            <p>
                <small>Volume des objets × <?= number_format($coefficient, 2, ',', '') ?> pour tenir compte des vides entre les objets.</small>
            </p>
        </aside>
    </section>

    <!-- Demande de devis : POST ?page=devis, puis redirection vers le récapitulatif. -->
    <section id="devis">
        <h2>Votre demande de devis</h2>
        <p>La liste de vos objets est jointe automatiquement à votre demande.</p>
        <!-- Messages du serveur quand la demande est refusée (aucun objet, e-mail invalide…). -->
        <div data-maj="erreurs">
            <?php if ($errors !== []): ?>
                <ul role="alert">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <fieldset>
            <legend>Vos coordonnées</legend>
            <label>Nom <input type="text" autocomplete="family-name" name="nom" maxlength="100" required value="<?= e($value('nom')) ?>"></label><br>
            <label>Prénom <input type="text" autocomplete="given-name" name="prenom" maxlength="100" required value="<?= e($value('prenom')) ?>"></label><br>
            <label>E-mail <input type="email" autocomplete="email" name="email" maxlength="255" required value="<?= e($value('email')) ?>"></label><br>
            <label>Téléphone <input type="tel" autocomplete="tel" name="telephone" required value="<?= e($value('telephone')) ?>"></label><br>
            <label>Début du stockage
                <input type="date" name="date_debut" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+1 year')) ?>"
                       required value="<?= e($value('date_debut')) ?>">
            </label><br>
            <label>Durée estimée (mois)
                <input type="number" name="duree_mois" min="1" max="<?= \App\Service\ServiceConfigurateur::MAX_DURATION_MONTHS ?>"
                       required value="<?= e($value('duree_mois')) ?>">
            </label>
        </fieldset>
        <button type="submit">Envoyer ma demande de devis</button>
    </section>
</form>
