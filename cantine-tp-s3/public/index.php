<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');
Flight::set('flight.debug', true);

function renderAccueil($message, $type, $saisie, $pdo)
{
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,        // texte affiché en haut de page
        'type' => $type,       // 'succes' ou 'erreur'
        'saisie' => $saisie,           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    renderAccueil(null, 'succes', [], $pdo);
});

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    $val = Flight::request()->data->getData();
    $client = $val['client'] ?? '';
    $menu = $val['menu'] ?? '';
    $couverts = $val['couverts'] ?? '';
    $date_debut = $val['date_debut'] ?? '';
    $date_fin = $val['date_fin'] ?? '';
    $date_jour = $val['date_jour'] ?? '';

    $client = trim($client);
    $clientLength = strlen($client);
    $clientValide = $clientLength >= 1 && $clientLength <= 40;

    if (!$clientValide) {
        renderAccueil('Le nom du client doit contenir entre 1 et 40 caractères.', 'erreur', $val, $pdo);
        return;
    }

    if ($couverts < 1 || $couverts > 50) {
        renderAccueil('Le nombre de couverts doit être compris entre 1 et 50.', 'erreur', $val, $pdo);
        return;
    }


    $stmt = $pdo->prepare('SELECT code FROM menus WHERE code = :code');
    $stmt->execute([':code' => $menu]);
    $prix = $stmt->fetchColumn();
    if ($prix === false) {
        renderAccueil('Le menu sélectionné est invalide.', 'erreur', $val, $pdo);
        return;
    }


    $dDebut= DateTime::createFromFormat('!Y-m-d', $date_debut);
    $dFin= DateTime::createFromFormat('!Y-m-d', $date_fin);
    $dJour = DateTime::createFromFormat('!Y-m-d', $date_jour);

    $date_debutValide = $dDebut!== false && $dDebut->format('Y-m-d') === $date_debut;
    $date_finValide = $dFin!== false && $dFin->format('Y-m-d') === $date_fin;

    if (!$date_debutValide || !$date_finValide) {
        renderAccueil('Les dates de début et de fin doivent être au format YYYY-MM-DD.', 'erreur', $val, $pdo);
        return;
    }

    if ($dDebut> $dFin) {
        renderAccueil('La date de début doit être antérieure ou égale à la date de fin.', 'erreur', $val, $pdo);
        return;
    }
    if($dDebut == $dFin){
        renderAccueil('Une resevation de meme jours.', 'erreur', $val, $pdo);
        return;
    }
    
    $dDebut->modify('+5 day');   
    if ($dDebut> $dFin) {
        renderAccueil('La réservation doit durer au moins 5 jours.', 'erreur', $val, $pdo);
        return;
    }
    $dDebut->modify('-5 day');
    $dJour->modify('+2 day');
    if ($dJour>$dDebut) {
        renderAccueil('La réservation doit commencer dans au moins 2 jours après la date du jours pour qu\'on puisse se préparer.', 'erreur', $val, $pdo);
        return;
    }



    $stmt = $pdo->prepare('INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation, remboursement, date_annulation) VALUES (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation, :remboursement, :date_annulation)');
    $stmt->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':date_debut' => $date_debut,
        ':date_fin' => $date_fin,
        ':montant' => 0,
        ':statut' => 'confirmee',
        ':date_reservation' => $date_jour,
        ':remboursement' => 0,
        ':date_annulation' => null,
    ]);

    renderAccueil('Réservation effectuée avec succès ! Prix : 0', 'succes', [], $pdo);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
