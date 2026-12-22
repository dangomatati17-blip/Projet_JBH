<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$utilisateur = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - IFROCEAN</title>

    <link rel="stylesheet" href="Css/style.css">
</head>

<body>

<div class="connexion">

    <h1>IFROCEAN</h1>
    <p class="sous-titre">Plateforme de suivi des relevés marins</p>

    <?php if ($utilisateur['role'] == 'admin') { ?>

        <h2>Espace administrateur</h2>

        <p>Bienvenue dans votre espace administrateur.</p>
        <p>Gérez les études, les plages et consultez les données collectées.</p>

        <form>
            <p><a href="gestion_etudes.php">Gestion des études</a></p>
            <p><a href="gestion_plages.php">Gestion des plages</a></p>
            <p><a href="statistiques.php">Statistiques</a></p>
            <p><a href="historique.php">Historique des collectes</a></p>
            <p><a href="comptage_zone.php">Comptage des zones</a></p>
            <p><a href="export_kml.php">Exporter les zones GPS (KML)</a></p>
        </form>

    <?php } elseif ($utilisateur['role'] == 'preleveur') { ?>

        <h2>Espace préleveur</h2>

        <p>Bienvenue dans votre espace préleveur.</p>
        <p>Enregistrez les relevés GPS et les comptages des espèces.</p>

        <form>
            <p><a href="releves_gps.php">Saisie des relevés GPS</a></p>
            <p><a href="comptage_especes.php">Saisie des comptages</a></p>
            <p><a href="comptage_zone.php">Saisie des comptages par zone</a></p>
            <p><a href="export_kml.php">Exporter les zones GPS (KML)</a></p>
        </form>

    <?php } ?>

    <button onclick="window.location.href='logout.php'">
        Se déconnecter
    </button>

</div>

</body>
</html>