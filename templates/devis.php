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
 * @var array<string, \App\Modele\Objet[]> $rooms nom de la pièce => objets
 * @var array<int, int> $quantities id de l'objet => quantité choisie (au moins un objet)
 * @var \App\Modele\Recommandation $recommendation box conseillées pour ces quantités
 * @var string $token jeton anti-CSRF
 * @var string[] $errors messages si la demande est refusée
 * @var array $input saisie à réafficher
 */
$value = fn(string $key): string => is_string($input[$key] ?? null) ? $input[$key] : '';
$itemCount = array_sum($quantities);
$plural = fn(int $n): string => $n . ' objet' . ($n > 1 ? 's' : '');
?>
<section class="quote">
    <div class="quote__summary">
        <h1 class="quote__title">Finalisez votre demande de devis</h1>
        <form method="post" action="?page=devis#coordonnees" id="devis">
            <input type="hidden" name="jeton" value="<?= e($token) ?>">
            <button type="submit" hidden>Envoyer ma demande de devis</button>
            <?php foreach ($quantities as $id => $count): ?>
                <input type="hidden" name="objets[<?= $id ?>]" value="<?= $count ?>">
            <?php endforeach; ?>
            <section>
                <h2 class="quote__subtitle">Votre sélection</h2>
                <ul class="quote__items">
                    <?php foreach ($rooms as $items): ?>
                        <?php foreach ($items as $item): ?>
                            <?php if (($quantities[$item->getId()] ?? 0) > 0): ?>
                                <li class="quote__item"><?= e($item->getName()) ?> x <?= $quantities[$item->getId()] ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
                <p class="quote__items-summary"><?= $plural($itemCount) ?> - <?= volume($recommendation->getVolume()) ?> à ranger</p>
                <?php if ($recommendation->isDirectContact()): ?>
                    <p>Votre volume dépasse ce que deux box peuvent contenir : notre équipe vous contactera directement.</p>
                <?php else: ?>
                    <div class="quote__cta">
                        <p class="quote__cta-text">
                            Box recommandée :
                            <strong>
                                <?php foreach ($recommendation->group() as $i => $group): ?>
                                    <?= $i > 0 ? '+' : '' ?>
                                    <?= $group['quantity'] > 1 ? $group['quantity'] . ' x' : '' ?>
                                    <?= e($group['box']->getName()) ?>
                                <?php endforeach; ?>
                            </strong>
                            à <?= price($recommendation->calculateMonthlyPrice()) ?> par mois
                        </p>
                    <?php endif; ?>
                    <button class="button button--secondary quote__cta-button" type="submit" formaction="?page=configurateur#resultat" formnovalidate>Modifier ma sélection</button>
                    </div>
            </section>

            <section id="coordonnees">
                <?php if ($errors !== []): ?>
                    <ul role="alert">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
    </div>
    <fieldset class="form form--quote quote__form">
        <legend class="form__legend">Vos coordonnées</legend>
        <label class="form__field">Nom <input class="form__input" type="text" autocomplete="family-name" name="nom" maxlength="100" required value="<?= e($value('nom')) ?>"></label>
        <label class="form__field">Prénom <input class="form__input" type="text" autocomplete="given-name" name="prenom" maxlength="100" required value="<?= e($value('prenom')) ?>"></label>
        <label class="form__field">E-mail <input class="form__input" type="email" autocomplete="email" name="email" maxlength="255" required value="<?= e($value('email')) ?>"></label>
        <label class="form__field">Téléphone <input class="form__input" type="tel" autocomplete="tel" name="telephone" required value="<?= e($value('telephone')) ?>"></label>
        <div class="form__row">
            <label class="form__field">Début du stockage
                <input class="form__input" type="date" name="date_debut" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+1 year')) ?>"
                    required value="<?= e($value('date_debut')) ?>">
            </label>
            <label class="form__field">Durée estimée (mois)
                <input class="form__input" type="number" name="duree_mois" min="1" max="<?= \App\Service\ServiceConfigurateur::MAX_DURATION_MONTHS ?>"
                    required value="<?= e($value('duree_mois')) ?>">
            </label>
        </div>
        <button type="submit" class="button button--primary quote__submit">Envoyer ma demande de devis</button>
    </fieldset>
</section>
</form>
</section>