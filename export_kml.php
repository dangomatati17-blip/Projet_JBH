<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

include_once 'config.php';

$db = new PDO(
    'mysql:host=' . Config::HOST . ';dbname=' . Config::DBNAME . ';charset=utf8',
    Config::USER,
    Config::PASSWORD
);

function xml($texte) {
    return htmlspecialchars($texte ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

// Télécharger le KML d'une plage
if (isset($_GET['id_etude'], $_GET['id_plage'])) {

    $id_etude = (int) $_GET['id_etude'];
    $id_plage = (int) $_GET['id_plage'];

    // Informations sur la plage
    $sql = "SELECT p.*
            FROM Plage p
            INNER JOIN Collecte_des_donnes c ON c.id_plage = p.id_plage
            WHERE c.id_etude = ? AND p.id_plage = ?
            LIMIT 1";

    $requete = $db->prepare($sql);
    $requete->execute([$id_etude, $id_plage]);
    $plage = $requete->fetch(PDO::FETCH_ASSOC);

    if (!$plage) {
        exit("Plage introuvable.");
    }

    // Récupérer les zones GPS
    $sql = "SELECT z.id_zone, z.nom_zone, z.surface_m2,
                   s.latitude, s.longitude, s.rang
            FROM zone z
            INNER JOIN Collecte_des_donnes c ON c.id_collecte = z.id_collecte
            INNER JOIN sommet s ON s.id_zone = z.id_zone
            WHERE c.id_etude = ? AND c.id_plage = ?
            ORDER BY z.id_zone, s.rang";

    $requete = $db->prepare($sql);
    $requete->execute([$id_etude, $id_plage]);
    $zones = $requete->fetchAll(PDO::FETCH_ASSOC);

    // Surface totale échantillonnée
    $sql = "SELECT COALESCE(SUM(z.surface_m2), 0)
            FROM zone z
            INNER JOIN Collecte_des_donnes c ON c.id_collecte = z.id_collecte
            WHERE c.id_etude = ? AND c.id_plage = ?";

    $requete = $db->prepare($sql);
    $requete->execute([$id_etude, $id_plage]);
    $surface_echantillonnee = (float) $requete->fetchColumn();

    // Comptage des espèces
    $sql = "SELECT e.nom_espece, e.nom_commun,
                   SUM(cz.nombre_individus) AS total
            FROM Comptage_zone cz
            INNER JOIN Espece e ON e.id_espece = cz.id_espece
            INNER JOIN zone z ON z.id_zone = cz.id_zone
            INNER JOIN Collecte_des_donnes c ON c.id_collecte = z.id_collecte
            WHERE c.id_etude = ? AND c.id_plage = ?
            GROUP BY e.id_espece, e.nom_espece, e.nom_commun";

    $requete = $db->prepare($sql);
    $requete->execute([$id_etude, $id_plage]);
    $especes = $requete->fetchAll(PDO::FETCH_ASSOC);

    $total_individus = 0;

    foreach ($especes as $espece) {
        $total_individus += (int) $espece['total'];
    }

    $nombre_especes = count($especes);

    $densite = 0;

    if ($surface_echantillonnee > 0) {
        $densite = $total_individus / $surface_echantillonnee;
    }

    $population_estimee = $densite * (float) $plage['superficie_estran'];

    // Création du fichier KML
    $kml = '<?xml version="1.0" encoding="UTF-8"?>';
    $kml .= '<kml xmlns="http://www.opengis.net/kml/2.2">';
    $kml .= '<Document>';

    $kml .= '<name>' . xml($plage['nom_plage']) . '</name>';

    // Résumé de la plage
    $kml .= '<Placemark>';
    $kml .= '<name>Résumé de la plage</name>';
    $kml .= '<description>';

    $kml .= 'Plage : ' . xml($plage['nom_plage']) . '<br/>';
    $kml .= 'Commune : ' . xml($plage['commune']) . '<br/>';
    $kml .= 'Département : ' . xml($plage['departement']) . '<br/>';
    $kml .= 'Superficie de l’estran : ' . xml($plage['superficie_estran']) . ' m²<br/>';
    $kml .= 'Surface échantillonnée : ' . $surface_echantillonnee . ' m²<br/>';
    $kml .= 'Nombre d’espèces : ' . $nombre_especes . '<br/>';
    $kml .= 'Nombre total d’individus : ' . $total_individus . '<br/>';
    $kml .= 'Densité moyenne : ' . round($densite, 4) . ' ind/m²<br/>';
    $kml .= 'Population estimée : ' . round($population_estimee);

    $kml .= '</description>';
    $kml .= '</Placemark>';

    // Détail des espèces
    $kml .= '<Folder><name>Espèces recensées</name>';

    foreach ($especes as $espece) {
        $kml .= '<Placemark>';
        $kml .= '<name>' . xml($espece['nom_espece']) . '</name>';
        $kml .= '<description>';
        $kml .= 'Nom commun : ' . xml($espece['nom_commun']) . '<br/>';
        $kml .= 'Nombre d’individus : ' . (int) $espece['total'];
        $kml .= '</description>';
        $kml .= '</Placemark>';
    }

    $kml .= '</Folder>';

    // Dessiner les zones GPS
    $id_zone = null;
    $coordonnees = '';
    $nom_zone = '';

    foreach ($zones as $point) {

        if ($id_zone !== null && $id_zone != $point['id_zone']) {

            $premier_point = explode(' ', trim($coordonnees))[0];

            $kml .= '<Placemark><name>' . xml($nom_zone) . '</name>';
            $kml .= '<description>Surface : ' . xml($surface_zone) . ' m²</description>';
            $kml .= '<Polygon><outerBoundaryIs><LinearRing><coordinates>';
            $kml .= $coordonnees . $premier_point;
            $kml .= '</coordinates></LinearRing></outerBoundaryIs></Polygon>';
            $kml .= '</Placemark>';

            $coordonnees = '';
        }

        $id_zone = $point['id_zone'];
        $nom_zone = $point['nom_zone'];
        $surface_zone = $point['surface_m2'];

        $coordonnees .= $point['longitude'] . ',' . $point['latitude'] . ',0 ';
    }

    // Dernière zone
    if ($id_zone !== null) {

        $premier_point = explode(' ', trim($coordonnees))[0];

        $kml .= '<Placemark><name>' . xml($nom_zone) . '</name>';
        $kml .= '<description>Surface : ' . xml($surface_zone) . ' m²</description>';
        $kml .= '<Polygon><outerBoundaryIs><LinearRing><coordinates>';
        $kml .= $coordonnees . $premier_point;
        $kml .= '</coordinates></LinearRing></outerBoundaryIs></Polygon>';
        $kml .= '</Placemark>';
    }

    $kml .= '</Document></kml>';

    header('Content-Type: application/vnd.google-earth.kml+xml');
    header('Content-Disposition: attachment; filename="plage_' . $id_plage . '.kml"');

    echo $kml;
    exit();
}

// Afficher les études
$etudes = $db->query("SELECT * FROM Etudes ORDER BY nom_etude")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Export KML - IFROCEAN</title>
    <link rel="stylesheet" href="Css/style.css">
</head>
<body>

<div class="connexion">

    <h1>Export KML</h1>
    <p>Choisissez une étude pour télécharger les fichiers KML de ses plages.</p>

    <?php foreach ($etudes as $etude) { ?>

        <h3><?php echo htmlspecialchars($etude['nom_etude']); ?></h3>

        <?php
        $sql = "SELECT DISTINCT p.id_plage, p.nom_plage
                FROM Plage p
                INNER JOIN Collecte_des_donnes c ON c.id_plage = p.id_plage
                WHERE c.id_etude = ?
                ORDER BY p.nom_plage";

        $requete = $db->prepare($sql);
        $requete->execute([$etude['id_etude']]);
        $plages = $requete->fetchAll(PDO::FETCH_ASSOC);
        ?>

        <?php if (count($plages) > 0) { ?>

            <?php foreach ($plages as $plage) { ?>

                <p>
                    <a href="export_kml.php?id_etude=<?php echo $etude['id_etude']; ?>&id_plage=<?php echo $plage['id_plage']; ?>">
                        Télécharger <?php echo htmlspecialchars($plage['nom_plage']); ?> (KML)
                    </a>
                </p>

            <?php } ?>

        <?php } else { ?>

            <p>Aucune plage enregistrée pour cette étude.</p>

        <?php } ?>

    <?php } ?>

    <p><a href="dashboard.php">Retour au tableau de bord</a></p>

</div>

</body>
</html>