<?php
/**
 * Fichier de connexion à la base de données (db_connect.php)
 *
 * Ce fichier établit la connexion à la base de données MySQL.
 * Il utilise l'extension MySQLi.
 */

// Paramètres de connexion à la base de données
// Mise à jour selon les informations de l'utilisateur (127.0.0.1:3302)
define('DB_SERVER', '127.0.0.1'); // L'adresse du serveur
define('DB_PORT', 3302);          // Le port spécifique
define('DB_USERNAME', 'root');    // L'utilisateur root
define('DB_PASSWORD', '');        // Mot de passe vide (à changer si vous en avez un)
define('DB_NAME', 'todo_app_db');  // Le nom de la base de données que vous avez créé

// Tentative de connexion à la base de données MySQL
// Note: Le port est passé comme 5ème argument à la fonction mysqli_connect
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);

// Vérifier la connexion
if ($conn->connect_error) {
    // En cas d'erreur, afficher un message et arrêter le script
    die("ERREUR DE CONNEXION À LA BASE DE DONNÉES: " . $conn->connect_error);
}

// Optionnel: Définir l'encodage des caractères
$conn->set_charset("utf8mb4");

// Note pour l'utilisateur:
// Si vous avez un mot de passe pour l'utilisateur 'root', vous devez
// remplacer la valeur de 'DB_PASSWORD' par ce mot de passe.
?>