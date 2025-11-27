<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    // Si connecté, rediriger vers la liste de tâches
    header("location: view_list.php");
    exit;
} else {
    // Si non connecté, rediriger vers la page de connexion
    header("location: login.php");
    exit;
}
?>