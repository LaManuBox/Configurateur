<?php
// Récapitulatif affiché au client après l'envoi : objets, volume, box recommandées et estimation.

/** @var \App\Modele\Devis $quote */
$recommendation = $quote->getRecommendation();
?>
<section class="estimate">
    <div class="estimate__layout">
        <div class="estimate__recap">
            <h1 class="estimate__title">Votre demande de devis</h1>

            <div class="estimate__details">
                <p class="estimate__intro">
                    Merci <?= e($quote->getFirstName()) ?> <?= e($quote->getLastName()) ?>, votre demande a bien été enregistrée
                    le <?= $quote->getCreatedAt()->format('d/m/Y à H:i') ?>.
                    Nous vous répondrons à <?= e($quote->getEmail()) ?> ou au <?= e($quote->getPhone()) ?>.
                </p>
                <p class="estimate__schedule">
                    Début du stockage : <?= $quote->getStartDate()->format('d/m/Y') ?>,
                    pour <?= $quote->getDurationMonths() ?> mois environ.
                </p>
            </div>

            <?php if ($recommendation === null || $recommendation->isDirectContact()): ?>
                <p class="estimate__notice estimate__notice--contact">
                    Votre volume dépasse ce que deux box peuvent contenir : notre équipe vous contactera directement.
                </p>
            <?php else: ?>
                <div class="estimate__recommendation">
                    <p class="estimate__recommendation-title">
                        Box recommandée :
                        <?php foreach ($recommendation->group() as $index => $group): ?>
                            <?php if ($index > 0): ?>, <?php endif; ?>
                        <?= $group['quantity'] ?> x <?= e($group['box']->getName()) ?>
                        à <?= price($group['box']->getMonthlyPrice()) ?>/mois
                    <?php endforeach; ?>
                    </p>
                    <p class="estimate__estimate-summary">
                        Soit <?= price($recommendation->calculateMonthlyPrice()) ?>/mois,
                        environ <?= price($quote->calculateEstimatedCost()) ?> pour <?= $quote->getDurationMonths() ?> mois.
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <table class="estimate__table">
            <caption class="estimate__caption">Vos objets</caption>
            <thead class="estimate__thead">
                <tr class="estimate__row">
                    <th class="estimate__cell estimate__cell--header">Objet</th>
                    <th class="estimate__cell estimate__cell--header estimate__cell--quantity">Quantité</th>
                    <th class="estimate__cell estimate__cell--header estimate__cell--volume">Volume</th>
                </tr>
            </thead>
            <tbody class="estimate__tbody">
                <?php foreach ($quote->getLines() as $line): ?>
                    <tr class="estimate__row">
                        <td class="estimate__cell"><?= e($line->getItem()->getName()) ?></td>
                        <td class="estimate__cell estimate__cell--quantity"><?= $line->getQuantity() ?></td>
                        <td class="estimate__cell estimate__cell--volume"><?= volume($line->calculateVolume()) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="estimate__tfoot">
                <tr class="estimate__row estimate__row--summary">
                    <th class="estimate__cell estimate__cell--summary-label" colspan="2">Volume des objets</th>
                    <td class="estimate__cell estimate__cell--summary-value"><?= volume($quote->calculateRawVolume()) ?></td>
                </tr>
                <tr class="estimate__row estimate__row--summary estimate__row--total">
                    <th class="estimate__cell estimate__cell--summary-label" colspan="2">
                        Volume à prévoir (× <?= number_format($quote->getCoefficient(), 2, ',', '') ?>)
                    </th>
                    <td class="estimate__cell estimate__cell--summary-value"><?= volume($quote->calculateTotalVolume()) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="estimate__actions">
        <a class="bouton bouton--primary" href="?page=configurateur">Faire une nouvelle estimation</a>
    </div>
    <img class="estimate__img" src="assets/img/montage.webp" alt="Illustration 3D d'objets stockés">
</section>