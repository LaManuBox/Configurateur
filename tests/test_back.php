<?php

// Tests du back, sur une base en mémoire (la vraie base n'est pas touchée).

declare(strict_types=1);

use App\Controleur\ControleurConfigurateur;
use App\Controleur\ControleurDevis;
use App\Infrastructure\ConnexionBdd;
use App\Infrastructure\DepotBox;
use App\Infrastructure\DepotDevis;
use App\Infrastructure\DepotObjet;
use App\Securite\JetonCsrf;
use App\Service\ErreurValidation;
use App\Service\ServiceConfigurateur;
use App\Views\Vue;

$root = dirname(__DIR__);
require $root . '/src/autoload.php';

session_start(); // avant tout affichage, sinon PHP refuse de démarrer la session

ConnexionBdd::setPath(':memory:');
$pdo = ConnexionBdd::getConnection();
$pdo->exec(file_get_contents($root . '/base.sql'));

$passed = 0;
$failures = 0;

function verify(string $name, bool $condition): void
{
    global $passed, $failures;
    if ($condition) {
        $passed++;
        echo "  OK    $name\n";
    } else {
        $failures++;
        echo "  ECHEC $name\n";
    }
}

function assertRejected(string $name, callable $call, string $expectedText): void
{
    try {
        $call();
        verify("$name (aurait dû être refusé)", false);
    } catch (ErreurValidation $error) {
        verify($name, str_contains($error->getMessage(), $expectedText));
    }
}

function countQuotes(): int
{
    return (int) ConnexionBdd::getConnection()->query('SELECT COUNT(*) FROM devis')->fetchColumn();
}

/** @return string[] noms des box recommandées, ex. ['Box 9 m³', 'Box 20 m³'] */
function boxNames(\App\Modele\Recommandation $recommendation): array
{
    return array_map(fn ($box) => $box->getName(), $recommendation->getBoxes());
}

echo "Dépôts\n";
$boxes = (new DepotBox())->findAll();
verify('3 box, de la plus petite à la plus grande', array_map(fn ($b) => $b->getVolume(), $boxes) === [9.0, 15.0, 20.0]);
$rooms = (new DepotObjet())->findByRoom();
verify('objets classés par pièce, dans l\'ordre', array_keys($rooms) === ['Salon', 'Chambre', 'Cuisine', 'Bureau', 'Salle de bain et linge', 'Cartons']);
verify('21 objets', count((new DepotObjet())->findAll()) === 21);
$sofa = (new DepotObjet())->findById(1);
verify('volume du canapé = 2,10 × 0,90 × 0,85 = 1,6065 m³', $sofa !== null && abs($sofa->calculateVolume() - 1.6065) < 1e-9);
verify('findById(999) renvoie null', (new DepotObjet())->findById(999) === null);

$testQuote = (new DepotDevis())->findById(1);
verify('devis de test relu avec ses 4 lignes', $testQuote !== null && count($testQuote->getLines()) === 4);
verify('volume brut du devis de test = 4,05 m³', $testQuote?->calculateRawVolume() === 4.05);
verify('volume total = 4,0536 × 1,25 = 5,07 m³', $testQuote?->calculateTotalVolume() === 5.07);
verify('box relue : Box 9 m³ à 69 €', $testQuote?->getRecommendation()?->calculateMonthlyPrice() === 69.0);
verify('coût estimé = 69 € × 6 mois = 414 €', $testQuote?->calculateEstimatedCost() === 414.0);

echo "\nRecommandation\n";
$service = new ServiceConfigurateur(coefficient: 1.25);
verify('5,13 m³ -> Box 9 m³', boxNames($service->recommend(5.13)) === ['Box 9 m³']);
verify('9 m³ pile -> Box 9 m³', boxNames($service->recommend(9.0)) === ['Box 9 m³']);
verify('9,01 m³ -> Box 15 m³', boxNames($service->recommend(9.01)) === ['Box 15 m³']);
verify('20 m³ -> Box 20 m³', boxNames($service->recommend(20.0)) === ['Box 20 m³']);
verify('25 m³ -> deux box, la paire la moins chère (9 + 20)', boxNames($service->recommend(25.0)) === ['Box 9 m³', 'Box 20 m³']);
verify('35 m³ -> 15 + 20', boxNames($service->recommend(35.0)) === ['Box 15 m³', 'Box 20 m³']);
$forty = $service->recommend(40.0);
verify('40 m³ -> 2 × Box 20 m³', count($forty->group()) === 1 && $forty->group()[0]['quantity'] === 2);
verify('40,01 m³ -> contact direct', $service->recommend(40.01)->isDirectContact());
verify('sélection vide : volume 0, pas de contact direct', $service->estimate([])->getVolume() === 0.0 && !$service->estimate([])->isDirectContact());
verify('estimate : canapé + 10 cartons = 2,18 m³ × 1,25 = 2,73 m³', $service->estimate(['1' => '1', '19' => '10'])->getVolume() === 2.73);
verify('le coefficient vient de la configuration', (new ServiceConfigurateur())->getCoefficient() === (require $root . '/config/config.php')['coefficient_remplissage']);

