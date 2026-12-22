<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

include_once "config.php";

$db = new PDO(
        'mysql:host=' . Config::HOST . ';dbname=' . Config::DBNAME . ';charset=utf8mb4',
        Config::USER,
        Config::PASSWORD
);

$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Statistiques générales
$totalCollectes = $db->query(
        "SELECT COUNT(*) FROM Collecte_des_donnes"
)->fetchColumn();

$totalIndividus = $db->query(
        "SELECT COALESCE(SUM(nombre_individus), 0) FROM Comptage_zone"
)->fetchColumn();

// Surfaces totales par plage
$surfaces = $db->query("
    SELECT c.id_plage, SUM(z.surface_m2) AS surface
    FROM Collecte_des_donnes c
    JOIN zone z ON z.id_collecte = c.id_collecte
    GROUP BY c.id_plage
")->fetchAll(PDO::FETCH_KEY_PAIR);

// Résultats par plage et par espèce
$req = $db->query("
    SELECT p.id_plage, p.nom_plage, p.superficie_estran,
           e.nom_espece, SUM(cz.nombre_individus) AS individus
    FROM Plage p
    JOIN Collecte_des_donnes c ON c.id_plage = p.id_plage
    JOIN zone z ON z.id_collecte = c.id_collecte
    JOIN Comptage_zone cz ON cz.id_zone = z.id_zone
    JOIN Espece e ON e.id_espece = cz.id_espece
    GROUP BY p.id_plage, p.nom_plage, p.superficie_estran, e.id_espece
    ORDER BY p.nom_plage, e.nom_espece
");

$plages = [];

foreach ($req->fetchAll(PDO::FETCH_ASSOC) as $r) {

    $id = $r['id_plage'];
    $surface = (float) ($surfaces[$id] ?? 0);

    $densite = $surface > 0 ? $r['individus'] / $surface : 0;
    $population = $densite * $r['superficie_estran'];

    if (!isset($plages[$id])) {
        $plages[$id] = [
                'nom' => $r['nom_plage'],
                'especes' => [],
                'population' => 0
        ];
    }

    $plages[$id]['especes'][] = [
            'nom' => $r['nom_espece'],
            'individus' => $r['individus'],
            'densite' => $densite,
            'population' => $population
    ];

    $plages[$id]['population'] += $population;
}

// Surfaces échantillonnées par étude et par plage
$req = $db->query("
    SELECT c.id_etude, c.id_plage, SUM(z.surface_m2) AS surface
    FROM Collecte_des_donnes c
    JOIN zone z ON z.id_collecte = c.id_collecte
    GROUP BY c.id_etude, c.id_plage
");

$surfacesEtude = [];

foreach ($req->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $surfacesEtude[$r['id_etude']][$r['id_plage']] = $r['surface'];
}

// Bilan par étude et par espèce
$req = $db->query("
    SELECT e.id_etude, e.nom_etude,
           p.id_plage, p.superficie_estran,
           es.id_espece, es.nom_espece,
           SUM(cz.nombre_individus) AS individus
    FROM Etudes e
    JOIN Collecte_des_donnes c ON c.id_etude = e.id_etude
    JOIN Plage p ON p.id_plage = c.id_plage
    JOIN zone z ON z.id_collecte = c.id_collecte
    JOIN Comptage_zone cz ON cz.id_zone = z.id_zone
    JOIN Espece es ON es.id_espece = cz.id_espece
    GROUP BY e.id_etude, e.nom_etude, p.id_plage,
             p.superficie_estran, es.id_espece, es.nom_espece
");

$etudes = [];

foreach ($req->fetchAll(PDO::FETCH_ASSOC) as $r) {

    $idEtude = $r['id_etude'];
    $idPlage = $r['id_plage'];

    $surface = (float) ($surfacesEtude[$idEtude][$idPlage] ?? 0);

    $densite = $surface > 0 ? $r['individus'] / $surface : 0;
    $population = $densite * $r['superficie_estran'];

    if (!isset($etudes[$idEtude])) {
        $etudes[$idEtude] = [
                'nom' => $r['nom_etude'],
                'especes' => [],
                'population' => 0,
                'individus' => 0,
                'surface' => 0
        ];
    }

    $idEspece = $r['id_espece'];

    if (!isset($etudes[$idEtude]['especes'][$idEspece])) {
        $etudes[$idEtude]['especes'][$idEspece] = [
                'nom' => $r['nom_espece'],
                'population' => 0
        ];
    }

    $etudes[$idEtude]['especes'][$idEspece]['population'] += $population;
    $etudes[$idEtude]['population'] += $population;
    $etudes[$idEtude]['individus'] += $r['individus'];
}

// Surface totale échantillonnée par étude
$req = $db->query("
    SELECT c.id_etude, SUM(z.surface_m2) AS surface
    FROM Collecte_des_donnes c
    JOIN zone z ON z.id_collecte = c.id_collecte
    GROUP BY c.id_etude
");

foreach ($req->fetchAll(PDO::FETCH_ASSOC) as $r) {
    if (isset($etudes[$r['id_etude']])) {
        $etudes[$r['id_etude']]['surface'] = $r['surface'];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - IFROCEAN</title>
    <link rel="stylesheet" href="Css/style.css">
</head>

<body>
<div class="connexion">

    <h1>IFROCEAN</h1>
    <p class="sous-titre">Statistiques du projet</p>

    <h2>Statistiques générales</h2>

    <form>
        <h3>Total des collectes</h3>
        <p><?= $totalCollectes ?></p>

        <h3>Total des individus comptés</h3>
        <p><?= $totalIndividus ?></p>
    </form>

    <h2>Résultats par plage</h2>

    <?php foreach ($plages as $plage): ?>

        <h3><?= htmlspecialchars($plage['nom']) ?></h3>
        <p>Nombre d'espèces : <?= count($plage['especes']) ?></p>

        <table>
            <tr>
                <th>Espèce</th>
                <th>Individus comptés</th>
                <th>Densité (individus/m²)</th>
                <th>Population estimée</th>
            </tr>

            <?php foreach ($plage['especes'] as $espece): ?>
                <tr>
                    <td><?= htmlspecialchars($espece['nom']) ?></td>
                    <td><?= $espece['individus'] ?></td>
                    <td><?= round($espece['densite'], 4) ?></td>
                    <td><?= round($espece['population']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <p>
            Population totale estimée :
            <?= round($plage['population']) ?> individus
        </p>

    <?php endforeach; ?>

    <h2>Bilan par étude</h2>

    <?php foreach ($etudes as $etude): ?>

        <h3><?= htmlspecialchars($etude['nom']) ?></h3>

        <p>Nombre d'espèces : <?= count($etude['especes']) ?></p>

        <table>
            <tr>
                <th>Espèce</th>
                <th>Population estimée</th>
            </tr>

            <?php foreach ($etude['especes'] as $espece): ?>
                <tr>
                    <td><?= htmlspecialchars($espece['nom']) ?></td>
                    <td><?= round($espece['population']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <p>
            Population totale estimée :
            <?= round($etude['population']) ?> individus
        </p>

        <p>
            Densité moyenne globale :
            <?= $etude['surface'] > 0
                    ? round($etude['individus'] / $etude['surface'], 4)
                    : 0 ?>
            ind/m²
        </p>

    <?php endforeach; ?>

    <p><a href="dashboard.php">← Retour au tableau de bord</a></p>

</div>
</body>
</html>