<?php
// Récapitulatif affiché au client après l'envoi : objets, volume, box recommandées et estimation.

/** @var \App\Modele\Devis $quote */
$recommendation = $quote->getRecommendation();
?>
<section class="estimate">
    <div class="estimate__layout">
        <div class="estimate__recap">
            <p class="estimate__intro">
                Merci <?= e($quote->getFirstName()) ?> <?= e($quote->getLastName()) ?>, votre demande a bien été enregistrée
                le <?= $quote->getCreatedAt()->format('d/m/Y à H:i') ?>.
                Nous vous répondrons à <?= e($quote->getEmail()) ?> ou au <?= e($quote->getPhone()) ?>.
            </p>
            <p class="estimate__schedule">
                Début du stockage : <?= $quote->getStartDate()->format('d/m/Y') ?>,
                pour <?= $quote->getDurationMonths() ?> mois environ.
            </p>
            <?php if ($recommendation === null || $recommendation->isDirectContact()): ?>
                <p class="estimate__notice estimate__notice--contact">
                    Votre volume dépasse ce que deux box peuvent contenir : notre équipe vous contactera directement.
                </p>
            <?php else: ?>
                <div class="estimate__recommendation">
                    <p class="estimate__recommendation-title">Box recommandée :</p>
                    <ul class="estimate__boxes">
                        <?php foreach ($recommendation->group() as $group): ?>
                            <li class="estimate__box-item">
                                <?= $group['quantity'] ?> x <?= e($group['box']->getName()) ?>
                                à <?= price($group['box']->getMonthlyPrice()) ?>/mois
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="estimate__recap">
                        Soit <?= price($recommendation->calculateMonthlyPrice()) ?>/mois,
                        environ <?= price($quote->calculateEstimatedCost()) ?> pour <?= $quote->getDurationMonths() ?> mois.
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <table class="estimate__table">
            <thead class="estimate__thead">
                <tr class="estimate__row">
                    <th class="estimate__cell estimate__cell--header">Objet</th>
                    <th class="estimate__cell estimate__cell--header">Quantité</th>
                    <th class="estimate__cell estimate__cell--header">Volume</th>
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
                        Volume à prévoir (x <?= number_format($quote->getCoefficient(), 2, ',', '') ?>)
                    </th>
                    <td class="estimate__cell estimate__cell--summary-value"><?= volume($quote->calculateTotalVolume()) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <a class="bouton bouton--primary" href="?page=configurateur">Faire une nouvelle estimation</a>
    <img class="estimate__img" src="assets/img/montage.webp" alt="Illustration 3D d'objets stockés">
</section>