echo "\nDemande de devis\n";
$client = [
    'nom' => 'Martin', 'prenom' => 'Alice', 'email' => 'alice@example.com', 'telephone' => '06 12 34 56 78',
    'date_debut' => date('Y-m-d', strtotime('+7 days')), 'duree_mois' => '3',
];

$quote = $service->createQuote(['8' => '10', '18' => '0'], $client);
$reloaded = (new DepotDevis())->findById((int) $quote->getId());
verify('devis valide enregistré (id 2)', $quote->getId() === 2);
verify('les quantités à 0 sont ignorées', $reloaded !== null && count($reloaded->getLines()) === 1);
verify('10 armoires = 12 m³ × 1,25 = 15 m³ -> Box 15 m³', $reloaded !== null && boxNames($reloaded->getRecommendation()) === ['Box 15 m³']);

$two = $service->createQuote(['8' => '20'], $client);
$reloaded2 = (new DepotDevis())->findById((int) $two->getId());
verify('20 armoires = 30 m³ -> 2 × Box 15 m³ enregistrées', $reloaded2 !== null && boxNames($reloaded2->getRecommendation()) === ['Box 15 m³', 'Box 15 m³']);

$large = $service->createQuote(['8' => '30'], $client);
$reloaded3 = (new DepotDevis())->findById((int) $large->getId());
verify('30 armoires = 45 m³ -> contact direct, demande quand même enregistrée', $reloaded3?->getRecommendation()?->isDirectContact() === true);

$before = countQuotes();
$items = ['1' => '1'];
assertRejected('nom vide', fn () => $service->createQuote($items, ['nom' => '  '] + $client), 'nom');
assertRejected('prénom vide', fn () => $service->createQuote($items, ['prenom' => ''] + $client), 'prénom');
assertRejected('e-mail invalide', fn () => $service->createQuote($items, ['email' => 'pas-un-email'] + $client), 'e-mail');
assertRejected('téléphone avec des lettres', fn () => $service->createQuote($items, ['telephone' => '06 AB 34 56 78'] + $client), 'téléphone');
assertRejected('téléphone trop court', fn () => $service->createQuote($items, ['telephone' => '0612'] + $client), 'téléphone');
assertRejected('date inexistante', fn () => $service->createQuote($items, ['date_debut' => '2027-02-30'] + $client), 'date de début valide');
assertRejected('date dans le passé', fn () => $service->createQuote($items, ['date_debut' => '2020-01-01'] + $client), 'entre aujourd');
assertRejected('date dans plus d\'un an', fn () => $service->createQuote($items, ['date_debut' => date('Y-m-d', strtotime('+2 years'))] + $client), 'entre aujourd');
assertRejected('durée de 0 mois', fn () => $service->createQuote($items, ['duree_mois' => '0'] + $client), 'durée');
assertRejected('durée de 37 mois', fn () => $service->createQuote($items, ['duree_mois' => '37'] + $client), 'durée');
assertRejected('aucun objet', fn () => $service->createQuote(['1' => '0'], $client), 'au moins un objet');
assertRejected('quantité négative', fn () => $service->createQuote(['1' => '-1'], $client), 'quantités');
assertRejected('quantité non numérique', fn () => $service->createQuote(['1' => 'abc'], $client), 'quantités');
assertRejected('quantité sous forme de tableau', fn () => $service->createQuote(['1' => ['2']], $client), 'quantités');
assertRejected('objet inexistant', fn () => $service->createQuote(['999' => '1'], $client), 'n\'existe plus');
verify('aucune demande refusée n\'a été enregistrée', countQuotes() === $before);

$trap = $service->createQuote($items, ['nom' => "Robert'); DROP TABLE devis;--"] + $client);
verify('injection SQL stockée comme simple texte', (new DepotDevis())->findById((int) $trap->getId())?->getLastName() === "Robert'); DROP TABLE devis;--");

$pdo->exec('DELETE FROM devis WHERE id = 1');
$remaining = (int) $pdo->query('SELECT (SELECT COUNT(*) FROM ligne_devis WHERE devis_id = 1) + (SELECT COUNT(*) FROM devis_box WHERE devis_id = 1)')->fetchColumn();
verify('supprimer un devis supprime ses lignes et ses box', $remaining === 0);

