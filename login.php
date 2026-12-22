<?php
session_start();
// Importer la configuration
include_once "config.php"; // config.php contient les infos de connction à la bdd
                            //include_one importe une fois les fichiers php
// Vérifier si le formulaire a été envoyé
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // $_SERVER REQUEST_METHOD permet d'acceder à la page
    // verifie si elle est post (envoie les donner au serveur)

    $login = filter_input(INPUT_POST, "login", FILTER_SANITIZE_SPECIAL_CHARS);
    //filter_input recupere une donnée envoyer par un formulaire
    // FILTER_SANITIZE_SPECIAL_CHARS enleve les caracteres speciaux
    $mot_de_passe = $_POST["mot_de_passe"];
    //$post recupere les infos envoyées par le formulaires

//PDO permet à de communiquer avec avec mysql
    try { // Exécute le code
        // 1 : Connexion à la BDD
        $db = new PDO(  //new PDO : crée une nouvelle connexion avec PDO
                'mysql:host='.Config::HOST.';dbname='.Config::DBNAME.';charset=utf8mb4',
                // Config HOST contient l'adresse du serveur de base de données
                // Config DBNAME contient le nom de la base de données
                Config::USER, // nom d'utilisateur de la base de données.
                Config::PASSWORD // mot de passe de la base de données.
        );
        // 2 : Préparer une requête SQL
        $req = $db->prepare('SELECT * FROM utilisateurs WHERE login = ?');
        //SELECT * FROM utilisateurs WHERE login = ? recupere dans la table utilisateur l'idantifiant

        // 3 : Exécuter la requête
        $req->execute([$login]);
        //$login indentifiant saisie (?)

        // 4 : Récupérer le résultat
        $utilisateur = $req->fetch();
        // fetch recupere la ligne du resultat de la requête envoyer

        // Vérifier le mot de passe
        if ($utilisateur && password_verify($mot_de_passe, $utilisateur['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [ // cree l'espace utilisateur
                    'id' => $utilisateur['id'],
                    'nom' => $utilisateur['nom'],
                    'prenom' => $utilisateur['prenom'],
                    'role' => $utilisateur['role']
            ];
            header("Location: dashboard.php"); // dirige l'utilisation au tableau de bord
            exit();
        } else { // sinon rien n'est correcte, on dit erreur ...
            $erreur = "Identifiant ou mot de passe incorrect.";
        }
    } catch (PDOException $e) { // catch récupère une erreur produite
                                // recupere liée au pdo
        $erreur = $e->getMessage(); // getMessage() récupère le message de l'erreur
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - IFROCEAN</title>

    <link rel="stylesheet" href="Css/style.css">
</head>

<body>

<div class="connexion">

    <h1>IFROCEAN</h1>
    <p class="sous-titre">Plateforme de suivi des relevés marins</p>

    <h2>Connexion</h2>

    <?php if (isset($erreur)) { ?>
        <p class="erreur">
            <?php echo htmlspecialchars($erreur); ?>
        </p>
    <?php } ?>

    <form method="POST" action="login.php">

        <label>Identifiant :</label>
        <input type="text" name="login" required>

        <label>Mot de passe :</label>
        <input type="password" name="mot_de_passe" required>

        <button type="submit">Se connecter</button>

    </form>

</div>

</body>
</html>