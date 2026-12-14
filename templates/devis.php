<?php
/**
 * Page « Votre demande de devis » : rappel de la sélection et de la box conseillée, puis coordonnées du client.
 *
 * On y arrive par « Réserver mon box » (POST ?page=reservation) : les quantités choisies suivent
 * dans des champs cachés. « Envoyer ma demande de devis » envoie tout à ?page=devis ; si la demande
 * est refusée, cette page revient avec les messages. « Modifier ma sélection » ramène au configurateur
 * sans perdre les objets ni les coordonnées déjà tapées.
 * Pour le front : garder les noms des champs et les variables ci-dessous.
 *
 * @var array<string, \App\Modele\Objet[]> $rooms          nom de la pièce => objets
 * @var array<int, int>                    $quantities     id de l'objet => quantité choisie (au moins un objet)
 * @var \App\Modele\Recommandation         $recommendation box conseillées pour ces quantités
 * @var string                             $token          jeton anti-CSRF
 * @var string[]                           $errors         messages si la demande est refusée
 * @var array                              $input          saisie à réafficher
 */
$value = fn (string $key): string => is_string($input[$key] ?? null) ? $input[$key] : '';
$itemCount = array_sum($quantities);
$plural = fn (int $n): string => $n . ' objet' . ($n > 1 ? 's' : '');
?>
<!-- Titre de la page : le layout n'affiche plus de <h1> commun, chaque page porte le sien. -->
<h1>Votre demande de devis</h1>

<!-- #coordonnees : si la demande est refusée, la page revient directement sur les messages. -->
<form method="post" action="?page=devis#coordonnees" id="devis">
    <input type="hidden" name="jeton" value="<?= e($token) ?>">
    <!-- Premier bouton du formulaire : la touche Entrée envoie la demande, pas « Modifier ma sélection ». -->
    <button type="submit" hidden>Envoyer ma demande de devis</button>

    <!-- Quantités choisies dans le configurateur : jointes à la demande. -->
    <?php foreach ($quantities as $id => $count): ?>
        <input type="hidden" name="objets[<?= $id ?>]" value="<?= $count ?>">
    <?php endforeach; ?>

    <section>
        <h2>Votre sélection</h2>
        <ul>
            <?php foreach ($rooms as $items): ?>
                <?php foreach ($items as $item): ?>
                    <?php if (($quantities[$item->getId()] ?? 0) > 0): ?>
                        <li><?= e($item->getName()) ?> × <?= $quantities[$item->getId()] ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
        <p><?= $plural($itemCount) ?> · <?= volume($recommendation->getVolume()) ?> à ranger</p>
        <?php if ($recommendation->isDirectContact()): ?>
            <p>Votre volume dépasse ce que deux box peuvent contenir : notre équipe vous contactera directement.</p>
        <?php else: ?>
            <p>
                Box recommandée :
                <strong>
                    <?php foreach ($recommendation->group() as $i => $group): ?>
                        <?= $i > 0 ? '+' : '' ?>
                        <?= $group['quantity'] > 1 ? $group['quantity'] . ' ×' : '' ?>
                        <?= e($group['box']->getName()) ?>
                    <?php endforeach; ?>
                </strong>
                à <?= price($recommendation->calculateMonthlyPrice()) ?> par mois
            </p>
        <?php endif; ?>
        <!-- Retour au configurateur avec les objets et les coordonnées déjà tapées (formnovalidate : champs vides acceptés). -->
        <button type="submit" formaction="?page=configurateur#resultat" formnovalidate>Modifier ma sélection</button>
    </section>

    <section id="coordonnees">
        <p>La liste de vos objets est jointe automatiquement à votre demande.</p>
        <!-- Messages du serveur quand la demande est refusée (e-mail invalide, date passée…). -->
        <?php if ($errors !== []): ?>
            <ul role="alert">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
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
