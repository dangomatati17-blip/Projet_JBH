<?php
session_start();

// Vérifier que l'utilisateur est administrateur
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

include_once 'config.php';

$db = new PDO(
        'mysql:host=' . Config::HOST . ';dbname=' . Config::DBNAME . ';charset=utf8mb4',
        Config::USER,
        Config::PASSWORD,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$message = '';
$erreur = '';

// Ajouter une étude
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['envoyer'])) {

    $nom = trim($_POST['nom_etude'] ?? '');
    $code = trim($_POST['code_etude'] ?? '');
    $date = $_POST['date_lancement'] ?? '';
    $description = trim($_POST['description'] ?? '');

    if ($nom === '' || $code === '' || $date === '') {
        $erreur = 'Le nom, le code et la date de lancement sont obligatoires.';
    } else {

        $verif = $db->prepare('SELECT COUNT(*) FROM Etudes WHERE code_etude = ?');
        $verif->execute([$code]);

        if ($verif->fetchColumn() > 0) {
            $erreur = 'Ce code d’étude existe déjà.';
        } else {

            $req = $db->prepare('INSERT INTO Etudes (nom_etude, code_etude, date_lancement, description) VALUES (?, ?, ?, ?)');
            $req->execute([$nom, $code, $date, $description]);

            $message = 'Étude ajoutée avec succès !';
        }
    }
}

// Récupérer les études
$req = $db->query('SELECT * FROM Etudes ORDER BY id_etude DESC');
$etudes = $req->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des études - IFROCEAN</title>

    <link rel="stylesheet" href="Css/style.css">
</head>

<body>

<div class="connexion">

    <h1>IFROCEAN</h1>
    <p class="sous-titre">Gestion des études</p>

    <?php if ($message !== '') { ?>
        <p style="color: green;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php } ?>

    <?php if ($erreur !== '') { ?>
        <p style="color: red;">
            <?= htmlspecialchars($erreur) ?>
        </p>
    <?php } ?>

    <h2>Ajouter une étude</h2>

    <form method="POST">

        <label>Nom de l'étude :</label>
        <input type="text" name="nom_etude" required>

        <label>Code de l'étude :</label>
        <input type="text" name="code_etude" required>

        <label>Date de lancement :</label>
        <input type="date" name="date_lancement" required>

        <label>Description :</label>
        <textarea name="description" rows="4"></textarea>

        <button type="submit" name="envoyer">Ajouter l'étude</button>

    </form>

    <h2>Liste des études</h2>

    <table>
        <tr>
            <th>Code</th>
            <th>Nom</th>
            <th>Date de lancement</th>
            <th>Description</th>
        </tr>

        <?php foreach ($etudes as $etude) { ?>
            <tr>
                <td><?= htmlspecialchars($etude['code_etude'] ?? '') ?></td>
                <td><?= htmlspecialchars($etude['nom_etude']) ?></td>
                <td><?= htmlspecialchars($etude['date_lancement'] ?? '') ?></td>
                <td><?= htmlspecialchars($etude['description'] ?? '') ?></td>
            </tr>
        <?php } ?>

    </table>

    <p><a href="dashboard.php">← Retour au tableau de bord</a></p>

</div>

</body>
</html>