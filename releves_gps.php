<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Vérifier que l'utilisateur est un préleveur
if ($_SESSION['user']['role'] != 'preleveur') {
    header("Location: dashboard.php");
    exit();
}

include_once "config.php";

// Connexion à la base de données
$db = new PDO(
        'mysql:host=' . Config::HOST . ';dbname=' . Config::DBNAME . ';charset=utf8mb4',
        Config::USER,
        Config::PASSWORD
);

// Récupérer les plages et les études
$plages = $db->query('SELECT * FROM Plage')->fetchAll();
$etudes = $db->query('SELECT * FROM Etudes')->fetchAll();

$message = '';

// Enregistrer la collecte et la zone
if (isset($_POST['envoyer'])) {

    try {

        $db->beginTransaction();

        $date = $_POST['date_collecte'];
        $plage = $_POST['id_plage'];
        $etude = $_POST['id_etude'];
        $personnes = $_POST['nombre_personnes'];
        $nomZone = trim($_POST['nom_zone']);

        // Récupérer les quatre points GPS
        $points = [];

        for ($i = 1; $i <= 4; $i++) {
            $points[$i] = [
                    'latitude' => $_POST['latitude'.$i],
                    'longitude' => $_POST['longitude'.$i]
            ];
        }

        // Enregistrer la collecte
        $req = $db->prepare(
                'INSERT INTO Collecte_des_donnes
            (date_collecte, id_plage, id_etude, nombre_personnes)
            VALUES (?, ?, ?, ?)'
        );

        $req->execute([$date, $plage, $etude, $personnes]);

        $idCollecte = $db->lastInsertId();

        // Calculer la superficie de la zone
        $latitudeMoyenne = 0;

        foreach ($points as $point) {
            $latitudeMoyenne += $point['latitude'];
        }

        $latitudeMoyenne /= 4;

        $x = [];
        $y = [];

        foreach ($points as $point) {
            $x[] = $point['longitude'] * 111320 * cos(deg2rad($latitudeMoyenne));
            $y[] = $point['latitude'] * 110540;
        }

        $surface = 0;

        for ($i = 0; $i < 4; $i++) {
            $j = ($i + 1) % 4;
            $surface += ($x[$i] * $y[$j]) - ($x[$j] * $y[$i]);
        }

        $surface = abs($surface) / 2;

        // Enregistrer la zone
        $req = $db->prepare(
                'INSERT INTO zone (nom_zone, surface_m2, id_collecte)
            VALUES (?, ?, ?)'
        );

        $req->execute([$nomZone, $surface, $idCollecte]);

        $idZone = $db->lastInsertId();

        // Enregistrer les quatre points GPS
        $req = $db->prepare(
                'INSERT INTO sommet (id_zone, rang, latitude, longitude)
            VALUES (?, ?, ?, ?)'
        );

        foreach ($points as $rang => $point) {
            $req->execute([
                    $idZone,
                    $rang,
                    $point['latitude'],
                    $point['longitude']
            ]);
        }

        $db->commit();

        $message = "Le relevé GPS et la zone ont bien été enregistrés.";

    } catch (Exception $e) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $message = "Erreur lors de l'enregistrement.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relevés GPS - IFROCEAN</title>

    <link rel="stylesheet" href="Css/style.css">
</head>

<body>

<div class="connexion">

    <h1>IFROCEAN</h1>
    <p class="sous-titre">Saisie des relevés GPS</p>

    <?php if ($message != '') { ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <form method="POST">

        <label>Date de collecte :</label>
        <input type="date" name="date_collecte" required>

        <label>Plage :</label>
        <select name="id_plage" required>
            <option value="">Choisir une plage</option>

            <?php foreach ($plages as $plage) { ?>
                <option value="<?= $plage['id_plage'] ?>">
                    <?= htmlspecialchars($plage['nom_plage']) ?>
                </option>
            <?php } ?>

        </select>

        <label>Étude :</label>
        <select name="id_etude" required>
            <option value="">Choisir une étude</option>

            <?php foreach ($etudes as $etude) { ?>
                <option value="<?= $etude['id_etude'] ?>">
                    <?= htmlspecialchars($etude['nom_etude']) ?>
                </option>
            <?php } ?>

        </select>

        <label>Nombre de personnes :</label>
        <input type="number" name="nombre_personnes" min="1" required>

        <label>Nom de la zone :</label>
        <input type="text" name="nom_zone" required>

        <h2>Coordonnées GPS</h2>

        <?php for ($i = 1; $i <= 4; $i++) { ?>

            <h3>Point <?= $i ?></h3>

            <label>Latitude :</label>
            <input type="number" step="any" name="latitude<?= $i ?>" required>

            <label>Longitude :</label>
            <input type="number" step="any" name="longitude<?= $i ?>" required>

        <?php } ?>

        <button type="submit" name="envoyer">Enregistrer</button>

    </form>

    <p><a href="dashboard.php">← Retour au tableau de bord</a></p>

</div>

</body>
</html>