echo "\nCalcul en direct (?page=calcul)\n";
$view = new Vue($root . '/templates');
$callCalculation = function (array $items) use ($view, $service): ?array {
    $_GET = ['page' => 'calcul', 'objets' => $items];
    // En ligne de commande, les en-têtes HTTP ne peuvent plus être envoyés : on masque ces avertissements.
    $level = error_reporting(E_ALL & ~E_WARNING);
    ob_start();
    (new ControleurConfigurateur($view, $service))->calculate();
    $json = json_decode((string) ob_get_clean(), true);
    error_reporting($level);
    return $json;
};
$json = $callCalculation(['1' => '1', '19' => '10']);
verify('JSON : volume 2,73 et Box 9 m³ à 69 €', $json !== null && $json['volume'] === 2.73 && $json['box'][0]['nom'] === 'Box 9 m³' && $json['prix_mensuel'] === 69);
$json = $callCalculation(['8' => '30']);
verify('JSON : contact direct au-delà de deux box', $json['contact_direct'] === true && $json['box'] === []);
$json = $callCalculation(['1' => 'abc']);
verify('JSON : quantité invalide -> message d\'erreur', isset($json['errors'][0]));

echo "\nJeton CSRF\n";
$token = JetonCsrf::generate();
verify('jeton de 64 caractères', strlen($token) === 64);
verify('le même jeton est renvoyé pendant la session', JetonCsrf::generate() === $token);
verify('jeton correct accepté', JetonCsrf::verify($token));
verify('jeton faux refusé', !JetonCsrf::verify(str_repeat('a', 64)));
verify('jeton absent refusé', !JetonCsrf::verify(null));

echo "\nVue\n";
// Exécute une méthode du contrôleur et renvoie le HTML produit.
$page = function (callable $call): string {
    $level = error_reporting(E_ALL & ~E_WARNING); // en-têtes HTTP impossibles en ligne de commande
    ob_start();
    $call();
    $html = (string) ob_get_clean();
    error_reporting($level);
    return $html;
};
$controller = new ControleurConfigurateur($view, $service);

$html = $page(fn () => $controller->show(['<script>alert(1)</script>'], ['nom' => '"><b>x</b>']));
verify('la page contient le formulaire et le jeton', str_contains($html, 'name="jeton" value="' . $token . '"'));
verify('la page liste les 21 objets dans 6 pièces', substr_count($html, 'class="objet"') === 21 && substr_count($html, 'class="piece"') === 6);
verify('chaque objet porte son volume', str_contains($html, 'data-volume="1.6065"'));
verify('sans objet : 0 objet et pas de box', str_contains($html, '0 objet ·') && str_contains($html, 'Ajoutez des objets'));
verify('les messages sont échappés (pas de XSS)', !str_contains($html, '<script>alert') && str_contains($html, '&lt;script&gt;'));
verify('la saisie est échappée', !str_contains($html, '"><b>x</b>'));
verify('sans objet : pas de bouton « Réserver mon box »', !str_contains($html, '?page=reservation'));
verify('le configurateur ne demande pas les coordonnées', !str_contains($html, 'name="prenom"'));
verify('« Objet sur mesure » ne bloque pas l\'envoi du formulaire', !preg_match('/name="(Votre objet|Longueur|Largeur|Hauteur|Quantité)"[^>]*required/u', $html));

