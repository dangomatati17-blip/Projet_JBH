<?php
session_start();

// Détruire la session
// On supprime toutes les variables enregistrées dans la session
session_unset();

// On détruit complètement la session
session_destroy();

// Retourner à la page de connexion
// On redirige l'utilisateur vers la page de connexion
header("Location: login.php");
exit();

?>