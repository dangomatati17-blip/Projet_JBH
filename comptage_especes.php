<?php
session_start();

// Vérifier que l'utilisateur est un préleveur
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'preleveur') {
    header("Location: login.php");
    exit();
}

include_once "config.php";

// Connexion à la base de données
$db = new PDO(
        'mysql:host=' . Config::HOST . ';dbname=' . Config::DBNAME . ';charset=utf8mb4',
        Config::USER,
        Config::PASSWORD
);

// Récupérer les collectes
$req = $db->prepare('SELECT * FROM Collecte_des_donnes');
$req->execute();
$collectes = $req->fetchAll();

// Récupérer les espèces
$req = $db->prepare('SELECT * FROM Espece');
$req->execute();
$especes = $req->fetchAll();

$message = '';

// Enregistrer le comptage
if (isset($_POST['envoyer'])) {

    $req = $db->prepare(
            'INSERT INTO Comptage_espece
        (id_collecte, id_espece, nombre_individus)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
        nombre_individus = VALUES(nombre_individus)'
    );

    $req->execute([
            $_POST['id_collecte'],
            $_POST['id_espece'],
            $_POST['nombre_individus']
    ]);

    $message = "Comptage enregistré !";
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comptage des espèces - IFROCEAN</title>
    <link rel="stylesheet" href="Css/style.css">
</head>

<body>

<div class="connexion">

    <h1>IFROCEAN</h1>
    <p class="sous-titre">Comptage des espèces</p>

    <?php if ($message != '') { ?>
        <p style="color: green;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php } ?>

    <form method="POST">

        <label>Choisir une collecte :</label>

        <select name="id_collecte" required>
            <option value="">Choisir une collecte</option>

            <?php foreach ($collectes as $collecte) { ?>
                <option value="<?= $collecte['id_collecte'] ?>">
                    Collecte n° <?= $collecte['id_collecte'] ?>
                </option>
            <?php } ?>

        </select>

        <label>Choisir une espèce :</label>

        <select name="id_espece" required>
            <option value="">Choisir une espèce</option>

            <?php foreach ($especes as $espece) { ?>
                <option value="<?= $espece['id_espece'] ?>">
                    <?= htmlspecialchars($espece['nom_espece']) ?>
                </option>
            <?php } ?>

        </select>

        <label>Nombre d'individus :</label>

        <input type="number" name="nombre_individus" min="0" required>

        <button type="submit" name="envoyer">
            Enregistrer
        </button>

    </form>

    <p><a href="dashboard.php">← Retour au tableau de bord</a></p>

</div>

</body>
</html>