<?php
session_start();

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'preleveur'])) {
    header('Location: login.php');
    exit();
}

include_once 'config.php';

$db = new PDO(
        'mysql:host=' . Config::HOST . ';dbname=' . Config::DBNAME . ';charset=utf8mb4',
        Config::USER,
        Config::PASSWORD
);

$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$message = '';
$erreur = '';

$collectes = $db->query("SELECT id_collecte, date_collecte FROM Collecte_des_donnes ORDER BY id_collecte DESC")->fetchAll(PDO::FETCH_ASSOC);
$especes = $db->query("SELECT id_espece, nom_espece FROM Espece ORDER BY nom_espece")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_POST['enregistrer'])) {
    try {
        $idCollecte = (int) $_POST['id_collecte'];
        $nom = trim($_POST['nom_zone']);

        if ($idCollecte <= 0 || $nom === '' || strlen($nom) > 30) {
            throw new Exception("Vérifie la collecte et le nom de la zone.");
        }

        $req = $db->prepare("SELECT id_collecte FROM Collecte_des_donnes WHERE id_collecte = ?");
        $req->execute([$idCollecte]);

        if (!$req->fetch()) {
            throw new Exception("Cette collecte n'existe pas.");
        }

        // Récupérer les quatre points GPS
        $points = [];

        for ($i = 1; $i <= 4; $i++) {
            $lat = trim(str_replace(',', '.', $_POST['latitude'][$i] ?? ''));
            $lon = trim(str_replace(',', '.', $_POST['longitude'][$i] ?? ''));

            if ($lat === '' || $lon === '' || !is_numeric($lat) || !is_numeric($lon)) {
                throw new Exception("Le point GPS $i est incomplet ou incorrect.");
            }

            $lat = (float)$lat;
            $lon = (float)$lon;

            if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                throw new Exception("Les coordonnées du point GPS $i sont hors limites.");
            }

            $points[] = [$lat, $lon];
        }

        // Convertir les coordonnées en mètres
        $rayon = 6371000;
        $latMoy = deg2rad(array_sum(array_column($points, 0)) / 4);
        $xy = [];

        foreach ($points as $p) {
            $xy[] = [
                    $rayon * deg2rad($p[1]) * cos($latMoy),
                    $rayon * deg2rad($p[0])
            ];
        }

        // Vérifier que les côtés ne se croisent pas
        $orientation = function($a, $b, $c) {
            return ($b[0]-$a[0])*($c[1]-$a[1]) - ($b[1]-$a[1])*($c[0]-$a[0]);
        };

        $croisement = function($a, $b, $c, $d) use ($orientation) {
            return $orientation($a,$b,$c) * $orientation($a,$b,$d) < 0
                    && $orientation($c,$d,$a) * $orientation($c,$d,$b) < 0;
        };

        if ($croisement($xy[0],$xy[1],$xy[2],$xy[3]) ||
                $croisement($xy[1],$xy[2],$xy[3],$xy[0])) {
            throw new Exception("Les points GPS forment une zone croisée.");
        }

        // Calculer la superficie
        $surface = 0;

        for ($i = 0; $i < 4; $i++) {
            $j = ($i + 1) % 4;
            $surface += $xy[$i][0] * $xy[$j][1] - $xy[$j][0] * $xy[$i][1];
        }

        $surface = abs($surface) / 2;

        if ($surface <= 0.01) {
            throw new Exception("La superficie est incorrecte.");
        }

        $db->beginTransaction();

        // Enregistrer la zone
        $req = $db->prepare("INSERT INTO `zone` (nom_zone, surface_m2, id_collecte) VALUES (?, ?, ?)");
        $req->execute([$nom, $surface, $idCollecte]);

        $idZone = $db->lastInsertId();

        // Enregistrer les quatre sommets GPS
        $req = $db->prepare("INSERT INTO sommet (id_zone, rang, latitude, longitude) VALUES (?, ?, ?, ?)");

        foreach ($points as $i => $p) {
            $req->execute([$idZone, $i + 1, $p[0], $p[1]]);
        }

        // Enregistrer les comptages des espèces
        $req = $db->prepare("INSERT INTO Comptage_zone (id_zone, id_espece, nombre_individus) VALUES (?, ?, ?)");

        foreach ($especes as $e) {
            $nombre = $_POST['nombre'][$e['id_espece']] ?? '0';

            if (filter_var($nombre, FILTER_VALIDATE_INT) === false || $nombre < 0) {
                throw new Exception("Un nombre d'individus est incorrect.");
            }

            if ($nombre > 0) {
                $req->execute([$idZone, $e['id_espece'], $nombre]);
            }
        }

        $db->commit();
        $message = "Zone enregistrée avec succès ! Superficie : " . round($surface, 2) . " m².";

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $erreur = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comptage des zones - IFROCEAN</title>
    <link rel="stylesheet" href="Css/style.css">
</head>

<body>

<div class="connexion">

    <h1>IFROCEAN</h1>
    <p class="sous-titre">Enregistrement des zones et des espèces</p>

    <?php if ($message != '') { ?>
        <p style="color: green;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php } ?>

    <?php if ($erreur != '') { ?>
        <p style="color: red;">
            <?= htmlspecialchars($erreur) ?>
        </p>
    <?php } ?>

    <form method="POST">

        <h2>Choisir une collecte</h2>

        <select name="id_collecte" required>
            <option value="">Sélectionner une collecte</option>

            <?php foreach ($collectes as $c): ?>
                <option value="<?= $c['id_collecte'] ?>">
                    Collecte <?= $c['id_collecte'] ?> -
                    <?= htmlspecialchars($c['date_collecte']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <h2>Nom de la zone</h2>

        <input type="text" name="nom_zone" maxlength="30" required>

        <h2>Coordonnées GPS</h2>

        <?php foreach (['A', 'B', 'C', 'D'] as $i => $lettre): ?>

            <h3>Point <?= $lettre ?></h3>

            <label>Latitude :</label>
            <input type="number" step="any" name="latitude[<?= $i+1 ?>]" required>

            <label>Longitude :</label>
            <input type="number" step="any" name="longitude[<?= $i+1 ?>]" required>

        <?php endforeach; ?>

        <h2>Comptage des espèces</h2>

        <?php foreach ($especes as $e): ?>

            <label><?= htmlspecialchars($e['nom_espece']) ?></label>

            <input type="number"
                   name="nombre[<?= $e['id_espece'] ?>]"
                   min="0"
                   value="0">

        <?php endforeach; ?>

        <button type="submit" name="enregistrer">
            Enregistrer la zone
        </button>

    </form>

    <p><a href="dashboard.php">← Retour au tableau de bord</a></p>

</div>

</body>
</html>