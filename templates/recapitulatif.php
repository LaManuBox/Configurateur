<?php
// Récapitulatif affiché au client après l'envoi : objets, volume, box recommandées et estimation.
/** @var \App\Modele\Devis $quote */
$recommendation = $quote->getRecommendation();
?>
<p>
    Merci <?= e($quote->getFirstName()) ?> <?= e($quote->getLastName()) ?>, votre demande a bien été enregistrée
    le <?= $quote->getCreatedAt()->format('d/m/Y à H:i') ?>.
    Nous vous répondrons à <?= e($quote->getEmail()) ?> ou au <?= e($quote->getPhone()) ?>.
</p>
<p>
    Début du stockage : <?= $quote->getStartDate()->format('d/m/Y') ?>,
    pour <?= $quote->getDurationMonths() ?> mois environ.
</p>

<table>
    <thead>
        <tr><th>Pièce</th><th>Objet</th><th>Quantité</th><th>Volume</th></tr>
    </thead>
    <tbody>
        <?php foreach ($quote->getLines() as $line): ?>
            <tr>
                <td><?= e($line->getItem()->getRoom()) ?></td>
                <td><?= e($line->getItem()->getName()) ?></td>
                <td><?= $line->getQuantity() ?></td>
                <td><?= volume($line->calculateVolume()) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr><th colspan="3">Volume des objets</th><td><?= volume($quote->calculateRawVolume()) ?></td></tr>
        <tr>
            <th colspan="3">Volume à prévoir (× <?= number_format($quote->getCoefficient(), 2, ',', '') ?>)</th>
            <td><?= volume($quote->calculateTotalVolume()) ?></td>
        </tr>
    </tfoot>
</table>

<?php if ($recommendation === null || $recommendation->isDirectContact()): ?>
    <p>Votre volume dépasse ce que deux box peuvent contenir : notre équipe vous contactera directement.</p>
<?php else: ?>
    <p>Box recommandée :</p>
    <ul>
        <?php foreach ($recommendation->group() as $group): ?>
            <li>
                <?= $group['quantity'] ?> × <?= e($group['box']->getName()) ?>
                à <?= price($group['box']->getMonthlyPrice()) ?>/mois
            </li>
        <?php endforeach; ?>
    </ul>
    <p>
        Soit <?= price($recommendation->calculateMonthlyPrice()) ?>/mois,
        environ <?= price($quote->calculateEstimatedCost()) ?> pour <?= $quote->getDurationMonths() ?> mois.
    </p>
<?php endif; ?>

<p><a href="?page=configurateur">Faire une nouvelle estimation</a></p>
