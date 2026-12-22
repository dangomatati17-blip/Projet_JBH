<?php
session_start();

// Vérifier que l'utilisateur est administrateur
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

include_once 'config.php';

// Connexion à la base de données
$db = new PDO(
        'mysql:host=' . Config::HOST . ';dbname=' . Config::DBNAME . ';charset=utf8mb4',
        Config::USER,
        Config::PASSWORD
);

$message = '';

// Ajouter ou modifier une plage
if (isset($_POST['enregistrer'])) {

    $nom = trim($_POST['nom_plage']);
    $commune = trim($_POST['commune']);
    $departement = trim($_POST['departement']);
    $superficie = $_POST['superficie_estran'];
    $id = $_POST['id_plage'] ?? '';

    if ($nom === '' || $commune === '' || $departement === '' || !is_numeric($superficie) || $superficie <= 0) {

        $message = 'Vérifie les informations saisies.';

    } else {

        if ($id != '') {

            $req = $db->prepare('UPDATE Plage SET nom_plage=?, commune=?, departement=?, superficie_estran=? WHERE id_plage=?');
            $req->execute([$nom, $commune, $departement, $superficie, $id]);

            $message = 'Plage modifiée !';

        } else {

            $req = $db->prepare('INSERT INTO Plage (nom_plage, commune, departement, superficie_estran) VALUES (?, ?, ?, ?)');
            $req->execute([$nom, $commune, $departement, $superficie]);

            $message = 'Plage ajoutée !';
        }
    }
}

// Supprimer une plage
if (isset($_POST['supprimer'])) {

    try {

        $req = $db->prepare('DELETE FROM Plage WHERE id_plage = ?');
        $req->execute([$_POST['id_plage']]);

        $message = 'Plage supprimée !';

    } catch (PDOException $e) {

        $message = 'Impossible de supprimer cette plage : elle est utilisée.';
    }
}

// Récupérer la plage à modifier
$plageAModifier = null;

if (isset($_GET['modifier'])) {

    $req = $db->prepare('SELECT * FROM Plage WHERE id_plage = ?');
    $req->execute([$_GET['modifier']]);

    $plageAModifier = $req->fetch();
}

// Récupérer toutes les plages
$plages = $db->query('SELECT * FROM Plage ORDER BY nom_plage')->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des plages - IFROCEAN</title>

    <link rel="stylesheet" href="Css/style.css">
</head>

<body>

<div class="connexion">

    <h1>IFROCEAN</h1>
    <p class="sous-titre">Gestion des plages</p>

    <?php if ($message !== '') { ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <h2><?= $plageAModifier ? 'Modifier une plage' : 'Ajouter une plage' ?></h2>

    <form method="POST">

        <input type="hidden" name="id_plage"
               value="<?= $plageAModifier['id_plage'] ?? '' ?>">

        <label>Nom :</label>
        <input type="text" name="nom_plage"
               value="<?= htmlspecialchars($plageAModifier['nom_plage'] ?? '') ?>" required>

        <label>Commune :</label>
        <input type="text" name="commune"
               value="<?= htmlspecialchars($plageAModifier['commune'] ?? '') ?>" required>

        <label>Département :</label>
        <input type="text" name="departement"
               value="<?= htmlspecialchars($plageAModifier['departement'] ?? '') ?>" required>

        <label>Superficie (m²) :</label>
        <input type="number" name="superficie_estran"
               value="<?= htmlspecialchars($plageAModifier['superficie_estran'] ?? '') ?>"
               min="0.01" step="0.01" required>

        <button type="submit" name="enregistrer">Enregistrer</button>

    </form>

    <h2>Liste des plages</h2>

    <table>

        <tr>
            <th>Nom</th>
            <th>Commune</th>
            <th>Département</th>
            <th>Superficie</th>
            <th>Actions</th>
        </tr>

        <?php foreach ($plages as $plage) { ?>

            <tr>
                <td><?= htmlspecialchars($plage['nom_plage']) ?></td>
                <td><?= htmlspecialchars($plage['commune'] ?? '') ?></td>
                <td><?= htmlspecialchars($plage['departement'] ?? '') ?></td>
                <td><?= htmlspecialchars($plage['superficie_estran'] ?? '') ?> m²</td>

                <td>
                    <a href="gestion_plages.php?modifier=<?= $plage['id_plage'] ?>">
                        Modifier
                    </a>

                    <form method="POST" style="display:inline; padding:0; box-shadow:none; margin:0;">
                        <input type="hidden" name="id_plage" value="<?= $plage['id_plage'] ?>">
                        <button type="submit" name="supprimer"
                                onclick="return confirm('Voulez-vous vraiment supprimer cette plage ?')">
                            Supprimer
                        </button>
                    </form>
                </td>
            </tr>

        <?php } ?>

    </table>

    <p><a href="dashboard.php">← Retour au tableau de bord</a></p>

</div>

</body>
</html>