echo "\nBoutons + / − / × sans JavaScript (POST ?page=configurateur)\n";
$click = function (string $action, array $items) use ($page, $controller): string {
    $_POST = ['action' => $action, 'objets' => $items, 'nom' => 'Martin'];
    return $page(fn () => $controller->recalculate());
};
$html = $click('ajouter-1', ['1' => '1']);
verify('+ : le canapé passe de 1 à 2', str_contains($html, 'name="objets[1]" value="2"'));
verify('+ : volume et box recalculés (2 canapés = 4,02 m³ -> Box 9 m³)', str_contains($html, '4,02 m³ à ranger') && str_contains($html, 'Box 9 m³'));
verify('+ : les coordonnées déjà tapées sont gardées', str_contains($html, '<input type="hidden" name="nom" value="Martin">'));
verify('« Réserver mon box » mène à la page de devis', str_contains($html, 'formaction="?page=reservation" formnovalidate>Réserver mon box</button>'));
$html = $click('retirer-1', ['1' => '1']);
verify('− : le canapé passe de 1 à 0 et sort de la liste', !str_contains($html, 'name="objets[1]"') && !str_contains($html, 'Supprimer : Canapé'));
verify('− à 0 : la quantité ne devient pas négative', !str_contains($html, 'name="objets[2]"') && !str_contains($click('retirer-2', []), 'value="-1"'));
$html = $click('supprimer-4', ['4' => '13', '1' => '1']);
verify('× : le meuble TV est retiré, le canapé reste', !str_contains($html, 'name="objets[4]"') && str_contains($html, 'name="objets[1]" value="1"'));
$html = $click('effacer', ['4' => '13', '1' => '1']);
verify('Tout effacer : plus aucun objet', !str_contains($html, 'name="objets[') && str_contains($html, '0 objet'));
$html = $click('ajouter-4', ['4' => '29']);
verify('30 meubles TV = 13,50 m³ -> Box 15 m³, rempli à 90 %', str_contains($html, '13,50 m³ à ranger') && str_contains($html, 'rempli à 90 %'));
verify('« Pourquoi pas plus petit ? » cite la Box 9 m³', str_contains($html, 'La Box 9 m³ ne suffit pas'));
$html = $click('ajouter-1', ['1' => 'abc', '999' => '3']);
verify('quantité trafiquée ignorée', str_contains($html, 'name="objets[1]" value="1"'));
verify('objet inexistant retiré sans plantage', !str_contains($html, 'objets[999]'));

echo "\nPage « Votre demande de devis » (POST ?page=reservation, puis ?page=devis)\n";
$devisController = new ControleurDevis($view, $service);
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['objets' => ['1' => '2', '19' => '10', '999' => '1', '2' => 'abc'], 'jeton' => $token, 'nom' => 'Martin'];
$html = $page(fn () => $devisController->reserve());
verify('« Réserver mon box » affiche la page « Votre demande de devis »', str_contains($html, '<h1>Votre demande de devis</h1>'));
verify('la sélection suit en champs cachés, sans les objets invalides', str_contains($html, 'name="objets[1]" value="2"')
    && str_contains($html, 'name="objets[19]" value="10"') && !str_contains($html, 'objets[999]') && !str_contains($html, 'objets[2]'));
verify('rappel des objets et de la box recommandée', str_contains($html, 'Canapé') && str_contains($html, 'Box 9 m³'));
$devisFields = ['nom', 'prenom', 'email', 'telephone', 'date_debut', 'duree_mois'];
verify('la page demande chaque coordonnée une seule fois', array_filter(
    $devisFields,
    fn (string $field): bool => substr_count($html, 'name="' . $field . '"') !== 1
) === []);
verify('les coordonnées déjà tapées sont réaffichées', str_contains($html, 'name="nom" maxlength="100" required value="Martin"'));
verify('la demande part vers ?page=devis avec le jeton', str_contains($html, 'action="?page=devis#coordonnees"') && str_contains($html, 'name="jeton" value="' . $token . '"'));
verify('« Modifier ma sélection » ramène au configurateur', str_contains($html, 'formaction="?page=configurateur#resultat" formnovalidate>Modifier ma sélection'));

$_POST = ['objets' => ['1' => '0'], 'nom' => 'Martin'];
$html = $page(fn () => $devisController->reserve());
verify('sans objet : retour au configurateur avec un message', str_contains($html, 'Ajoutez au moins un objet avant de réserver')
    && substr_count($html, 'class="objet"') === 21);

$before = countQuotes();
$_POST = ['objets' => ['1' => '1'], 'jeton' => $token, 'email' => 'pas-un-email'] + $client;
$html = $page(fn () => $devisController->submit());
verify('demande refusée : la page de devis revient avec le message et la saisie', str_contains($html, '<h1>Votre demande de devis</h1>')
    && str_contains($html, 'Indiquez une adresse e-mail valide') && str_contains($html, 'name="objets[1]" value="1"')
    && str_contains($html, 'value="pas-un-email"'));
verify('demande refusée : rien n\'est enregistré', countQuotes() === $before);

$html = $view->render('recapitulatif', ['title' => 'Récap', 'quote' => $reloaded]);
verify('le récapitulatif affiche le volume, la box et le prix', str_contains($html, '15,00 m³') && str_contains($html, 'Box 15 m³') && str_contains($html, '297,00 €'));
$html = $view->render('recapitulatif', ['title' => 'Récap', 'quote' => $reloaded3]);
verify('le récapitulatif annonce le contact direct', str_contains($html, 'contactera directement'));
try {
    $view->render('../config/config');
    verify('nom de gabarit « ../ » refusé', false);
} catch (\InvalidArgumentException) {
    verify('nom de gabarit « ../ » refusé', true);
}

echo "\n$passed réussi(s), $failures échec(s)\n";
exit($failures === 0 ? 0 : 1);
